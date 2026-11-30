<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WalletTransaction extends Model
{
    public const TYPE_REFERRAL_BONUS = 'referral_bonus';    // + dost ne code se signup kiya
    public const TYPE_CHECKOUT_DISCOUNT = 'checkout_discount'; // − course / session par discount
    public const TYPE_CHECKOUT_RETURN = 'checkout_return';   // + checkout cancel / expire, discount wapas
    public const TYPE_BOOKING_REFUND = 'booking_refund';     // + session cancel, poori qeemat wallet mein
    public const TYPE_PURCHASE_CREDIT = 'purchase_credit';   // + purchase aayi lekin order khatam ho chuka tha
    public const TYPE_ADJUSTMENT = 'adjustment';             // ± admin

    protected $fillable = ['user_id', 'type', 'amount', 'balance_after', 'referred_user_id', 'description', 'created_by'];

    protected $casts = [
        'amount'        => 'decimal:2',
        'balance_after' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function referredUser()
    {
        return $this->belongsTo(User::class, 'referred_user_id')->withTrashed();
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
