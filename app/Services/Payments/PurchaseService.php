<?php

namespace App\Services\Payments;

use App\Models\CheckoutOrder;
use App\Models\ConsultationBooking;
use App\Models\Course;
use App\Models\CourseBooking;
use App\Models\Payments;
use App\Models\StorePurchase;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Notifications\AppNotification;
use App\Services\WalletService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Checkout (RevenueCat, $5 price tiers + wallet discount).
 *
 *  1. Checkout: server qeemat − wallet ka hisaab lagata hai → CheckoutOrder (pending) + product "bca_130".
 *     Wallet ka hissa foran wallet se kat jata hai (order cancel / expire par wapas).
 *  2. App RevenueCat SDK se woh product khareedti hai.
 *  3. Confirm (app) ya webhook (RevenueCat) → purchase verify → order paid → course enrol / session confirm.
 *  Ek store transaction sirf ek dafa use hoti hai. Jo purchase kisi order se na mile woh wallet credit ban jati hai.
 */
class PurchaseService
{
    public function __construct(
        private RevenueCatClient $client,
        private WalletService $wallet,
    ) {
    }

    // ------------------------------------------------------------------ checkout

    /**
     * Course checkout. Free course → seedha enrol (CourseBooking return).
     * @throws \RuntimeException jab course khareeda na ja sake
     */
    public function checkoutCourse(User $user, Course $course, bool $useWallet): CheckoutOrder|CourseBooking
    {
        if ($existing = $this->paidCourseBooking($user, $course)) {
            return $existing;
        }

        $price = (float) $course->price;
        if ($price <= 0) {
            return $this->createCourseBooking($user, $course, null, null);
        }

        if (!PriceTiers::isTier($price)) {
            throw new \RuntimeException('This course is not available for purchase yet.');
        }

        // Isi course ka purana adhoora checkout band (wallet wapas)
        CheckoutOrder::where('user_id', $user->id)->where('item_type', CheckoutOrder::ITEM_COURSE)
            ->where('item_id', $course->id)->where('status', CheckoutOrder::STATUS_PENDING)
            ->get()->each(fn ($o) => $this->cancelOrder($o));

        return $this->createOrder($user, CheckoutOrder::ITEM_COURSE, $course->id, $price, $useWallet, "Discount on course: {$course->name}");
    }

    /** Consultation (pending hold) ka checkout. Free session → foran confirmed, null return. */
    public function checkoutConsultation(ConsultationBooking $booking, bool $useWallet): ?CheckoutOrder
    {
        $booking->loadMissing('consultant', 'user');
        $price = (float) $booking->amount;

        if ($price <= 0) {
            $booking->update(['status' => ConsultationBooking::STATUS_CONFIRMED, 'payment_status' => 'paid']);
            $this->notifyBooked($booking);
            return null;
        }

        if (!PriceTiers::isTier($price)) {
            throw new \RuntimeException('Booking for this consultant is not available yet.');
        }

        return $this->createOrder($booking->user, CheckoutOrder::ITEM_CONSULTATION, $booking->id, $price, $useWallet,
            'Discount on session with ' . ($booking->consultant?->name ?? 'consultant'));
    }

    /** App ne purchase kar li → RevenueCat se verify → order paid. */
    public function confirm(CheckoutOrder $order): CheckoutOrder
    {
        if ($order->isPending()) {
            $this->sync($order->user);
            $this->claimOrder($order);
            $this->settleOrphans($order->user);
        }

        return $order->fresh();
    }

    /** Adhoora checkout band: wallet ka discount wapas. */
    public function cancelOrder(CheckoutOrder $order, string $status = CheckoutOrder::STATUS_CANCELLED): void
    {
        DB::transaction(function () use ($order, $status) {
            $locked = CheckoutOrder::whereKey($order->id)->lockForUpdate()->first();
            if (!$locked || !$locked->isPending()) {
                return;
            }

            $locked->update(['status' => $status]);

            if ((float) $locked->wallet_amount > 0) {
                $this->wallet->post($locked->user, (float) $locked->wallet_amount, WalletTransaction::TYPE_CHECKOUT_RETURN,
                    'Checkout ' . ($status === CheckoutOrder::STATUS_EXPIRED ? 'expired' : 'cancelled') . ': discount returned');
            }

            // Consultation hold bhi chhor do
            if ($locked->item_type === CheckoutOrder::ITEM_CONSULTATION) {
                ConsultationBooking::whereKey($locked->item_id)->where('status', ConsultationBooking::STATUS_PENDING)
                    ->update(['status' => ConsultationBooking::STATUS_CANCELLED, 'cancelled_at' => now(), 'cancel_reason' => 'Payment not completed']);
            }
        });
    }

    /** Scheduler: purane pending orders expire (wallet wapas) + bachi hui purchases wallet mein. */
    public function expireOrders(): int
    {
        $count = 0;
        CheckoutOrder::where('status', CheckoutOrder::STATUS_PENDING)->where('expires_at', '<', now())
            ->get()->each(function (CheckoutOrder $o) use (&$count) {
                $this->cancelOrder($o, CheckoutOrder::STATUS_EXPIRED);
                $count++;
            });

        StorePurchase::unclaimed()->whereNotNull('user_id')->where('created_at', '<', now()->subMinutes(10))
            ->get()->each(fn ($p) => $this->autoClaim($p));

        return $count;
    }

    // ------------------------------------------------------------------ consultation cancel

    /**
     * Session cancel (user ya admin). Pending → hold chhoro. Confirmed + paid → POORI qeemat wallet mein
     * (in-app purchase ka paisa developer wapas nahi kar sakta, Apple / Google karte hain).
     * @return float wallet mein kitna gaya
     */
    public function cancelConsultation(ConsultationBooking $booking, string $by, ?string $reason): float
    {
        return DB::transaction(function () use ($booking, $by, $reason) {
            $booking = ConsultationBooking::whereKey($booking->id)->lockForUpdate()->first();

            if ($booking->status === ConsultationBooking::STATUS_PENDING) {
                CheckoutOrder::where('item_type', CheckoutOrder::ITEM_CONSULTATION)->where('item_id', $booking->id)
                    ->where('status', CheckoutOrder::STATUS_PENDING)->get()->each(fn ($o) => $this->cancelOrder($o));
            }

            $credit = 0.0;
            if ($booking->status === ConsultationBooking::STATUS_CONFIRMED && $booking->payment_status === 'paid') {
                $credit = (float) $booking->amount;
            }

            $booking->update([
                'status'         => ConsultationBooking::STATUS_CANCELLED,
                'cancelled_at'   => now(),
                'cancelled_by'   => $by,
                'cancel_reason'  => $reason,
                'payment_status' => $credit > 0 ? 'credited' : $booking->payment_status,
            ]);

            if ($credit > 0) {
                $this->wallet->post($booking->user, $credit, WalletTransaction::TYPE_BOOKING_REFUND,
                    "Session {$booking->reference} cancelled: amount returned to wallet");
            }

            return $credit;
        });
    }

    // ------------------------------------------------------------------ RevenueCat purchases

    /** RevenueCat se user ki purchases la kar ledger mein daalo. */
    public function sync(User $user): void
    {
        if (!$this->client->isConfigured()) {
            return;
        }

        try {
            $purchases = $this->client->nonSubscriptionPurchases(RevenueCatClient::appUserId($user));
        } catch (\Throwable $e) {
            Log::warning('RevenueCat sync failed', ['user' => $user->id, 'error' => $e->getMessage()]);
            return;
        }

        foreach ($purchases as $p) {
            if ($p['environment'] === 'SANDBOX' && !config('services.revenuecat.allow_sandbox')) {
                continue;
            }

            StorePurchase::firstOrCreate(
                ['transaction_id' => $p['transaction_id']],
                [
                    'user_id'      => $user->id,
                    'app_user_id'  => RevenueCatClient::appUserId($user),
                    'product_id'   => $p['product_id'],
                    'store'        => $p['store'],
                    'environment'  => $p['environment'],
                    'price_usd'    => PriceTiers::amountFromProduct($p['product_id']),
                    'currency'     => 'USD',
                    'purchased_at' => $p['purchased_at'],
                    'status'       => StorePurchase::STATUS_UNCLAIMED,
                    'source'       => 'api',
                    'raw'          => $p['raw'],
                ]
            );
        }
    }

    /** Webhook purchase: ledger mein daalo aur foran kisi order par lagao. */
    public function recordFromWebhook(array $event, ?User $user): ?StorePurchase
    {
        $transactionId = (string) ($event['transaction_id'] ?? '');
        if ($transactionId === '' || empty($event['product_id'])) {
            return null;
        }

        if (($event['environment'] ?? 'PRODUCTION') === 'SANDBOX' && !config('services.revenuecat.allow_sandbox')) {
            return null;
        }

        $purchase = StorePurchase::firstOrNew(['transaction_id' => $transactionId]);
        $purchase->fill([
            'user_id'      => $purchase->user_id ?? $user?->id,
            'app_user_id'  => $event['app_user_id'] ?? null,
            'product_id'   => $event['product_id'],
            'store'        => $event['store'] ?? null,
            'environment'  => $event['environment'] ?? null,
            'price_usd'    => isset($event['price']) ? round((float) $event['price'], 2) : $purchase->price_usd,
            'price_local'  => isset($event['price_in_purchased_currency']) ? round((float) $event['price_in_purchased_currency'], 2) : $purchase->price_local,
            'currency'     => $event['currency'] ?? $purchase->currency,
            'purchased_at' => isset($event['purchased_at_ms']) ? \Illuminate\Support\Carbon::createFromTimestampMs($event['purchased_at_ms']) : $purchase->purchased_at,
            'raw'          => $event,
        ]);
        if (!$purchase->exists) {
            $purchase->status = StorePurchase::STATUS_UNCLAIMED;
            $purchase->source = 'webhook';
        }
        $purchase->save();

        if ($purchase->status === StorePurchase::STATUS_UNCLAIMED && $purchase->user_id) {
            $this->autoClaim($purchase);
        }

        return $purchase;
    }

    /** Restore: RevenueCat sync + jo purchases kisi order par nahi lagi unhein lagao / wallet mein. */
    public function restore(User $user): void
    {
        $this->sync($user);
        $this->settleOrphans($user);
    }

    /** Unclaimed purchase: matching pending order par lagao, warna uski qeemat wallet mein. */
    public function autoClaim(StorePurchase $purchase): void
    {
        $purchase->refresh();
        if ($purchase->status !== StorePurchase::STATUS_UNCLAIMED || !$purchase->user) {
            return;
        }

        $order = CheckoutOrder::where('user_id', $purchase->user_id)->where('product_id', $purchase->product_id)
            ->where('status', CheckoutOrder::STATUS_PENDING)->latest('id')->first();

        if ($order && $this->claimOrder($order)) {
            return;
        }

        // Koi order nahi (cancel / expire ho chuka) → paisa zaya na ho, wallet credit
        DB::transaction(function () use ($purchase) {
            $locked = StorePurchase::whereKey($purchase->id)->lockForUpdate()->first();
            if ($locked->status !== StorePurchase::STATUS_UNCLAIMED) {
                return;
            }

            $amount = (float) (PriceTiers::amountFromProduct($locked->product_id) ?? $locked->price_usd ?? 0);
            if ($amount <= 0) {
                return;
            }

            $locked->update(['status' => StorePurchase::STATUS_CLAIMED, 'purchasable_type' => 'wallet', 'claimed_at' => now()]);
            $this->wallet->post($locked->user, $amount, WalletTransaction::TYPE_PURCHASE_CREDIT, 'Payment received without an active checkout: added to wallet');
        });
    }

    /** Apple / Google ne refund kiya → access wapas lo. */
    public function refund(string $transactionId): void
    {
        $purchase = StorePurchase::where('transaction_id', $transactionId)->first();
        if (!$purchase || $purchase->status === StorePurchase::STATUS_REFUNDED) {
            return;
        }

        DB::transaction(function () use ($purchase) {
            $type = $purchase->purchasable_type;
            $purchase->update(['status' => StorePurchase::STATUS_REFUNDED, 'refunded_at' => now()]);

            if ($type === 'wallet' && $purchase->user) {
                // Wallet credit bana tha: jitna bacha hai utna wapas
                $amount = min($this->wallet->balance($purchase->user), (float) (PriceTiers::amountFromProduct($purchase->product_id) ?? 0));
                if ($amount > 0) {
                    $this->wallet->post($purchase->user, -$amount, WalletTransaction::TYPE_ADJUSTMENT, 'Store refund: wallet credit removed');
                }
            }

            $order = $type === 'checkout_order' ? CheckoutOrder::find($purchase->purchasable_id) : null;

            if ($order?->item_type === CheckoutOrder::ITEM_COURSE) {
                $booking = CourseBooking::where('user_id', $order->user_id)->where('course_id', $order->item_id)
                    ->where('payment_status', 'paid')->latest('id')->first();
                $booking?->update(['payment_status' => 'cancelled']);
                if ($booking) {
                    Payments::where('course_booking_id', $booking->id)->update(['status' => 'refunded']);
                }
            }

            if ($order?->item_type === CheckoutOrder::ITEM_CONSULTATION && $booking = ConsultationBooking::find($order->item_id)) {
                $upcoming = $booking->status === ConsultationBooking::STATUS_CONFIRMED;
                $booking->update(array_filter([
                    'payment_status' => 'refunded',
                    'status'         => $upcoming ? ConsultationBooking::STATUS_CANCELLED : null,
                    'cancelled_at'   => $upcoming ? now() : null,
                    'cancelled_by'   => $upcoming ? 'store' : null,
                    'cancel_reason'  => $upcoming ? 'Payment refunded by store' : null,
                ]));
            }
        });

        $purchase->user?->notify(new AppNotification('general', 'refund', 'Purchase refunded',
            'A purchase on your account was refunded and its access has been removed.', ['transaction_id' => $purchase->transaction_id]));
    }

    public function paidCourseBooking(User $user, Course $course): ?CourseBooking
    {
        return CourseBooking::where('user_id', $user->id)->where('course_id', $course->id)
            ->where('payment_status', 'paid')->latest('id')->first();
    }

    // ------------------------------------------------------------------ internals

    private function createOrder(User $user, string $type, int $itemId, float $price, bool $useWallet, string $walletNote): CheckoutOrder
    {
        return DB::transaction(function () use ($user, $type, $itemId, $price, $useWallet, $walletNote) {
            $walletUse = $useWallet ? PriceTiers::walletUsable($price, $this->wallet->balance($user)) : 0;
            $payable = $price - $walletUse;

            $order = CheckoutOrder::create([
                'user_id'        => $user->id,
                'item_type'      => $type,
                'item_id'        => $itemId,
                'list_price'     => $price,
                'wallet_amount'  => $walletUse,
                'payable_amount' => $payable,
                'product_id'     => PriceTiers::productId($payable),
                'status'         => CheckoutOrder::STATUS_PENDING,
                'expires_at'     => now()->addMinutes(CheckoutOrder::EXPIRES_MINUTES),
            ]);

            if ($walletUse > 0) {
                $this->wallet->post($user, -$walletUse, WalletTransaction::TYPE_CHECKOUT_DISCOUNT, "{$walletNote} ({$order->reference})");
            }

            return $order;
        });
    }

    /** Pending order + user ki matching unclaimed purchase → fulfil. */
    private function claimOrder(CheckoutOrder $order): bool
    {
        $notify = null;

        $paid = DB::transaction(function () use ($order, &$notify) {
            $order = CheckoutOrder::whereKey($order->id)->lockForUpdate()->first();
            if (!$order->isPending()) {
                return $order->status === CheckoutOrder::STATUS_PAID;
            }

            $purchase = StorePurchase::unclaimed()
                ->where('user_id', $order->user_id)
                ->where('product_id', $order->product_id)
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if (!$purchase) {
                return false;
            }

            $purchase->update([
                'status'           => StorePurchase::STATUS_CLAIMED,
                'purchasable_type' => 'checkout_order',
                'purchasable_id'   => $order->id,
                'claimed_at'       => now(),
            ]);
            $order->update(['status' => CheckoutOrder::STATUS_PAID, 'paid_at' => now(), 'store_purchase_id' => $purchase->id]);

            $notify = $this->fulfil($order, $purchase);

            return true;
        });

        if ($notify) {
            $this->notifyBooked($notify);
        }

        return $paid;
    }

    /** Order paid → course enrol / session confirm. Consultation confirm hui to booking return (notification ke liye). */
    private function fulfil(CheckoutOrder $order, StorePurchase $purchase): ?ConsultationBooking
    {
        $user = $order->user;

        if ($order->item_type === CheckoutOrder::ITEM_COURSE) {
            $course = Course::find($order->item_id);
            if ($course && !$this->paidCourseBooking($user, $course)) {
                $this->createCourseBooking($user, $course, $order, $purchase);
            } else {
                // Pehle se enrolled / course delete: paisa wallet mein
                $this->wallet->post($user, (float) $order->list_price, WalletTransaction::TYPE_BOOKING_REFUND, "Order {$order->reference}: already enrolled, amount added to wallet");
            }

            return null;
        }

        $booking = ConsultationBooking::whereKey($order->item_id)->lockForUpdate()->first();

        $slotTaken = $booking && ConsultationBooking::where('consultant_id', $booking->consultant_id)
            ->whereKeyNot($booking->id)->blocking()
            ->where('starts_at', '<', $booking->ends_at)->where('ends_at', '>', $booking->starts_at)
            ->exists();

        if (!$booking || $booking->status !== ConsultationBooking::STATUS_PENDING || $slotTaken) {
            // Hold khatam / slot kisi aur ka: poora paisa wallet mein, dobara book kar le
            $booking?->update(['status' => ConsultationBooking::STATUS_CANCELLED, 'payment_status' => 'credited',
                'cancelled_at' => now(), 'cancel_reason' => 'Slot no longer available']);
            $this->wallet->post($user, (float) $order->list_price, WalletTransaction::TYPE_BOOKING_REFUND, "Order {$order->reference}: slot no longer available, amount added to wallet");

            return null;
        }

        $booking->update([
            'status'         => ConsultationBooking::STATUS_CONFIRMED,
            'payment_status' => 'paid',
            'charge_id'      => $purchase->transaction_id,
            'currency'       => 'usd',
        ]);

        return $booking;
    }

    private function createCourseBooking(User $user, Course $course, ?CheckoutOrder $order, ?StorePurchase $purchase): CourseBooking
    {
        $booking = CourseBooking::create([
            'course_id'      => $course->id,
            'user_id'        => $user->id,
            'payment_status' => 'paid',
            'booking_date'   => now(),
            'course_status'  => 'not_started',
            'progress'       => 0,
            'meta'           => $order ? [
                'provider'       => 'revenuecat',
                'order'          => $order->reference,
                'transaction_id' => $purchase?->transaction_id,
                'list_price'     => (float) $order->list_price,
                'wallet_used'    => (float) $order->wallet_amount,
                'paid'           => (float) $order->payable_amount,
            ] : ['provider' => 'free'],
        ]);

        if ($order) {
            Payments::create([
                'user_id'           => $user->id,
                'course_booking_id' => $booking->id,
                'amount'            => (float) $order->payable_amount,
                'currency'          => 'usd',
                'charge_id'         => $purchase?->transaction_id ?? $order->reference,
                'status'            => 'succeeded',
            ]);
        }

        return $booking;
    }

    /** User ki jo purchases kisi order par nahi lagi. */
    private function settleOrphans(User $user): void
    {
        StorePurchase::unclaimed()->where('user_id', $user->id)->get()->each(fn ($p) => $this->autoClaim($p));
    }

    private function notifyBooked(ConsultationBooking $booking): void
    {
        $booking->loadMissing('consultant', 'user');
        $consultant = $booking->consultant;

        $booking->user?->notify(new AppNotification(
            'consults',
            'booked',
            'Consultation booked',
            "Your session with {$consultant?->name} is confirmed.",
            ['booking_id' => $booking->id, 'consultant_id' => $booking->consultant_id, 'starts_at' => $booking->starts_at->toIso8601ZuluString()],
            $consultant?->photo
        ));
    }
}
