<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CheckoutOrder;
use App\Models\StorePurchase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * RevenueCat (App Store / Google Play) purchases ka ledger: kya khareeda gaya, kis par laga,
 * kaunsa abhi credit hai, kaunsa refund hua. Webhook events ki health bhi yahin dikhti hai.
 */
class StorePurchaseController extends Controller
{
    public const STATUSES = [StorePurchase::STATUS_UNCLAIMED, StorePurchase::STATUS_CLAIMED, StorePurchase::STATUS_REFUNDED];

    public function index(Request $request)
    {
        $purchases = StorePurchase::with('user:id,first_name,last_name,email')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->search . '%';
                $q->where(fn ($w) => $w->where('transaction_id', 'like', $term)
                    ->orWhere('product_id', 'like', $term)
                    ->orWhereHas('user', fn ($u) => $u->where('email', 'like', $term)));
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $totals = [
            'revenue'   => (float) StorePurchase::where('status', '!=', StorePurchase::STATUS_REFUNDED)->sum('price_usd'),
            'claimed'   => StorePurchase::where('status', StorePurchase::STATUS_CLAIMED)->count(),
            'unclaimed' => StorePurchase::where('status', StorePurchase::STATUS_UNCLAIMED)->count(),
            'refunded'  => StorePurchase::where('status', StorePurchase::STATUS_REFUNDED)->count(),
        ];

        $webhook = [
            'configured'  => (bool) config('services.revenuecat.webhook_auth'),
            'api_key'     => (bool) config('services.revenuecat.secret_key'),
            'last_event'  => DB::table('revenuecat_events')->latest('id')->first(),
            'failed'      => DB::table('revenuecat_events')->whereNotNull('error')->whereNull('processed_at')->count(),
        ];

        $orders = CheckoutOrder::whereIn('id', $purchases->getCollection()
            ->where('purchasable_type', 'checkout_order')->pluck('purchasable_id'))->get()->keyBy('id');

        return view('admin.purchases.index', [
            'purchases' => $purchases,
            'orders'    => $orders,
            'totals'    => $totals,
            'webhook'   => $webhook,
            'statuses'  => self::STATUSES,
        ]);
    }
}
