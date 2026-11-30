<?php

namespace App\Http\Controllers\API;

use App\Support\Media;
use App\Http\Controllers\Controller;
use App\Models\CheckoutOrder;
use App\Models\Consultant;
use App\Models\ConsultantReview;
use App\Models\ConsultationBooking;
use App\Models\ConsultationSpecialization;
use App\Notifications\AppNotification;
use App\Services\Payments\PriceTiers;
use App\Services\Payments\PurchaseService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Consultation screens: Find a Consultant → Consultation Profile → Book Session.
 * Consultants aur unka weekly schedule sirf admin panel se banta hai; user slot book karta hai.
 * Video call (Agora/Zoom) baad mein: booking mein `join` object abhi placeholder hai.
 */
class ConsultationController extends Controller
{
    /** GET /consultation/specializations: "Trading / Portfolio / DeFi" tabs */
    public function specializations()
    {
        return response()->json([
            'status' => true,
            'data'   => ConsultationSpecialization::active()->orderBy('sort_order')->orderBy('name')
                ->get(['id', 'name', 'slug']),
        ]);
    }

    /** GET /consultants?specialization=trading&search=&featured=1&page= */
    public function index(Request $request)
    {
        $query = Consultant::active()
            ->with('specializations:id,name,slug')
            ->withCount(['bookings as sessions_completed' => fn ($q) => $q->where('status', ConsultationBooking::STATUS_COMPLETED)])
            ->when($request->filled('specialization'), function ($q) use ($request) {
                $value = $request->specialization;
                $q->whereHas('specializations', fn ($s) => ctype_digit((string) $value)
                    ? $s->where('consultation_specializations.id', $value)
                    : $s->where('slug', $value));
            })
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->search . '%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('title', 'like', $term));
            })
            ->when($request->boolean('featured'), fn ($q) => $q->where('is_featured', true))
            ->orderByDesc('is_featured')
            ->orderByDesc('rating')
            ->orderBy('name');

        $page = $query->paginate(min(max((int) $request->query('per_page', 20), 1), 50));

        return response()->json([
            'status'     => true,
            'data'       => $page->getCollection()->map(fn ($c) => $this->consultantData($c)),
            'pagination' => $this->pagination($page),
        ]);
    }

    /** GET /consultants/{id}: Consultation Profile screen */
    public function show(int $id)
    {
        $consultant = Consultant::active()
            ->with('specializations:id,name,slug')
            ->withCount(['bookings as sessions_completed' => fn ($q) => $q->where('status', ConsultationBooking::STATUS_COMPLETED)])
            ->findOrFail($id);

        $reviews = $consultant->reviews()->with('user:id,first_name,last_name,profile_image')->latest()->limit(5)->get()
            ->map(fn (ConsultantReview $r) => [
                'id'         => $r->id,
                'rating'     => $r->rating,
                'review'     => $r->review,
                'user'       => $r->user ? [
                    'name'          => trim($r->user->first_name . ' ' . $r->user->last_name),
                    'profile_image' => $r->user->profile_image ? asset($r->user->profile_image) : null,
                ] : null,
                'created_at' => $r->created_at,
            ]);

        return response()->json([
            'status' => true,
            'data'   => $this->consultantData($consultant, true) + ['recent_reviews' => $reviews],
        ]);
    }

    /**
     * GET /consultants/{id}/slots?date=2026-12-05&tz=Asia/Karachi&only_available=1
     * "Available Time" buttons. Times viewer ke timezone mein (`time_label`) aur UTC ISO (`starts_at`) dono.
     */
    public function slots(Request $request, int $id)
    {
        $validator = Validator::make($request->all(), [
            'date' => 'required|date_format:Y-m-d',
            'tz'   => ['nullable', Rule::in(timezone_identifiers_list())],
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors(), 'status' => false], 422);
        }

        $tz = $request->query('tz', 'UTC');
        $consultant = Consultant::active()->with('availabilities')->findOrFail($id);

        $slots = collect($consultant->slotsForDate($request->date, $tz))
            ->when($request->boolean('only_available'), fn ($c) => $c->where('available', true))
            ->map(fn ($s) => [
                'starts_at'  => $s['starts_at']->toIso8601ZuluString(),
                'ends_at'    => $s['ends_at']->toIso8601ZuluString(),
                'time_label' => $s['starts_at']->setTimezone($tz)->format('g:i A'),
                'available'  => $s['available'],
            ])->values();

        return response()->json([
            'status'   => true,
            'date'     => $request->date,
            'timezone' => $tz,
            'price'    => $consultant->sessionPrice(),
            'data'     => $slots,
        ]);
    }

    /** GET /consultants/{id}/available-dates?month=2026-12&tz=Asia/Karachi: calendar mein kaunsi dates enable hon */
    public function availableDates(Request $request, int $id)
    {
        $validator = Validator::make($request->all(), [
            'month' => 'required|date_format:Y-m',
            'tz'    => ['nullable', Rule::in(timezone_identifiers_list())],
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors(), 'status' => false], 422);
        }

        $consultant = Consultant::active()->with('availabilities')->findOrFail($id);

        return response()->json([
            'status' => true,
            'month'  => $request->month,
            'data'   => $consultant->availableDatesInMonth($request->month, $request->query('tz', 'UTC')),
        ]);
    }

    /**
     * POST /consultants/{id}/book {starts_at: "2026-12-05T09:00:00Z" (slots API wala), topic?, use_wallet? (default true)}
     *
     * Step 1: slot hold ("pending") + checkout order. Response `payment` mein: product_id (e.g. "bca_130"),
     *         list_price 150, wallet_used 20, payable_amount 130.
     * Step 2: app RevenueCat SDK se `payment.product_id` khareedti hai.
     * Step 3: POST /checkout/{order_id}/confirm → booking "confirmed". (Webhook bhi khud confirm kar deta hai.)
     * Free session → foran confirmed.
     */
    public function book(Request $request, int $id, PurchaseService $purchases)
    {
        $consultant = Consultant::active()->with('availabilities')->findOrFail($id);
        $price = $consultant->sessionPrice();

        $validator = Validator::make($request->all(), [
            'starts_at'  => 'required|date',
            'topic'      => 'nullable|string|max:1000',
            'use_wallet' => 'nullable|boolean',
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors(), 'status' => false], 422);
        }

        if ($price > 0 && !PriceTiers::isTier($price)) {
            return response()->json(['status' => false, 'message' => 'Booking for this consultant is not available yet.'], 503);
        }

        $user = $request->user();
        $startsAt = CarbonImmutable::parse($request->starts_at)->utc()->startOfMinute();

        // User ke purane adhoore holds chhor do (wallet discount wapas)
        ConsultationBooking::where('user_id', $user->id)->where('status', ConsultationBooking::STATUS_PENDING)->get()
            ->each(fn ($b) => $purchases->cancelConsultation($b, 'user', 'Payment not completed'));

        // Slot check + hold (lock taake do log ek hi slot na le saken)
        $booking = DB::transaction(function () use ($consultant, $startsAt, $user, $request, $price) {
            Consultant::whereKey($consultant->id)->lockForUpdate()->first();

            if (!$consultant->isSlotAvailable($startsAt)) {
                return null;
            }

            return ConsultationBooking::create([
                'user_id'          => $user->id,
                'consultant_id'    => $consultant->id,
                'starts_at'        => $startsAt,
                'ends_at'          => $startsAt->addMinutes($consultant->session_duration),
                'duration_minutes' => $consultant->session_duration,
                'topic'            => $request->topic,
                'status'           => ConsultationBooking::STATUS_PENDING,
                'amount'           => $price,
                'payment_status'   => 'pending',
            ]);
        });

        if (!$booking) {
            return response()->json(['status' => false, 'message' => 'This time slot is no longer available. Please pick another time.'], 409);
        }

        $purchases->checkoutConsultation($booking, $request->boolean('use_wallet', true));
        $booking->refresh()->load('consultant');
        $confirmed = $booking->status === ConsultationBooking::STATUS_CONFIRMED;

        return response()->json([
            'status'  => true,
            'message' => $confirmed ? 'Consultation booked successfully.' : 'Slot reserved. Complete the payment to confirm.',
            'data'    => $this->bookingData($booking),
        ], 201);
    }

    /**
     * POST /my-consultations/{id}/confirm-payment: /checkout/{order_id}/confirm jaisa hi (booking id se).
     */
    public function confirmPayment(Request $request, int $id, PurchaseService $purchases)
    {
        $booking = ConsultationBooking::where('user_id', $request->user()->id)->with('consultant')->findOrFail($id);
        $order = $this->latestOrder($booking);

        if ($order) {
            $purchases->confirm($order);
        }
        $booking->refresh()->load('consultant', 'review');

        if ($booking->status === ConsultationBooking::STATUS_CONFIRMED) {
            return response()->json(['status' => true, 'message' => 'Consultation booked successfully.', 'data' => $this->bookingData($booking)]);
        }

        if ($booking->status === ConsultationBooking::STATUS_PENDING) {
            return response()->json([
                'status'  => false,
                'message' => 'Payment not received yet. Please try again in a moment.',
                'data'    => $this->bookingData($booking),
            ], 402);
        }

        return response()->json([
            'status'  => false,
            'message' => 'This booking is no longer available. If you paid, the amount has been added to your wallet.',
            'data'    => $this->bookingData($booking),
        ], 409);
    }

    /** GET /my-consultations?status=upcoming|past|cancelled|all */
    public function myBookings(Request $request)
    {
        $status = $request->query('status', 'all');

        $query = ConsultationBooking::where('user_id', $request->user()->id)
            ->with('consultant', 'review')
            ->where('status', '!=', ConsultationBooking::STATUS_PENDING);

        match ($status) {
            'upcoming'  => $query->upcoming()->orderBy('starts_at'),
            'past'      => $query->where('status', '!=', ConsultationBooking::STATUS_CANCELLED)
                ->where('ends_at', '<=', now())->orderByDesc('starts_at'),
            'cancelled' => $query->where('status', ConsultationBooking::STATUS_CANCELLED)->orderByDesc('starts_at'),
            default     => $query->orderByDesc('starts_at'),
        };

        $page = $query->paginate(min(max((int) $request->query('per_page', 20), 1), 50));

        return response()->json([
            'status'     => true,
            'data'       => $page->getCollection()->map(fn ($b) => $this->bookingData($b)),
            'pagination' => $this->pagination($page),
        ]);
    }

    /** GET /my-consultations/{id} */
    public function myBooking(Request $request, int $id)
    {
        $booking = ConsultationBooking::where('user_id', $request->user()->id)->with('consultant', 'review')->findOrFail($id);

        return response()->json(['status' => true, 'data' => $this->bookingData($booking)]);
    }

    /**
     * POST /my-consultations/{id}/cancel {reason?}
     * - Pending (payment nahi hui) → hold chhoro, wallet discount wapas.
     * - Confirmed → session se kam az kam X ghante pehle (Setting). Poori qeemat WALLET mein aa jati hai,
     *   agli booking mein discount ke taur par lag jati hai.
     */
    public function cancel(Request $request, int $id, PurchaseService $purchases)
    {
        $booking = ConsultationBooking::where('user_id', $request->user()->id)->with('consultant')->findOrFail($id);

        if ($booking->status !== ConsultationBooking::STATUS_PENDING && !$booking->canBeCancelledByUser()) {
            return response()->json([
                'status'  => false,
                'message' => 'This session can no longer be cancelled.',
            ], 422);
        }

        $credited = $purchases->cancelConsultation($booking, 'user', $request->input('reason'));

        return response()->json([
            'status'          => true,
            'message'         => $credited > 0
                ? sprintf('Session cancelled. $%s has been added to your wallet for your next booking.', number_format($credited, 2))
                : 'Session cancelled.',
            'wallet_credited' => $credited,
            'wallet_balance'  => (float) $request->user()->fresh()->wallet_balance,
            'data'            => $this->bookingData($booking->fresh(['consultant', 'review'])),
        ]);
    }

    /** POST /my-consultations/{id}/review {rating 1-5, review?}: completed session ke baad */
    public function review(Request $request, int $id)
    {
        $booking = ConsultationBooking::where('user_id', $request->user()->id)->with('consultant')->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'rating' => 'required|integer|min:1|max:5',
            'review' => 'nullable|string|max:2000',
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors(), 'status' => false], 422);
        }

        if (!$booking->canBeReviewed()) {
            return response()->json(['status' => false, 'message' => 'You can review a session after it is completed.'], 422);
        }

        ConsultantReview::updateOrCreate(
            ['booking_id' => $booking->id],
            ['consultant_id' => $booking->consultant_id, 'user_id' => $booking->user_id, 'rating' => $request->rating, 'review' => $request->review]
        );
        $booking->consultant->recalculateRating();

        return response()->json([
            'status'  => true,
            'message' => 'Thanks for your review!',
            'data'    => $this->bookingData($booking->fresh(['consultant', 'review'])),
        ]);
    }

    private function consultantData(Consultant $c, bool $full = false): array
    {
        $data = [
            'id'                 => $c->id,
            'name'               => $c->name,
            'title'              => $c->title,
            'photo'              => $c->photo ? Media::url($c->photo) : null,
            'hourly_rate'        => (float) $c->hourly_rate,
            'rating'             => round((float) $c->rating, 1),
            'reviews_count'      => $c->reviews_count,
            'sessions_completed' => (int) ($c->sessions_completed ?? 0),
            'is_featured'        => $c->is_featured,
            'specializations'    => $c->specializations->map->only(['id', 'name', 'slug'])->values(),
        ];

        if ($full) {
            $data += [
                'about'          => $c->about,
                'expertise'      => $c->expertise ?? [],
                'timezone'       => $c->timezone,
                'session_option' => [
                    'title'            => $c->session_title,
                    'duration_minutes' => $c->session_duration,
                    'type'             => 'Video call',
                    'price'            => $c->sessionPrice(),
                    'hourly_rate'      => (float) $c->hourly_rate,
                ],
            ];
        }

        return $data;
    }

    private function bookingData(ConsultationBooking $b): array
    {
        $c = $b->consultant;
        $joinOpen = $b->status === ConsultationBooking::STATUS_CONFIRMED
            && $b->meeting_url
            && now()->between($b->starts_at->copy()->subMinutes(10), $b->ends_at);

        return [
            'id'               => $b->id,
            'reference'        => $b->reference,
            'consultant'       => $c ? [
                'id'    => $c->id,
                'name'  => $c->name,
                'title' => $c->title,
                'photo' => $c->photo ? Media::url($c->photo) : null,
            ] : null,
            'session_title'    => $c?->session_title,
            'starts_at'        => $b->starts_at->toIso8601ZuluString(),
            'ends_at'          => $b->ends_at->toIso8601ZuluString(),
            'duration_minutes' => $b->duration_minutes,
            'topic'            => $b->topic,
            'status'           => $b->status,          // confirmed | completed | cancelled
            'payment_status'   => $b->payment_status,  // pending | paid | credited | refunded
            'amount'           => (float) $b->amount,
            'currency'         => $b->currency,
            'can_cancel'       => $b->status === ConsultationBooking::STATUS_PENDING || $b->canBeCancelledByUser(),
            // Checkout: list price, wallet discount, RevenueCat product ("bca_130")
            'payment'          => ($order = $this->latestOrder($b)) ? $order->toPaymentArray() : null,
            'can_review'       => $b->canBeReviewed() && !$b->review,
            'my_review'        => $b->review ? ['rating' => $b->review->rating, 'review' => $b->review->review] : null,
            // Video call integration (Agora / Zoom) baad mein aayegi
            'join'             => [
                'available' => (bool) $joinOpen,
                'provider'  => $b->meeting_provider,
                'url'       => $joinOpen ? $b->meeting_url : null,
            ],
            'cancelled_at'     => $b->cancelled_at,
            'created_at'       => $b->created_at,
        ];
    }

    private function pagination($page): array
    {
        return [
            'current_page' => $page->currentPage(),
            'last_page'    => $page->lastPage(),
            'per_page'     => $page->perPage(),
            'total'        => $page->total(),
        ];
    }

    private function latestOrder(ConsultationBooking $b): ?CheckoutOrder
    {
        return CheckoutOrder::where('item_type', CheckoutOrder::ITEM_CONSULTATION)->where('item_id', $b->id)->latest('id')->first();
    }
}
