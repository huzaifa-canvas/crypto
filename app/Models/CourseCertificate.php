<?php

namespace App\Models;

use App\Support\Media;
use Illuminate\Database\Eloquent\Model;

class CourseCertificate extends Model
{
    protected $fillable = ['certificate_no', 'user_id', 'course_id', 'course_booking_id', 'recipient_name', 'course_name', 'issued_at', 'file_path'];

    protected $casts = ['issued_at' => 'datetime'];

    public function user() { return $this->belongsTo(User::class); }
    public function course() { return $this->belongsTo(Course::class); }
    public function booking() { return $this->belongsTo(CourseBooking::class, 'course_booking_id'); }

    /** Mobile app ke liye */
    public function toApiArray(): array
    {
        return [
            'id'             => $this->id,
            'certificate_no' => $this->certificate_no,
            'recipient_name' => $this->recipient_name,
            'course'         => [
                'id'                => $this->course_id,
                'name'              => $this->course_name,
                'feature_image_url' => $this->course?->feature_image ? Media::url($this->course->feature_image) : null,
            ],
            'booking_id'     => $this->course_booking_id,
            'issued_at'      => $this->issued_at?->toIso8601String(),
            'pdf_url'        => $this->file_path ? Media::url($this->file_path) : null,
        ];
    }
}
