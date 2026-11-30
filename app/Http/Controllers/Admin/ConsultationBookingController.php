<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Consultant;
use App\Models\ConsultationBooking;
use App\Notifications\AppNotification;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Services\Payments\PurchaseService;

class ConsultationBookingController extends Controller
{
    public function index(Request $request)
    {
        $query = ConsultationBooking::with(['user:id,first_name,last_name,email', 'consultant:id,name,photo,timezone'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->payment_status))
            ->when($request->filled('consultant'), fn ($q) => $q->where('consultant_id', $request->consultant))
            ->when($request->filled('from'), fn ($q) => $q->where('starts_at', '>=', $request->date('from')->startOfDay()))
            ->when($request->filled('to'), fn ($q) => $q->where('starts_at', '<=', $request->date('to')->endOfDay()))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->search . '%';
                $q->where(fn ($w) => $w->where('reference', 'like', $term)
                    ->orWhereHas('user', fn ($u) => $u->where('email', 'like', $term)
                        ->orWhere('first_name', 'like', $term)
                        ->orWhere('last_name', 'like', $term)));
            });

        if ($request->boolean('upcoming')) {
            $query->where('ends_at', '>', now())->orderBy('starts_at');
        } else {
            $query->orderByDesc('starts_at');
        }

        $bookings = $query->paginate(15)->withQueryString();

        $counts = ConsultationBooking::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        $counts['all'] = $counts->sum();
        $consultants = Consultant::withTrashed()->orderBy('name')->get(['id', 'name']);

        return view('admin.consultations.index', compact('bookings', 'counts', 'consultants'));
    }

    public function show(ConsultationBooking $consultation)
    {
        $consultation->load(['user', 'consultant', 'review']);

        return view('admin.consultations.show', ['booking' => $consultation]);
    }

    /** Admin notes + future video link (Zoom / Agora) */
    public function update(Request $request, ConsultationBooking $consultation)
    {
        $data = $request->validate([
            'admin_notes'      => 'nullable|string|max:5000',
            'meeting_provider' => ['nullable', Rule::in(['zoom', 'agora', 'google_meet', 'other'])],
            'meeting_url'      => 'nullable|url|max:2048',
        ]);

        $consultation->update($data);

        return back()->with('success', 'Booking details saved.');
    }

    public function complete(ConsultationBooking $consultation)
    {
        if ($consultation->status !== ConsultationBooking::STATUS_CONFIRMED) {
            return back()->with('error', 'Only confirmed sessions can be marked as completed.');
        }

        $consultation->update(['status' => ConsultationBooking::STATUS_COMPLETED]);

        $this->notifyUser($consultation, 'completed', 'Session completed',
            'Your session with ' . $consultation->consultant->name . ' is complete. Leave a review to help others!');

        return back()->with('success', 'Session marked as completed.');
    }

    /**
     * Admin cancel: in-app purchase ka refund developer nahi kar sakta (Apple / Google karte hain),
     * is liye session ki poori qeemat user ke WALLET mein (agli booking par discount).
     */
    public function cancel(Request $request, ConsultationBooking $consultation, PurchaseService $purchases)
    {
        $request->validate(['cancel_reason' => 'nullable|string|max:1000']);

        if (!in_array($consultation->status, [ConsultationBooking::STATUS_PENDING, ConsultationBooking::STATUS_CONFIRMED], true)) {
            return back()->with('error', 'This booking can no longer be cancelled.');
        }

        $credited = $purchases->cancelConsultation($consultation, 'admin', $request->cancel_reason);
        $consultation->refresh();

        $this->notifyUser($consultation, 'cancelled', 'Session cancelled',
            'Your session with ' . $consultation->consultant->name . ' on '
            . $consultation->starts_at->format('M d, Y H:i') . ' UTC was cancelled.'
            . ($request->cancel_reason ? ' Reason: ' . $request->cancel_reason : '')
            . ($credited > 0 ? sprintf(' $%s has been added to your wallet for your next booking.', number_format($credited, 2)) : ''));

        return back()->with('success', 'Booking cancelled.' . ($credited > 0 ? sprintf(' $%s returned to the user\'s wallet.', number_format($credited, 2)) : ''));
    }

    private function notifyUser(ConsultationBooking $booking, string $kind, string $title, string $body): void
    {
        $booking->loadMissing('user', 'consultant');

        $booking->user?->notify(new AppNotification('consults', $kind, $title, $body, [
            'booking_id'    => $booking->id,
            'consultant_id' => $booking->consultant_id,
        ], $booking->consultant?->photo));
    }
}
