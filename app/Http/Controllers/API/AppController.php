<?php

namespace App\Http\Controllers\API;

use App\Support\Media;
use App\Http\Controllers\Controller;
use App\Models\ConsultationBooking;
use App\Models\Course;
use App\Models\CourseBooking;
use App\Models\CourseProgress;
use App\Models\CourseSession;
use App\Models\Page;
use App\Models\WalletTransaction;
use App\Services\ReferralService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Home, Profile, Referral, Menu (settings / pages) screens.
 */
class AppController extends Controller
{
    public const LANGUAGES = ['en', 'ur', 'ar', 'es', 'fr', 'hi'];

    /**
     * GET /home
     * "Hello John" + Courses in progress + Next session + Continue Learning + Recommended.
     */
    public function home(Request $request)
    {
        $user = $request->user();

        $nextSession = ConsultationBooking::where('user_id', $user->id)->upcoming()
            ->with('consultant:id,name,title,photo')->orderBy('starts_at')->first();

        $ownedCourseIds = CourseBooking::where('user_id', $user->id)->where('payment_status', 'paid')->pluck('course_id');

        $recommended = Course::where('status', true)
            ->whereNotIn('id', $ownedCourseIds)
            ->withCount(['bookings as students_count' => fn ($q) => $q->where('payment_status', 'paid')])
            ->orderByDesc('featured')->orderByDesc('rating')->latest('id')
            ->limit(6)->get();

        return response()->json([
            'status' => true,
            'data'   => [
                'greeting_name'        => $user->first_name,
                'unread_notifications' => $user->unreadNotifications()->count(),
                'courses_in_progress'  => CourseBooking::where('user_id', $user->id)->where('payment_status', 'paid')
                    ->where('course_status', '!=', 'completed')->count(),
                'next_session'         => $nextSession ? [
                    'id'         => $nextSession->id,
                    'starts_at'  => $nextSession->starts_at->toIso8601ZuluString(),
                    'is_today'   => $nextSession->starts_at->isToday(),
                    'consultant' => $nextSession->consultant ? [
                        'id'    => $nextSession->consultant->id,
                        'name'  => $nextSession->consultant->name,
                        'photo' => $nextSession->consultant->photo ? Media::url($nextSession->consultant->photo) : null,
                    ] : null,
                ] : null,
                'continue_learning'    => $this->continueLearning($user->id),
                'recommended'          => $recommended->map(fn (Course $c) => [
                    'id'                => $c->id,
                    'name'              => $c->name,
                    'price'             => (float) $c->price,
                    'is_free'           => (bool) $c->is_free,
                    'author'            => $c->author,
                    'rating'            => (float) $c->rating,
                    'students_count'    => $c->students_count,
                    'feature_image_url' => $c->feature_image ? Media::url($c->feature_image) : null,
                ]),
            ],
        ]);
    }

    /**
     * GET /profile/overview
     * My Profile: naam, headline, member since + Courses completed / Hours learning / Sessions.
     */
    public function profile(Request $request)
    {
        $user = $request->user();

        $learnedSeconds = (int) CourseSession::whereIn('id', CourseProgress::where('user_id', $user->id)->select('session_id'))
            ->sum('duration_seconds');

        return response()->json([
            'status' => true,
            'data'   => [
                'user'  => $user,
                'name'  => trim($user->first_name . ' ' . $user->last_name),
                'profile_image_url' => $user->profile_image ? asset($user->profile_image) : null,
                'headline'          => $user->headline ?: 'Crypto Enthusiast',
                'member_since'      => $user->created_at?->format('M Y'),
                'stats' => [
                    'courses_completed'     => CourseBooking::where('user_id', $user->id)->where('course_status', 'completed')->count(),
                    'courses_in_progress'   => CourseBooking::where('user_id', $user->id)->where('payment_status', 'paid')->where('course_status', '!=', 'completed')->count(),
                    'learning_hours'        => round($learnedSeconds / 3600, 1),
                    'consultation_sessions' => ConsultationBooking::where('user_id', $user->id)
                        ->whereIn('status', [ConsultationBooking::STATUS_CONFIRMED, ConsultationBooking::STATUS_COMPLETED])->count(),
                ],
            ],
        ]);
    }

    /** POST /user/settings {language?, push_notifications?}: Menu screen */
    public function updateSettings(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'language'           => ['sometimes', Rule::in(self::LANGUAGES)],
            'push_notifications' => 'sometimes|boolean',
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors(), 'status' => false], 422);
        }

        $user = $request->user();
        $user->fill($request->only(['language', 'push_notifications']))->save();

        return response()->json([
            'status'   => true,
            'message'  => 'Settings updated.',
            'settings' => [
                'language'           => $user->language,
                'push_notifications' => $user->push_notifications,
                'languages'          => self::LANGUAGES,
            ],
        ]);
    }

    /** GET /referral: Referral & Affiliate screen */
    public function referral(Request $request, ReferralService $referrals)
    {
        return response()->json(['status' => true, 'data' => $referrals->stats($request->user())]);
    }

    /**
     * GET /referral/history: kis dost ke signup se kitna aaya
     * [{name, profile_image, joined_at, amount}]
     */
    public function referralHistory(Request $request)
    {
        $user = $request->user();

        $page = $user->referrals()->withTrashed()
            ->select('users.id', 'users.first_name', 'users.last_name', 'users.profile_image', 'users.created_at')
            ->addSelect(['reward_amount' => WalletTransaction::select('amount')
                ->whereColumn('wallet_transactions.referred_user_id', 'users.id')
                ->where('wallet_transactions.type', WalletTransaction::TYPE_REFERRAL_BONUS)
                ->limit(1),
            ])
            ->latest('users.id')
            ->paginate(20);

        return response()->json([
            'status'     => true,
            'data'       => $page->getCollection()->map(fn ($u) => [
                'name'          => trim($u->first_name . ' ' . mb_substr((string) $u->last_name, 0, 1)),
                'profile_image' => $u->profile_image ? asset($u->profile_image) : null,
                'joined_at'     => $u->created_at,
                'amount'        => (float) ($u->reward_amount ?? 0), // is referral se wallet mein kitna aaya
            ]),
            'pagination' => $this->pagination($page),
        ]);
    }

    /**
     * GET /wallet: balance + saari entries (referral bonus = +, payout = −)
     */
    public function wallet(Request $request)
    {
        $user = $request->user();

        $page = WalletTransaction::where('user_id', $user->id)
            ->with('referredUser:id,first_name,last_name,profile_image')
            ->latest('id')
            ->paginate(20);

        return response()->json([
            'status'       => true,
            'balance'      => (float) $user->fresh()->wallet_balance,
            'currency'     => 'usd',
            'transactions' => $page->getCollection()->map(fn (WalletTransaction $t) => [
                'id'            => $t->id,
                'type'          => $t->type,          // referral_bonus | payout | adjustment
                'amount'        => (float) $t->amount, // + credit / − debit
                'balance_after' => (float) $t->balance_after,
                'description'   => $t->description,
                'friend'        => $t->referredUser ? [
                    'name'          => trim($t->referredUser->first_name . ' ' . mb_substr((string) $t->referredUser->last_name, 0, 1)),
                    'profile_image' => $t->referredUser->profile_image ? asset($t->referredUser->profile_image) : null,
                ] : null,
                'created_at'    => $t->created_at,
            ]),
            'pagination'   => $this->pagination($page),
        ]);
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

    /** POST /referral/validate {code}: Sign Up screen par code check (login ke baghair) */
    public function validateReferral(Request $request, ReferralService $referrals)
    {
        $referrer = $referrals->findReferrer($request->input('code'));

        return response()->json([
            'status'   => (bool) $referrer,
            'valid'    => (bool) $referrer,
            'referrer' => $referrer ? $referrer->first_name : null,
            'message'  => $referrer ? 'Referral code applied.' : 'Invalid referral code.',
        ], $referrer ? 200 : 422);
    }

    /** GET /pages/{slug}: privacy-policy | terms | help (login ke baghair bhi) */
    public function page(string $slug)
    {
        $page = Page::where('slug', $slug)->where('status', true)->firstOrFail();

        return response()->json([
            'status' => true,
            'data'   => $page->only(['slug', 'title', 'content', 'updated_at']),
        ]);
    }

    private function continueLearning(int $userId): ?array
    {
        $booking = CourseBooking::where('user_id', $userId)
            ->where('payment_status', 'paid')
            ->where('course_status', '!=', 'completed')
            ->with('course.modules')
            ->orderByDesc('updated_at')
            ->first();

        if (!$booking || !$booking->course) {
            return null;
        }

        $course = $booking->course;
        $doneIds = CourseProgress::where('user_id', $userId)->where('course_id', $course->id)->pluck('session_id');
        $next = CourseSession::where('course_id', $course->id)->whereNotIn('id', $doneIds)
            ->orderByRaw('module_id IS NULL')->orderBy('module_id')->orderBy('id')->first();

        $moduleIds = $course->modules->pluck('id')->values();
        $currentModule = $next?->module_id ? $moduleIds->search($next->module_id) : false;

        return [
            'booking_id'        => $booking->id,
            'course_id'         => $course->id,
            'name'              => $course->name,
            'feature_image_url' => $course->feature_image ? Media::url($course->feature_image) : null,
            'progress'          => (int) $booking->progress,
            'modules_count'     => $moduleIds->count(),
            'current_module'    => $currentModule === false ? null : $currentModule + 1, // "Module 3 of 8"
            'next_lesson'       => $next ? ['id' => $next->id, 'title' => $next->title] : null,
        ];
    }
}
