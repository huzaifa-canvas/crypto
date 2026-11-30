<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ConsultationBooking extends Model
{
    public const STATUS_PENDING = 'pending';     // payment chal rahi hai
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [self::STATUS_PENDING, self::STATUS_CONFIRMED, self::STATUS_COMPLETED, self::STATUS_CANCELLED];
    public const PAYMENT_STATUSES = ['pending', 'paid', 'credited', 'refunded'];

    /** Itne minute se purani "pending" booking slot block nahi karti (payment adhoori reh gayi). */
    public const PENDING_HOLD_MINUTES = 15;

    protected $fillable = [
        'reference', 'user_id', 'consultant_id', 'starts_at', 'ends_at', 'duration_minutes', 'topic',
        'status', 'amount', 'currency', 'payment_status', 'charge_id', 'refund_id',
        'meeting_provider', 'meeting_id', 'meeting_url', 'meeting_meta',
        'reminder_sent_at', 'cancelled_at', 'cancelled_by', 'cancel_reason', 'admin_notes',
    ];

    protected $casts = [
        'starts_at'        => 'datetime',
        'ends_at'          => 'datetime',
        'duration_minutes' => 'integer',
        'amount'           => 'decimal:2',
        'meeting_meta'     => 'array',
        'reminder_sent_at' => 'datetime',
        'cancelled_at'     => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (ConsultationBooking $booking) {
            $booking->reference ??= 'CS-' . strtoupper(Str::random(8));
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function consultant()
    {
        return $this->belongsTo(Consultant::class)->withTrashed();
    }

    public function review()
    {
        return $this->hasOne(ConsultantReview::class, 'booking_id');
    }

    /** Woh bookings jo slot gher rahi hain. */
    public function scopeBlocking($query)
    {
        return $query->where(function ($q) {
            $q->whereIn('status', [self::STATUS_CONFIRMED, self::STATUS_COMPLETED])
                ->orWhere(fn ($p) => $p->where('status', self::STATUS_PENDING)
                    ->where('created_at', '>=', now()->subMinutes(self::PENDING_HOLD_MINUTES)));
        });
    }

    public function scopeUpcoming($query)
    {
        return $query->where('status', self::STATUS_CONFIRMED)->where('ends_at', '>', now());
    }

    public function canBeCancelledByUser(): bool
    {
        return $this->status === self::STATUS_CONFIRMED
            && $this->starts_at->gt(now()->addHours(Setting::consultationCancelHours()));
    }

    public function canBeReviewed(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }
}
