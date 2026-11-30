<?php

use App\Http\Controllers\CourseBookingController;
use App\Http\Controllers\CourseCategoryController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\CourseSessionController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return redirect('login');
});

// Public pages (privacy policy, terms, help): login ke baghair, app/store links ke liye
Route::get('/pages/{slug}', [App\Http\Controllers\PageController::class, 'show'])
    ->where('slug', '[a-z0-9-]+')
    ->name('pages.show');

Route::get('/dashboard',[App\Http\Controllers\DashboardController::class, 'index'])->middleware(['auth', 'admin'])->name('dashboard');
// Route::get('/categories', [CourseCategorieController::class, 'index'])->name('categories');

Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});


Route::middleware(['auth', 'admin'])->group(function(){
    Route::resource('/categories', CourseCategoryController::class);
    Route::resource('/courses', CourseController::class);
    Route::post('/courses/{course}/sessions', [CourseSessionController::class,'store'])->name('courses.sessions.store');
    Route::put('/sessions/{session}', [CourseSessionController::class,'update'])->name('sessions.update');
    Route::delete('/sessions/{session}', [CourseSessionController::class,'destroy'])->name('sessions.destroy');

    Route::post('/courses/{course}/modules', [App\Http\Controllers\CourseModuleController::class, 'store'])->name('courses.modules.store');
    Route::put('/modules/{module}', [App\Http\Controllers\CourseModuleController::class, 'update'])->name('modules.update');
    Route::delete('/modules/{module}', [App\Http\Controllers\CourseModuleController::class, 'destroy'])->name('modules.destroy');

    Route::post('/courses/{course}/book', [CourseBookingController::class,'book'])->name('courses.book');
    Route::resource('/bookings', CourseBookingController::class);
    Route::resource('/payments', PaymentController::class)->only(['index', 'show']);
    
    Route::resource('/users', \App\Http\Controllers\UserController::class)->only(['index', 'show', 'edit', 'update', 'destroy']);
});

// Consultations, referrals, forum moderation, settings (admin only)
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(__DIR__.'/admin.php');

require __DIR__.'/auth.php';
