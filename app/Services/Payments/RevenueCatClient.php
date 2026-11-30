<?php

namespace App\Services\Payments;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

/**
 * RevenueCat REST API (v1) + app_user_id helpers.
 *
 * .env:
 *   REVENUECAT_SECRET_KEY=sk_xxx             (RevenueCat → Project → API keys → Secret key)
 *   REVENUECAT_WEBHOOK_AUTH=some-long-random (RevenueCat → Integrations → Webhooks → Authorization header)
 *   REVENUECAT_ALLOW_SANDBOX=true            (production par false: test purchases accept nahi hongi)
 */
class RevenueCatClient
{
    public function isConfigured(): bool
    {
        return (bool) config('services.revenuecat.secret_key');
    }

    /**
     * App ko RevenueCat SDK mein `Purchases.logIn(appUserId)` isi ID se karna hai.
     * Format "u{id}_{hmac}": guess nahi ho sakta, aur server us se user pehchan leta hai.
     */
    public static function appUserId(User $user): string
    {
        return 'u' . $user->id . '_' . substr(hash_hmac('sha256', (string) $user->id, (string) config('app.key')), 0, 16);
    }

    /** app_user_id (ya aliases) se user dhoondo; signature match na ho to null. */
    public static function resolveUser(array $candidateIds): ?User
    {
        foreach (array_filter($candidateIds) as $id) {
            if (preg_match('/^u(\d+)_[0-9a-f]{16}$/', (string) $id, $m)) {
                $user = User::find((int) $m[1]);
                if ($user && hash_equals(self::appUserId($user), (string) $id)) {
                    return $user;
                }
            }
        }

        return null;
    }

    /**
     * User ki saari one-time (non-subscription) purchases.
     *
     * @return array<int, array{transaction_id: string, product_id: string, store: ?string, environment: string, purchased_at: ?Carbon, raw: array}>
     */
    public function nonSubscriptionPurchases(string $appUserId): array
    {
        $response = Http::withToken((string) config('services.revenuecat.secret_key'))
            ->acceptJson()
            ->timeout(15)
            ->get('https://api.revenuecat.com/v1/subscribers/' . rawurlencode($appUserId));

        if ($response->status() === 404) {
            return [];
        }

        $response->throw();

        $purchases = [];
        foreach ((array) $response->json('subscriber.non_subscriptions', []) as $productId => $transactions) {
            foreach ((array) $transactions as $t) {
                $purchases[] = [
                    'transaction_id' => (string) ($t['store_transaction_id'] ?? $t['id']),
                    'product_id'     => (string) $productId,
                    'store'          => isset($t['store']) ? strtoupper($t['store']) : null,
                    'environment'    => !empty($t['is_sandbox']) ? 'SANDBOX' : 'PRODUCTION',
                    'purchased_at'   => isset($t['purchase_date']) ? Carbon::parse($t['purchase_date']) : null,
                    'raw'            => $t,
                ];
            }
        }

        return $purchases;
    }
}
