<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\CourseBooking;

class Payments extends Model
{
    use HasFactory;
    protected $table = 'payments';


    protected $fillable = [
        'user_id',
        'course_booking_id',
        'amount',
        'status',
        'charge_id',
        'currency',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function booking()
    {
        return $this->belongsTo(CourseBooking::class, 'course_booking_id');
    }
}
