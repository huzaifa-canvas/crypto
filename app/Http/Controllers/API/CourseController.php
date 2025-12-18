<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Course;
use App\Models\CourseBooking;
use App\Models\CourseCategorie;
use App\Models\CourseProgress;
use App\Models\CourseRating;
use App\Models\CourseSession;
use App\Models\Payment;
use Illuminate\Support\Facades\Validator;

use Stripe\Stripe;
use Stripe\PaymentIntent;
use Stripe\Exception\ApiErrorException;



class CourseController extends Controller
{
    // 1: Active Categories
    public function activeCategories()
    {
        $categories = CourseCategorie::where('status', true)->latest()->paginate(10);
        return response()->json([
            'status' => true,
            'categories' => $categories
        ]);
    }

    // 2: Active Courses
    public function activeCourses()
    {
        $courses = Course::with('category', 'sessions')->where('status', true)->latest()->paginate(10);
        return response()->json([
            'status' => true,
            'courses' => $courses
        ]);
    }

    // 3: Featured Courses
    public function featuredCourses()
    {
        $featuredCourses = Course::with('category', 'sessions')->where('status', true)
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

        $ratings = $course->ratings()->with('user:id,first_name,last_name')->latest()->paginate(10);

        $averageRating = round($course->ratings()->avg('rating'), 2);

        return response()->json([
            'status' => true,
            'average_rating' => $averageRating,
            'total_ratings' => $ratings->count(),
            'ratings' => $ratings
        ]);
    }

    public function bookCourse(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'payment_status' => 'required|in:pending,paid,cancelled'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors(), 'status' => false], 422);
        }

        $course = Course::findOrFail($id);

        // Check if already enrolled
        $alreadyEnrolled = CourseBooking::where('course_id', $id)->where('user_id', auth()->id())->where('payment_status', '!=', 'cancelled')->exists();

        if ($alreadyEnrolled) {
            return response()->json([
                'status' => false,
                'message' => 'You are already enrolled in this course.'
            ], 400);
        }

        try {


          Stripe::setApiKey(config('services.stripe.secret'));
            $paymentIntent = PaymentIntent::create([
                'amount' => (int) ($course->price * 100),
                'currency' => 'usd',
                'payment_method' => $request->payment_method,
                'customer' =>  auth()->id(),
                'confirmation_method' => 'automatic',
                'confirm' => true,
                'description' => $course->description ?? 'One-time payment',
                'statement_descriptor_suffix' => 'Course Fee',
                'metadata' => [
                    'user_id' => auth()->id(),
                ],
            ], [
                'idempotency_key' => uniqid('pi_', true),
            ]);
            $paymentData  = new Payment();
            $paymentData->user_id = auth()->id();
            $paymentData->course_booking_id = $booking->id;
            $paymentData->amount = $paymentIntent->amount / 100;
            $paymentData->currency = $paymentIntent->currency;
            $paymentData->payment_intent_id = $paymentIntent->id;
            $paymentData->status = $paymentIntent->status;
            $paymentData->save();

            $booking = CourseBooking::create([
                'course_id' => $id,
                'user_id' => auth()->id(),
                'payment_status' => $paymentIntent->status,
                'booking_date' => now()
            ]);
            return response()->json([
                'status' => 'success',
                 'message' => 'Course booked successfully.',
                'data' => [
                    'booking' => $booking,
                    'payment_intent_id' => $paymentIntent->id,
                    'amount' => $paymentIntent->amount / 100,
                    'currency' => $paymentIntent->currency,
                    'status' => $paymentIntent->status,
                ],
            ], 200);

        } catch (ApiErrorException $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
                'stripe_code' => $e->getStripeCode(),
            ], 400);
        }

    }

    public function updatePaymentStatus(Request $request, $id)
    {
         $validator = Validator::make($request->all(), [
            'payment_status' => 'required|in:pending,paid,cancelled'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors(), 'status' => false], 422);
        }

        $booking = CourseBooking::findOrFail($id);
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
        $query = CourseBooking::with('course.sessions')->where('user_id', auth()->id());

        if ($request->filled('course_status')) {
           $query->where('course_status', $request->course_status);
        }

        if ($request->filled('payment_status')) {
           $query->where('payment_status', $request->payment_status);
        }

        $courses = $query->latest()->paginate(10);
        return response()->json([
            'status' => true,
            'booking' => $courses
        ]);
    }

    //  Mark a session as complete
    public function markSessionComplete(Request $request, $booking_id, $session_id)
    {

        $booking = CourseBooking::findOrFail($booking_id);
        $session = CourseSession::findOrFail($session_id);

        $userId = auth()->id();

        // Check if already completed

        $exists = CourseProgress::where('session_id', $session_id)->where('user_id', $userId)->exists();

        if ($exists) {
            return response()->json([
                'status' => false,
                'message' => 'This session is already marked as complete.'
            ], 409);
        }

        CourseProgress::create([
            'course_id' => $session->course->id,
            'session_id' => $session_id,
            'user_id' => $userId
        ]);

        $totalSessions = $session->course->sessions->count();
        $completedSessions = CourseProgress::where('course_id', $session->course->id)->where('user_id', $userId)->count();
        $progress = round(($completedSessions / $totalSessions) * 100);

        // $booking = CourseBooking::where('course_id', $session->course->id)->where('user_id', $userId)->where('payment_status', 'paid');

        $booking->progress = $progress;

        if ($completedSessions == $totalSessions) {
           $booking->course_status = 'completed';
        } else{
            $booking->course_status = 'in_progress';
        }
        $booking->save();

        return response()->json([
            'status' => true,
            'message' => 'Session marked as complete successfully.'
        ]);
    }
}
