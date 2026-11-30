<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\Payments\PurchaseService;
use App\Services\Payments\RevenueCatClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * POST /api/webhooks/revenuecat
 * RevenueCat dashboard → Integrations → Webhooks:
 *   URL: https://your-domain/api/webhooks/revenuecat
 *   Authorization header: .env ka REVENUECAT_WEBHOOK_AUTH
 */
class RevenueCatWebhookController extends Controller
{
    private const PURCHASE_EVENTS = ['NON_RENEWING_PURCHASE', 'INITIAL_PURCHASE'];

    public function handle(Request $request, PurchaseService $purchases)
    {
        $expected = (string) config('services.revenuecat.webhook_auth');
        $given = (string) $request->header('Authorization');

        if ($expected === '' || !(hash_equals($expected, $given) || hash_equals('Bearer ' . $expected, $given))) {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);
        }

        $event = (array) $request->input('event', []);
        $eventId = (string) ($event['id'] ?? '');
        $type = (string) ($event['type'] ?? '');

        if ($eventId === '' || $type === '') {
            return response()->json(['status' => false, 'message' => 'Invalid payload'], 422);
        }

        // Idempotency: RevenueCat retry kare to dobara process na ho
        $existing = DB::table('revenuecat_events')->where('event_id', $eventId)->first();
        if ($existing?->processed_at) {
            return response()->json(['status' => true, 'duplicate' => true]);
        }
        if (!$existing) {
            DB::table('revenuecat_events')->insert([
                'event_id'    => $eventId,
                'type'        => $type,
                'app_user_id' => $event['app_user_id'] ?? null,
                'payload'     => json_encode($event),
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        }

        try {
            $user = RevenueCatClient::resolveUser(array_merge(
                [$event['app_user_id'] ?? null, $event['original_app_user_id'] ?? null],
                (array) ($event['aliases'] ?? [])
            ));

            if (in_array($type, self::PURCHASE_EVENTS, true)) {
                $purchases->recordFromWebhook($event, $user);
            } elseif (in_array($type, ['CANCELLATION', 'REFUND'], true)
                && ($type === 'REFUND' || ($event['cancel_reason'] ?? null) === 'CUSTOMER_SUPPORT')) {
                // One-time purchase ka refund RevenueCat CANCELLATION (CUSTOMER_SUPPORT) ke taur par bhejta hai
                $purchases->refund((string) ($event['transaction_id'] ?? ''));
            }
            // TEST, TRANSFER, waghera: sirf log (revenuecat_events table)

            DB::table('revenuecat_events')->where('event_id', $eventId)
                ->update(['processed_at' => now(), 'error' => null, 'updated_at' => now()]);
        } catch (\Throwable $e) {
            Log::error('RevenueCat webhook failed', ['event' => $eventId, 'error' => $e->getMessage()]);
            DB::table('revenuecat_events')->where('event_id', $eventId)
                ->update(['error' => $e->getMessage(), 'updated_at' => now()]);

            return response()->json(['status' => false], 500); // RevenueCat retry karega
        }

        return response()->json(['status' => true]);
    }
}
