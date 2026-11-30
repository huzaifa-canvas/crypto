<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StorePurchase extends Model
{
    public const STATUS_UNCLAIMED = 'unclaimed';
    public const STATUS_CLAIMED = 'claimed';
    public const STATUS_REFUNDED = 'refunded';

    protected $fillable = [
        'user_id', 'app_user_id', 'transaction_id', 'product_id', 'store', 'environment',
        'price_usd', 'price_local', 'currency', 'purchased_at', 'status',
        'purchasable_type', 'purchasable_id', 'claimed_at', 'refunded_at', 'source', 'raw',
    ];

    protected $casts = [
        'price_usd'    => 'decimal:2',
        'price_local'  => 'decimal:2',
        'purchased_at' => 'datetime',
        'claimed_at'   => 'datetime',
        'refunded_at'  => 'datetime',
        'raw'          => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeUnclaimed($query)
    {
        return $query->where('status', self::STATUS_UNCLAIMED);
    }
}
