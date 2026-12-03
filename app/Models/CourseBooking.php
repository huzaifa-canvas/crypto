<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CourseBooking extends Model
{
    use HasFactory;

    protected $fillable = ['course_id','user_id','course_status', 'payment_status','progress','booking_date','meta'];
    protected $casts = ['meta' => 'array'];

    public function course(){ return $this->belongsTo(Course::class); }
    public function user(){ return $this->belongsTo(\App\Models\User::class); }
    public function payment(){ return $this->hasOne(Payments::class); }
    public function certificate(){ return $this->hasOne(CourseCertificate::class, 'course_booking_id'); }

    protected static function booted(): void
    {
        // Course complete (app se ya admin se) → certificate. PDF fail ho to completion na ruke.
        static::saved(function (CourseBooking $booking) {
            if ($booking->course_status === 'completed'
                && ($booking->wasRecentlyCreated || $booking->wasChanged(['course_status', 'payment_status']))) {
                try {
                    app(\App\Services\Certificates\CertificateService::class)->issueFor($booking);
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        });
    }
}
