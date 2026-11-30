<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CheckoutOrder extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_EXPIRED = 'expired';

    public const ITEM_COURSE = 'course';
    public const ITEM_CONSULTATION = 'consultation_booking';

    /** Itni der mein purchase na aaye to order expire, wallet wapas. */
    public const EXPIRES_MINUTES = 60;

    protected $fillable = [
        'reference', 'user_id', 'item_type', 'item_id', 'list_price', 'wallet_amount', 'payable_amount',
        'product_id', 'status', 'store_purchase_id', 'paid_at', 'expires_at',
    ];

    protected $casts = [
        'list_price'     => 'decimal:2',
        'wallet_amount'  => 'decimal:2',
        'payable_amount' => 'decimal:2',
        'paid_at'        => 'datetime',
        'expires_at'     => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (CheckoutOrder $order) {
            $order->reference ??= 'OR-' . strtoupper(Str::random(8));
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function purchase()
    {
        return $this->belongsTo(StorePurchase::class, 'store_purchase_id');
    }

    public function course()
    {
        return $this->belongsTo(Course::class, 'item_id');
    }

    public function consultationBooking()
    {
        return $this->belongsTo(ConsultationBooking::class, 'item_id');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /** App ko kya dikhana / khareedna hai. */
    public function toPaymentArray(): array
    {
        return [
            'order_id'       => $this->id,
            'reference'      => $this->reference,
            'status'         => $this->status,          // pending | paid | cancelled | expired
            'provider'       => 'revenuecat',
            'product_id'     => $this->product_id,      // RevenueCat se ye product khareedo
            'list_price'     => (float) $this->list_price,
            'wallet_used'    => (float) $this->wallet_amount,
            'payable_amount' => (float) $this->payable_amount,
            'expires_at'     => $this->expires_at?->toIso8601ZuluString(),
        ];
    }
}
