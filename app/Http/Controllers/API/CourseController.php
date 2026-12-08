<?php

namespace App\Http\Controllers\API;

use App\Support\Media;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Course;
use App\Models\CourseBooking;
use App\Models\CourseCategorie;
use App\Models\CourseProgress;
use App\Models\CourseRating;
use App\Models\CourseSession;
use App\Models\Payments;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Services\Payments\PriceTiers;
use App\Services\Payments\PurchaseService;
use App\Services\Payments\RevenueCatClient;
use App\Services\Learning\LessonProgressService;




class CourseController extends Controller
{
    // 1: Active Categories
    public function activeCategories()
    {
        $categories = CourseCategorie::where('status', true)->latest()->paginate(20);
        return response()->json([
            'status' => true,
            'categories' => $categories
        ]);
    }

    // 2: Active Courses
    // 2: Active Courses
    public function activeCourses(Request $request)
    {
        $query = Course::with('category')->where('status', true)
            ->withCount(['bookings as students_count' => fn ($q) => $q->where('payment_status', 'paid')]);

        // Filter by Category
        if ($request->has('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // Filter by Price Range
        if ($request->has('price_min')) {
            $query->where('price', '>=', $request->price_min);
        }

        if ($request->has('price_max')) {
            $query->where('price', '<=', $request->price_max);
        }

        // Search Filter
        if ($request->has('search')) {
            $query->where(function($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('description', 'like', '%' . $request->search . '%');
            });
        }

        $courses = $query->latest()->paginate(20);

        return response()->json([
            'status' => true,
            'courses' => $courses
        ]);
    }

    // 2.1: Single Active Course
    public function activeCourse(Request $request, $id)
    {
        $course = Course::with(['category', 'modules.sessions'])
        ->withCount(['bookings as students_count' => fn ($q) => $q->where('payment_status', 'paid'), 'ratings as ratings_count'])
        ->where('status', true)
        ->find($id);

        if (!$course) {
            return response()->json([
                'status' => false,
                'message' => 'Course not found or inactive.'
            ], 404);
        }

        $userId = auth()->id();
        $booking = CourseBooking::where('course_id', $course->id)->where('user_id', $userId)
            ->where('payment_status', 'paid')->latest('id')->first();

        // My Courses -> "Recently Viewed"
        DB::table('course_views')->upsert(
            [['user_id' => $userId, 'course_id' => $course->id, 'viewed_at' => now()]],
            ['user_id', 'course_id'],
            ['viewed_at']
        );

        $course->setAttribute('feature_image_url', $course->feature_image ? Media::url($course->feature_image) : null);
        $course->setAttribute('preview_video_url', $course->preview_video ? Media::url($course->preview_video) : null);
        $course->setAttribute('is_enrolled', (bool) $booking);
        $course->setAttribute('booking_id', $booking?->id);
        $course->setAttribute('is_saved', DB::table('saved_courses')->where('user_id', $userId)->where('course_id', $course->id)->exists());
        $course->setAttribute('curriculum', $this->curriculum($course, $booking ? $userId : null));
        // Checkout se pehle dikhane ke liye: wallet se kitna discount lagega
        $walletBalance = (float) auth()->user()->wallet_balance;
        $walletUse = (float) $course->price > 0 ? PriceTiers::walletUsable((float) $course->price, $walletBalance) : 0;
        $course->setAttribute('checkout_preview', [
            'list_price' => (float) $course->price,
            'wallet_balance' => $walletBalance,
            'wallet_used' => $walletUse,
            'payable_amount' => (float) $course->price - $walletUse,
            'purchasable' => (float) $course->price <= 0 || PriceTiers::isTier((float) $course->price),
        ]);
        $course->unsetRelation('modules');

        return response()->json([
            'status' => true,
            'course' => $course
        ]);
    }

    // 3: Featured Courses
    public function featuredCourses()
    {
        $featuredCourses = Course::with('category')->where('status', true)
            ->where('featured', true)
            ->get();
        return response()->json([
            'status' => true,
            'featured_courses' => $featuredCourses
        ]);
    }

    // 4: Add Course Rate
    function addCourseRate(Request $request, $id) {

        $validator = Validator::make($request->all(), [
            'rating' => 'required|integer|min:1|max:5',
            'review' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors(), 'status' => false], 422);
        }

        try {
            $course = Course::findOrFail($id);

            // Check agar user ne pehle rating di hai
            $rating = CourseRating::updateOrCreate(
                [
                    'course_id' => $course->id,
                    'user_id'   => auth()->id()
                ],
                [
                    'rating' => $request->rating,
                    'review' => $request->review
                ]
            );

            // Average rating calculate karke course table update karo
            $averageRating = CourseRating::where('course_id', $course->id)->avg('rating');
            $course->rating = round($averageRating, 2);
            $course->save();

            return response()->json([
                'success' => true,
                'message' => 'Rating saved successfully',
                'average_rating' => $course->rating
            ]);

        } catch (\Exception $e) {
            return response()->json(['status' => false, 'errors' => [$e->getMessage()]], 500);
        }
    }

     // 4: Course Rating
    public function getRatings($id)
    {
        $course = Course::with('ratings') // user ka naam load karne ke liye
            ->findOrFail($id);

        $ratings = $course->ratings()->with('user:id,first_name,last_name')->latest()->paginate(20);

        $averageRating = round($course->ratings()->avg('rating'), 2);

        return response()->json([
            'status' => true,
            'average_rating' => $averageRating,
            'total_ratings' => $ratings->count(),
            'ratings' => $ratings
        ]);
    }

    /**
     * POST /course/{id}/checkout {use_wallet?: bool (default true)}  (purana /course/{id}/book bhi)
     *
     * Free course → seedha enrol. Paid → checkout order:
     *   { order_id, product_id: "bca_130", list_price: 150, wallet_used: 20, payable_amount: 130 }
     * App RevenueCat SDK se `product_id` khareede → POST /checkout/{order_id}/confirm.
     */
    public function bookCourse(Request $request, $id, PurchaseService $purchases)
    {
        $course = Course::where('status', true)->findOrFail($id);

        if ($purchases->paidCourseBooking($request->user(), $course)) {
            return response()->json(['status' => false, 'message' => 'You are already enrolled in this course.'], 409);
        }

        try {
            $result = $purchases->checkoutCourse($request->user(), $course, $request->boolean('use_wallet', true));
        } catch (\RuntimeException $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 503);
        }

        if ($result instanceof CourseBooking) {
            return response()->json([
                'status' => true,
                'message' => 'Enrolled successfully.',
                'enrolled' => true,
                'data' => ['booking' => $result],
            ]);
        }

        return response()->json([
            'status' => true,
            'message' => 'Complete the payment to enroll.',
            'enrolled' => false,
            'payment' => $result->toPaymentArray(),
            'wallet_balance' => (float) $request->user()->fresh()->wallet_balance,
        ], 201);
    }

    public function updatePaymentStatus(Request $request, $id)
    {
         $validator = Validator::make($request->all(), [
            'payment_status' => 'required|in:pending,paid,cancelled'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors(), 'status' => false], 422);
        }

        // Security: sirf apni booking, aur "paid" sirf checkout (bookCourse) se hota hai,
        // warna koi bhi user free mein course "paid" mark kar sakta tha.
        $booking = CourseBooking::where('user_id', auth()->id())->findOrFail($id);

        if ($request->payment_status === 'paid' && $booking->payment_status !== 'paid') {
            return response()->json([
                'status' => false,
                'message' => 'Payment status can only be set to paid through checkout.',
            ], 403);
        }

        $booking->payment_status = $request->payment_status;
        $booking->save();

        return response()->json([
            'status' => true,
            'message' => 'Payment status updated successfully.',
            'booking' => $booking
        ]);
    }

    public function myCourses(Request $request)
    {
        $userId = auth()->id();
        $query = CourseBooking::with(['course.sessions', 'certificate.course'])->where('user_id', $userId);

        if ($request->filled('course_status')) {
           $query->where('course_status', $request->course_status);
        }

        if ($request->filled('payment_status')) {
           $query->where('payment_status', $request->payment_status);
        }

        $courses = $query->latest()->paginate(20)
            ->through(fn (CourseBooking $b) => $this->withCertificate($b));

        return response()->json([
            'status' => true,
            'booking' => $courses
        ]);
    }

    public function myCourse(Request $request, $id)
    {
        $userId = auth()->id();

        // Join courses table to select course data
        $booking = CourseBooking::where('id', $id)
            ->where('user_id', $userId)
            ->with(['payment', 'certificate.course', 'course.category', 'course.sessions' => function($query) use ($userId) {
                $query->with(['progress' => function($q) use ($userId) {
                     $q->where('user_id', $userId);
                }]);
            }])
            ->first();

        if (!$booking) {
            return response()->json([
                'status' => false,
                'message' => 'Booking not found.'
            ], 404);
        }

        // Add completed flag to sessions
        if ($booking->course && $booking->course->sessions) {
            $booking->course->sessions->map(function ($session) {
                $session->completed = $session->progress ? true : false;
                return $session;
            });
        }

        // Lessons → contents + quiz (Course Detail jaisa), progress ke saath
        if ($booking->course) {
            $booking->setAttribute('curriculum', $this->curriculum($booking->course, $booking->payment_status === 'paid' ? $userId : null));
            $booking->course->unsetRelation('modules');
        }

        return response()->json([
            'status' => true,
            'data' => $this->withCertificate($booking)
        ]);
    }

    /** Booking JSON mein `certificate` (course complete ho to, warna null) */
    private function withCertificate(CourseBooking $booking): CourseBooking
    {
        // File is server par na ho (DB shared hai, files nahi) to PDF dobara ban jati hai
        $certificate = $booking->certificate
            ? app(\App\Services\Certificates\CertificateService::class)->ensurePdf($booking->certificate)->toApiArray()
            : null;
        $booking->unsetRelation('certificate');

        return $booking->setAttribute('certificate', $certificate);
    }

    //  Mark a session as complete
    public function markSessionComplete(Request $request, LessonProgressService $progressService, $booking_id, $session_id)
    {

        $userId = auth()->id();

        // Security: booking isi user ki ho aur lesson usi course ka ho
        $booking = CourseBooking::where('user_id', $userId)->findOrFail($booking_id);
        $session = CourseSession::where('course_id', $booking->course_id)->findOrFail($session_id);

        // Check if already completed

        $exists = CourseProgress::where('session_id', $session_id)->where('user_id', $userId)->exists();

        if ($exists) {
            return response()->json([
                'status' => false,
                'message' => 'This content is already marked as complete.'
            ], 409);
        }

        CourseProgress::create([
            'course_id' => $session->course_id,
            'session_id' => $session_id,
            'user_id' => $userId
        ]);

        // Lesson complete = content + quiz pass; course complete = saare lessons (certificate bhi wahin se)
        $summary = $progressService->sync($booking, $session->module);
        $lesson = $session->module_id ? ($summary['lessons'][$session->module_id] ?? null) : null;

        return response()->json([
            'status' => true,
            'message' => 'Content marked as complete successfully.',
            'progress' => (int) $booking->progress,
            'course_status' => $booking->course_status,
            'lesson' => $lesson ? [
                'id' => $session->module_id,
                'contents_completed' => $lesson['contents_completed'],
                'quiz_required' => $lesson['contents_completed'] && $lesson['quiz'] && !$lesson['quiz_passed'],
                'completed' => $lesson['completed'],
            ] : null,
        ]);
    }

    /**
     * GET /config/payments  (purana /config/stripe-key bhi)
     * App RevenueCat SDK mein `Purchases.logIn(app_user_id)` isi ID se kare.
     */
    public function paymentConfig(Request $request)
    {
        return response()->json([
            'status' => true,
            'provider' => 'revenuecat',
            'app_user_id' => RevenueCatClient::appUserId($request->user()),
            'wallet_balance' => (float) $request->user()->fresh()->wallet_balance,
            'price_tiers' => [
                'prefix' => PriceTiers::prefix(),   // product_id = prefix + amount, e.g. "bca_130"
                'step' => PriceTiers::step(),       // $5
                'max' => PriceTiers::max(),         // $1000
            ],
            'key' => null, // Stripe ab use nahi hota
        ]);
    }

    /** POST /purchases/restore: jo purchases kisi order par nahi lagi unhein lagao / wallet mein daalo */
    public function restorePurchases(Request $request, PurchaseService $purchases)
    {
        $purchases->restore($request->user());

        return response()->json([
            'status' => true,
            'message' => 'Purchases restored.',
            'course_ids' => CourseBooking::where('user_id', $request->user()->id)->where('payment_status', 'paid')->pluck('course_id'),
            'wallet_balance' => (float) $request->user()->fresh()->wallet_balance,
        ]);
    }

    public function courseCounts(Request $request)
    {
        $userId = auth()->id();

        if ($request->has('status')) {
            $count = CourseBooking::where('user_id', $userId)
                ->where('course_status', $request->status)
                ->count();

            return response()->json([
                'status' => true,
                'count' => $count
            ]);
        }

        $counts = CourseBooking::where('user_id', $userId)
            ->selectRaw('course_status, count(*) as count')
            ->groupBy('course_status')
            ->pluck('count', 'course_status');

        return response()->json([
            'status' => true,
            'completed' => $counts['completed'] ?? 0,
            'in_progress' => $counts['in_progress'] ?? 0
        ]);
    }

    /** POST /course/{id}/save: toggle save (Profile -> Save Content) */
    public function toggleSaveCourse($id)
    {
        $course = Course::where('status', true)->findOrFail($id);
        $result = auth()->user()->savedCourses()->toggle($course->id);
        $saved = in_array($course->id, $result['attached']);

        return response()->json([
            'status' => true,
            'is_saved' => $saved,
            'message' => $saved ? 'Course saved.' : 'Course removed from saved.',
        ]);
    }

    /** GET /saved-courses */
    public function savedCourses(Request $request)
    {
        $courses = auth()->user()->savedCourses()
            ->with('category')
            ->where('courses.status', true)
            ->orderByPivot('created_at', 'desc')
            ->paginate(20);

        return response()->json(['status' => true, 'courses' => $courses]);
    }

    /** GET /recently-viewed: My Courses -> "Recently Viewed" (sirf woh jo khareede nahi) */
    public function recentlyViewed(Request $request)
    {
        $userId = auth()->id();

        $courses = Course::query()
            ->select('courses.*', 'course_views.viewed_at')
            ->join('course_views', 'course_views.course_id', '=', 'courses.id')
            ->where('course_views.user_id', $userId)
            ->where('courses.status', true)
            ->whereNotIn('courses.id', CourseBooking::where('user_id', $userId)->where('payment_status', 'paid')->select('course_id'))
            ->orderByDesc('course_views.viewed_at')
            ->limit(min(max((int) $request->query('limit', 10), 1), 30))
            ->get();

        return response()->json(['status' => true, 'courses' => $courses]);
    }

    /**
     * Course Detail -> "Curriculum" tab. Lessons -> contents (video / PDF / text / image) + aakhir mein quiz.
     * File URL aur `completed` sirf enrolled user ko.
     */
    private function curriculum(Course $course, ?int $enrolledUserId): array
    {
        $summary = app(LessonProgressService::class)->summary($course, $enrolledUserId);

        $lessons = [];
        foreach ($course->modules as $i => $module) {
            $state = $summary['lessons'][$module->id];

            $contents = [];
            foreach ($module->sessions as $j => $s) {
                $contents[] = [
                    'id' => $s->id,
                    'number' => $j + 1,
                    'title' => $s->title,
                    'description' => $s->description,
                    'duration_seconds' => $s->duration_seconds,
                    'duration_label' => $this->durationLabel($s->duration_seconds),
                    'mime_type' => $s->mime_type,
                    'file_url' => $enrolledUserId && $s->file_path ? Media::url($s->file_path) : null,
                    'completed' => in_array($s->id, $state['done_session_ids'], true),
                ];
            }

            $quiz = $state['quiz'];
            $lessons[] = [
                'id' => $module->id,
                'number' => $i + 1,
                'title' => $module->title,
                'contents_count' => count($contents),
                'duration_seconds' => array_sum(array_column($contents, 'duration_seconds')),
                'contents_completed' => $state['contents_completed'],
                'completed' => $state['completed'],
                'contents' => $contents,
                'quiz' => $quiz ? [
                    'id' => $quiz->id,
                    'questions_count' => $quiz->questions_count,
                    'pass_percentage' => $quiz->pass_percentage,
                    'passed' => $state['quiz_passed'],
                    'best_score' => $state['best_score'],
                    'attempts_count' => $state['attempts_count'],
                ] : null,
            ];
        }

        return [
            'lessons_count' => count($lessons),
            'contents_count' => array_sum(array_column($lessons, 'contents_count')),
            'quizzes_count' => count(array_filter(array_column($lessons, 'quiz'))),
            'duration_seconds' => array_sum(array_column($lessons, 'duration_seconds')),
            'progress' => $enrolledUserId ? $summary['progress'] : null,
            'lessons' => $lessons,
        ];
    }

    private function durationLabel(?int $seconds): ?string
    {
        if (!$seconds) {
            return null;
        }

        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);

        return $h ? "{$h}h {$m}m" : ($m ? "{$m}m" : "{$seconds}s");
    }
}
