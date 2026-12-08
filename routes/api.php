<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\CertificateController;
use App\Http\Controllers\API\CourseController;
use App\Http\Controllers\API\NotificationController;
use App\Http\Controllers\API\QuizController;
use App\Http\Controllers\API\AppController;
use App\Http\Controllers\API\CheckoutController;
use App\Http\Controllers\API\ConsultationController;
use App\Http\Controllers\API\SocialAuthController;
use App\Http\Controllers\API\RevenueCatWebhookController;
use App\Http\Controllers\API\Forum\CommentController;
use App\Http\Controllers\API\Forum\CommunityController;
use App\Http\Controllers\API\Forum\ForumProfileController;
use App\Http\Controllers\API\Forum\PostController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::fallback(function(){
    return response()->json([
        'status' => false,
        'message' => 'API route not found.',
    ], 404);
});

// Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
//     return $request->user();
// });

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/verify-reset-password', [AuthController::class, 'verifyAndReset']);

// Google / Apple login, referral code check, privacy/terms/help pages (login ke baghair)
Route::post('/auth/social', [SocialAuthController::class, 'login'])->middleware('throttle:20,1');
Route::post('/referral/validate', [AppController::class, 'validateReferral'])->middleware('throttle:30,1');
Route::get('/pages/{slug}', [AppController::class, 'page']);

// RevenueCat webhook (Authorization header se verify, sanctum nahi)
Route::post('/webhooks/revenuecat', [RevenueCatWebhookController::class, 'handle'])->withoutMiddleware('throttle:api');

Route::middleware('auth:sanctum')->group(function () {
    // ---------------- Home / Profile / Settings / Referral ----------------
    Route::get('/home', [AppController::class, 'home']);
    Route::get('/profile/overview', [AppController::class, 'profile']);
    Route::post('/user/settings', [AppController::class, 'updateSettings']);
    Route::get('/referral', [AppController::class, 'referral']);
    Route::get('/referral/history', [AppController::class, 'referralHistory']);
    Route::get('/wallet', [AppController::class, 'wallet']);

    // ---------------- Courses (extra) ----------------
    Route::post('/course/{id}/save', [CourseController::class, 'toggleSaveCourse']);
    Route::get('/saved-courses', [CourseController::class, 'savedCourses']);
    Route::get('/recently-viewed', [CourseController::class, 'recentlyViewed']);

    // ---------------- Consultations ----------------
    Route::get('/consultation/specializations', [ConsultationController::class, 'specializations']);
    Route::get('/consultants', [ConsultationController::class, 'index']);
    Route::get('/consultants/{id}', [ConsultationController::class, 'show'])->whereNumber('id');
    Route::get('/consultants/{id}/slots', [ConsultationController::class, 'slots'])->whereNumber('id');
    Route::get('/consultants/{id}/available-dates', [ConsultationController::class, 'availableDates'])->whereNumber('id');
    Route::post('/consultants/{id}/book', [ConsultationController::class, 'book'])->whereNumber('id')->middleware('throttle:10,1');
    Route::get('/my-consultations', [ConsultationController::class, 'myBookings']);
    Route::get('/my-consultations/{id}', [ConsultationController::class, 'myBooking'])->whereNumber('id');
    Route::post('/my-consultations/{id}/confirm-payment', [ConsultationController::class, 'confirmPayment'])->whereNumber('id')->middleware('throttle:30,1');
    Route::post('/my-consultations/{id}/cancel', [ConsultationController::class, 'cancel'])->whereNumber('id');
    Route::post('/my-consultations/{id}/review', [ConsultationController::class, 'review'])->whereNumber('id');

    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/user/update', [AuthController::class, 'updateProfile']);
    Route::post('/reset-password', [AuthController::class, 'changePassword']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/course-categories', [CourseController::class, 'activeCategories']);
    Route::get('/courses', [CourseController::class, 'activeCourses']);
    Route::get('/course/{id}', [CourseController::class, 'activeCourse']);
    Route::get('/featured-courses', [CourseController::class, 'featuredCourses']);

    // Payments: RevenueCat (in-app purchase). stripe-key purana URL, ab payment config deta hai.
    Route::get('/config/payments', [CourseController::class, 'paymentConfig']);
    Route::get('/config/stripe-key', [CourseController::class, 'paymentConfig']);
    Route::post('/purchases/restore', [CourseController::class, 'restorePurchases'])->middleware('throttle:10,1');
    Route::get('/user/course-counts', [CourseController::class, 'courseCounts']);

    Route::post('/course/{id}/rate', [CourseController::class, 'addCourseRate']);
    Route::get('/course/{id}/ratings', [CourseController::class, 'getRatings']);

    Route::post('/course/{id}/checkout', [CourseController::class, 'bookCourse'])->middleware('throttle:20,1');

    // Checkout orders (course + consultation): status, confirm (RevenueCat purchase ke baad), cancel
    Route::get('/checkout/{id}', [CheckoutController::class, 'show'])->whereNumber('id');
    Route::post('/checkout/{id}/confirm', [CheckoutController::class, 'confirm'])->whereNumber('id')->middleware('throttle:30,1');
    Route::post('/checkout/{id}/cancel', [CheckoutController::class, 'cancel'])->whereNumber('id');
    Route::post('/course/{id}/book', [CourseController::class, 'bookCourse'])->middleware('throttle:20,1');
    Route::post('/booking/{id}/payment-status', [CourseController::class, 'updatePaymentStatus']);
    Route::get('/my-courses', [CourseController::class, 'myCourses']);
    Route::get('/my-course/{id}', [CourseController::class, 'myCourse']);

    // Course complete hone par certificate (PDF)
    Route::get('/certificates', [CertificateController::class, 'index']);
    Route::get('/certificates/{id}', [CertificateController::class, 'show'])->whereNumber('id');

    Route::post('/courses/progress/{booking_id}/{session_id}', [CourseController::class, 'markSessionComplete']);

    // Lesson ke aakhir ka quiz ({id} = curriculum.lessons[].id)
    Route::get('/lessons/{id}/quiz', [QuizController::class, 'show'])->whereNumber('id');
    Route::post('/lessons/{id}/quiz/submit', [QuizController::class, 'submit'])->whereNumber('id')->middleware('throttle:30,1');
    Route::get('/lessons/{id}/quiz/attempts', [QuizController::class, 'attempts'])->whereNumber('id');

    // ---------------- Notifications + FCM device token ----------------
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead']);
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);
    Route::post('/device-token', [NotificationController::class, 'storeDeviceToken']);
    Route::delete('/device-token', [NotificationController::class, 'destroyDeviceToken']);

    // ---------------- Community Forum ----------------
    Route::prefix('forum')->group(function () {
        // Communities
        Route::get('/communities', [CommunityController::class, 'index']);
        Route::post('/communities', [CommunityController::class, 'store'])->middleware('throttle:5,60');
        Route::get('/communities/{community}', [CommunityController::class, 'show']);
        Route::post('/communities/{community}/update', [CommunityController::class, 'update']);
        Route::delete('/communities/{community}', [CommunityController::class, 'destroy']);
        Route::post('/communities/{community}/join', [CommunityController::class, 'join']);
        Route::post('/communities/{community}/leave', [CommunityController::class, 'leave']);
        Route::get('/communities/{community}/members', [CommunityController::class, 'members']);
        Route::post('/communities/{community}/moderators', [CommunityController::class, 'addModerator']);
        Route::delete('/communities/{community}/moderators/{user}', [CommunityController::class, 'removeModerator']);
        Route::get('/communities/{community}/posts', [PostController::class, 'communityPosts']);

        // Feed + Posts
        Route::get('/feed', [PostController::class, 'feed']);
        Route::get('/search', [PostController::class, 'search']);
        Route::post('/posts', [PostController::class, 'store'])->middleware('throttle:10,1');
        Route::get('/posts/{id}', [PostController::class, 'show'])->whereNumber('id');
        Route::post('/posts/{post}/update', [PostController::class, 'update']);
        Route::delete('/posts/{post}', [PostController::class, 'destroy']);
        Route::post('/posts/{post}/vote', [PostController::class, 'vote'])->middleware('throttle:120,1');
        Route::post('/posts/{post}/save', [PostController::class, 'toggleSave']);
        Route::post('/posts/{post}/pin', [PostController::class, 'togglePin']);
        Route::post('/posts/{post}/lock', [PostController::class, 'toggleLock']);
        Route::get('/saved-posts', [PostController::class, 'saved']);
        Route::get('/my-posts', [PostController::class, 'userPosts']);

        // Comments (nested, Reddit jaisa)
        Route::get('/posts/{post}/comments', [CommentController::class, 'index']);
        Route::post('/posts/{post}/comments', [CommentController::class, 'store'])->middleware('throttle:30,1');
        Route::get('/comments/{id}/replies', [CommentController::class, 'replies'])->whereNumber('id');
        Route::post('/comments/{comment}/update', [CommentController::class, 'update']);
        Route::delete('/comments/{comment}', [CommentController::class, 'destroy']);
        Route::post('/comments/{comment}/vote', [CommentController::class, 'vote'])->middleware('throttle:120,1');
        Route::get('/my-comments', [CommentController::class, 'userComments']);

        // User profile + report
        Route::get('/users/{user}', [ForumProfileController::class, 'show']);
        Route::get('/users/{user}/posts', [PostController::class, 'userPosts']);
        Route::get('/users/{user}/comments', [CommentController::class, 'userComments']);
        Route::post('/report', [ForumProfileController::class, 'report'])->middleware('throttle:20,1');
    });
});
