<?php

use App\Http\Controllers\Admin\ConsultantController;
use App\Http\Controllers\Admin\ConsultationBookingController;
use App\Http\Controllers\Admin\SpecializationController;
use Illuminate\Support\Facades\Route;

// Consultations admin routes (names: admin.consultants.*, admin.specializations.*, admin.consultations.*)

Route::resource('specializations', SpecializationController::class)->except('show');
Route::resource('consultants', ConsultantController::class);

Route::get('consultations', [ConsultationBookingController::class, 'index'])->name('consultations.index');
Route::get('consultations/{consultation}', [ConsultationBookingController::class, 'show'])->name('consultations.show');
Route::patch('consultations/{consultation}', [ConsultationBookingController::class, 'update'])->name('consultations.update');
Route::post('consultations/{consultation}/complete', [ConsultationBookingController::class, 'complete'])->name('consultations.complete');
Route::post('consultations/{consultation}/cancel', [ConsultationBookingController::class, 'cancel'])->name('consultations.cancel');
