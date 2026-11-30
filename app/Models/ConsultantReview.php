<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConsultantReview extends Model
{
    protected $fillable = ['consultant_id', 'user_id', 'booking_id', 'rating', 'review'];

    protected $casts = ['rating' => 'integer'];

    public function consultant()
    {
        return $this->belongsTo(Consultant::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function booking()
    {
        return $this->belongsTo(ConsultationBooking::class, 'booking_id');
    }
}
