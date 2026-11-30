<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Notifications\AppNotification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Log;

/**
 * Referral = signup bonus → wallet.
 *
 * 1. Har user ka apna referral_code hai (signup par khud banta hai).
 * 2. Naya user signup par kisi ka code daale → referrer ke WALLET mein fixed reward
 *    (Setting: referral_signup_reward, default $5) foran credit + notification.
 * 3. Wallet ka paisa sirf course / consultation booking mein discount ke taur par lagta hai.
 */
class ReferralService
{
    public function __construct(private WalletService $wallet)
    {
    }

    public function findReferrer(?string $code): ?User
    {
        $code = strtoupper(trim((string) $code));

        return $code === '' ? null : User::where('referral_code', $code)->first();
    }

    /** Naya user referral code se aaya → referrer ko bonus. Ek referred user par sirf ek dafa. */
    public function rewardSignup(User $newUser): ?WalletTransaction
    {
        if (!$newUser->referred_by || (int) $newUser->referred_by === (int) $newUser->id) {
            return null;
        }

        $reward = Setting::referralSignupReward();
        $referrer = User::find($newUser->referred_by);

        if ($reward <= 0 || !$referrer) {
            return null;
        }

        $friend = trim($newUser->first_name . ' ' . mb_substr((string) $newUser->last_name, 0, 1)) ?: 'A friend';

        try {
            $tx = $this->wallet->post($referrer, $reward, WalletTransaction::TYPE_REFERRAL_BONUS, "{$friend} joined with your referral code", $newUser->id);
        } catch (UniqueConstraintViolationException) {
            return null; // is user ka bonus pehle hi mil chuka
        } catch (\Throwable $e) {
            // Bonus fail hone se signup fail nahi hona chahiye
            Log::error('Referral signup reward failed', ['user' => $newUser->id, 'error' => $e->getMessage()]);
            return null;
        }

        $referrer->notify(new AppNotification(
            'referral',
            'signup_bonus',
            'You earned a referral reward!',
            sprintf('%s joined with your code. $%s added to your wallet, use it on your next course or session.', $friend, number_format($reward, 2)),
            ['wallet_transaction_id' => $tx->id, 'amount' => (float) $tx->amount]
        ));

        return $tx;
    }

    /** Referral screen ke numbers. */
    public function stats(User $user): array
    {
        $bonuses = WalletTransaction::where('user_id', $user->id)->where('type', WalletTransaction::TYPE_REFERRAL_BONUS);
        $monthStart = now()->startOfMonth();

        return [
            'referral_code'        => $user->referral_code,
            'share_message'        => "Join me on Billions Crypto Academy and learn crypto from fundamentals to mastery! Use my referral code {$user->referral_code} when you sign up.",
            'reward_per_referral'  => Setting::referralSignupReward(),     // har signup par kitna
            'wallet_balance'       => $this->wallet->balance($user),       // course / session par discount ke liye
            'total_earnings'       => round((float) (clone $bonuses)->sum('amount'), 2),
            'total_used'           => round(abs((float) WalletTransaction::where('user_id', $user->id)->where('type', WalletTransaction::TYPE_CHECKOUT_DISCOUNT)->sum('amount'))
                - (float) WalletTransaction::where('user_id', $user->id)->where('type', WalletTransaction::TYPE_CHECKOUT_RETURN)->sum('amount'), 2),
            'total_referrals'      => $user->referrals()->count(),
            'referrals_this_month' => $user->referrals()->where('created_at', '>=', $monthStart)->count(),
            'earned_this_month'    => round((float) (clone $bonuses)->where('created_at', '>=', $monthStart)->sum('amount'), 2),
        ];
    }
}
