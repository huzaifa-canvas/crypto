<?php

namespace App\Services;

use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;

/**
 * Wallet: sirf course / consultation ki qeemat mein discount ke liye (cash payout nahi).
 *
 * Paisa aata hai:  referral_bonus, checkout_return (checkout cancel/expire), booking_refund (session cancel),
 *                  purchase_credit (purchase aayi lekin order expire ho chuka tha), adjustment (admin)
 * Paisa jata hai:  checkout_discount (course / session par laga), adjustment (admin)
 */
class WalletService
{
    /**
     * Ledger entry (+ credit / − debit). Balance negative nahi ho sakta.
     * @throws \RuntimeException jab balance kam ho
     */
    public function post(User $user, float $amount, string $type, ?string $description = null, ?int $referredUserId = null, ?int $createdBy = null): WalletTransaction
    {
        return DB::transaction(function () use ($user, $amount, $type, $description, $referredUserId, $createdBy) {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $newBalance = round((float) $locked->wallet_balance + $amount, 2);

            if ($newBalance < 0) {
                throw new \RuntimeException('Insufficient wallet balance.');
            }

            $tx = WalletTransaction::create([
                'user_id'          => $user->id,
                'type'             => $type,
                'amount'           => round($amount, 2),
                'balance_after'    => $newBalance,
                'referred_user_id' => $referredUserId,
                'description'      => $description,
                'created_by'       => $createdBy,
            ]);

            $locked->forceFill(['wallet_balance' => $newBalance])->save();
            $user->setAttribute('wallet_balance', $newBalance);

            return $tx;
        });
    }

    public function balance(User $user): float
    {
        return (float) User::whereKey($user->id)->value('wallet_balance');
    }
}
