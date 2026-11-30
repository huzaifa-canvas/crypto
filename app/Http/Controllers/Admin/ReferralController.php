<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Notifications\AppNotification;
use App\Services\WalletService;
use Illuminate\Http\Request;

/**
 * Referral = signup bonus → referrer ka wallet (sirf course / consultation discount ke liye).
 * Admin yahan dekhta hai kis ne kis ko refer kiya, kis ke wallet mein kitna hai, aur zarurat ho to adjust karta hai.
 */
class ReferralController extends Controller
{
    /** GET /admin/referrals?tab=referrals|wallets&search= */
    public function index(Request $request)
    {
        $tab = $request->query('tab') === 'wallets' ? 'wallets' : 'referrals';
        $search = trim((string) $request->query('search'));

        $summary = [
            'reward'         => Setting::referralSignupReward(),
            'total_bonuses'  => (float) WalletTransaction::where('type', WalletTransaction::TYPE_REFERRAL_BONUS)->sum('amount'),
            'referrals'      => WalletTransaction::where('type', WalletTransaction::TYPE_REFERRAL_BONUS)->count(),
            'used'           => abs((float) WalletTransaction::where('type', WalletTransaction::TYPE_CHECKOUT_DISCOUNT)->sum('amount'))
                - (float) WalletTransaction::where('type', WalletTransaction::TYPE_CHECKOUT_RETURN)->sum('amount'),
            'outstanding'    => (float) User::where('wallet_balance', '>', 0)->sum('wallet_balance'),
            'wallets_to_pay' => User::where('wallet_balance', '>', 0)->count(),
        ];

        $userSearch = function ($q) use ($search) {
            $term = '%' . $search . '%';
            $q->where(fn ($w) => $w->where('email', 'like', $term)
                ->orWhere('first_name', 'like', $term)
                ->orWhere('last_name', 'like', $term)
                ->orWhere('referral_code', 'like', $term));
        };

        if ($tab === 'wallets') {
            $rows = User::query()
                ->select('id', 'first_name', 'last_name', 'email', 'referral_code', 'wallet_balance')
                ->whereHas('walletTransactions')
                ->withCount('referrals')
                ->withSum(['walletTransactions as total_earned' => fn ($q) => $q->where('type', WalletTransaction::TYPE_REFERRAL_BONUS)], 'amount')
                ->when($search !== '', $userSearch)
                ->orderByDesc('wallet_balance')
                ->paginate(15)
                ->withQueryString();
        } else {
            $rows = WalletTransaction::with(['user:id,first_name,last_name,email,referral_code', 'referredUser:id,first_name,last_name,email,created_at'])
                ->where('type', WalletTransaction::TYPE_REFERRAL_BONUS)
                ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                    ->whereHas('user', $userSearch)
                    ->orWhereHas('referredUser', $userSearch)))
                ->latest('id')
                ->paginate(15)
                ->withQueryString();
        }

        $recentPayouts = WalletTransaction::with('user:id,first_name,last_name,email', 'admin:id,first_name,last_name')
            ->where('type', WalletTransaction::TYPE_ADJUSTMENT)
            ->latest('id')
            ->limit(8)
            ->get();

        return view('admin.referrals.index', compact('tab', 'summary', 'rows', 'recentPayouts'));
    }

    /**
     * POST /admin/referrals/adjust {user_id, amount (+ ya −), note}
     * Wallet cash nahi hota (sirf booking discount), is liye admin sirf support ke liye balance adjust karta hai.
     */
    public function adjust(Request $request, WalletService $wallet)
    {
        $data = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'amount'  => 'required|numeric|between:-100000,100000|not_in:0',
            'note'    => 'required|string|max:255',
        ]);

        $user = User::findOrFail($data['user_id']);
        $amount = round((float) $data['amount'], 2);

        try {
            $wallet->post($user, $amount, WalletTransaction::TYPE_ADJUSTMENT, $data['note'], null, $request->user()->id);
        } catch (\RuntimeException) {
            return back()->with('error', 'Wallet balance cannot go below $0 (current: $' . number_format((float) $user->wallet_balance, 2) . ').');
        }

        $user->notify(new AppNotification('referral', 'wallet_adjustment', 'Wallet updated',
            sprintf('%s$%s %s your wallet: %s', $amount > 0 ? '+' : '−', number_format(abs($amount), 2), $amount > 0 ? 'added to' : 'removed from', $data['note']),
            ['amount' => $amount]));

        return back()->with('success', sprintf('Wallet of %s adjusted by %s$%s.', $user->email, $amount > 0 ? '+' : '−', number_format(abs($amount), 2)));
    }
}
