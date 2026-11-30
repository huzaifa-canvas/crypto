<?php

namespace Tests\Feature;

use App\Models\CheckoutOrder;
use App\Models\Consultant;
use App\Models\ConsultationBooking;
use App\Models\Course;
use App\Models\CourseBooking;
use App\Models\Payments;
use App\Models\StorePurchase;
use App\Models\User;
use App\Services\Payments\PriceTiers;
use App\Services\Payments\RevenueCatClient;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * RevenueCat checkout: $5 price tiers + wallet discount, confirm, webhook (auth / idempotency / auto-claim / refund), expiry.
 * DB_CONNECTION=sqlite DB_DATABASE=:memory: php -d extension=pdo_sqlite vendor/bin/phpunit --filter=RevenueCatPaymentTest
 */
class RevenueCatPaymentTest extends TestCase
{
    use RefreshDatabase {
        refreshDatabase as baseRefreshDatabase;
    }

    private array $rc = [];

    public function refreshDatabase()
    {
        if (config('database.default') !== 'sqlite') {
            $this->markTestSkipped('Sirf SQLite (in-memory) par chalta hai.');
        }

        $this->baseRefreshDatabase();
    }

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2027-01-04 08:00:00', 'UTC'));

        config(['services.revenuecat.secret_key' => 'sk_test', 'services.revenuecat.webhook_auth' => 'whsec_test', 'services.revenuecat.allow_sandbox' => false]);
        Http::fake(function ($request) {
            $appUserId = urldecode(basename(parse_url($request->url(), PHP_URL_PATH)));
            $non = [];
            foreach ($this->rc[$appUserId] ?? [] as [$tx, $product, $sandbox]) {
                $non[$product][] = ['id' => 'rc_' . $tx, 'store_transaction_id' => $tx, 'store' => 'play_store', 'is_sandbox' => $sandbox, 'purchase_date' => now()->toIso8601String()];
            }

            return Http::response(['subscriber' => ['non_subscriptions' => (object) $non]]);
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function buy(User $user, string $tx, string $product, bool $sandbox = false): void
    {
        $this->rc[RevenueCatClient::appUserId($user)][] = [$tx, $product, $sandbox];
    }

    private function giveWallet(User $user, float $amount): void
    {
        app(WalletService::class)->post($user, $amount, 'adjustment', 'test');
    }

    private function webhook(array $event, string $auth = 'whsec_test')
    {
        return $this->postJson('/api/webhooks/revenuecat', ['api_version' => '1.0', 'event' => $event + [
            'id'                          => 'evt_' . uniqid(),
            'environment'                 => 'PRODUCTION',
            'store'                       => 'APP_STORE',
            'purchased_at_ms'             => now()->getTimestampMs(),
            'currency'                    => 'PKR',
            'price'                       => 130.0,
            'price_in_purchased_currency' => 36200.0,
        ]], ['Authorization' => $auth]);
    }

    public function test_price_tiers(): void
    {
        $this->assertTrue(PriceTiers::isTier(130));
        $this->assertFalse(PriceTiers::isTier(149));
        $this->assertFalse(PriceTiers::isTier(1005));
        $this->assertTrue(PriceTiers::isValidPrice(0));
        $this->assertSame('bca_130', PriceTiers::productId(130));
        $this->assertSame(130, PriceTiers::amountFromProduct('bca_130'));
        $this->assertNull(PriceTiers::amountFromProduct('other_130'));

        // Example: $150 session, wallet $20 → $20 discount; wallet $23 → $20; wallet $500 → $145 (kam az kam $5 IAP)
        $this->assertSame(20, PriceTiers::walletUsable(150, 20));
        $this->assertSame(20, PriceTiers::walletUsable(150, 23));
        $this->assertSame(145, PriceTiers::walletUsable(150, 500));
        $this->assertSame(0, PriceTiers::walletUsable(5, 100));
        $this->assertCount(200, PriceTiers::allProductIds());
    }

    public function test_course_checkout_with_wallet_discount(): void
    {
        $user = User::factory()->create();
        $this->giveWallet($user, 23);
        $course = Course::create(['name' => 'Trading Strategies', 'slug' => 'ts', 'price' => 150, 'status' => true]);
        $free = Course::create(['name' => 'Free intro', 'slug' => 'free', 'price' => 0, 'status' => true]);
        $odd = Course::create(['name' => 'Legacy price', 'slug' => 'odd', 'price' => 149, 'status' => true]);
        Sanctum::actingAs($user);

        $config = $this->getJson('/api/config/payments')->assertOk()->json();
        $this->assertSame(RevenueCatClient::appUserId($user), $config['app_user_id']);
        $this->assertSame(['prefix' => 'bca_', 'step' => 5, 'max' => 1000], $config['price_tiers']);

        $this->getJson("/api/course/{$course->id}")->assertOk()
            ->assertJsonPath('course.checkout_preview.wallet_used', 20)
            ->assertJsonPath('course.checkout_preview.payable_amount', 130);

        $this->postJson("/api/course/{$odd->id}/checkout")->assertStatus(503);
        $this->postJson("/api/course/{$free->id}/checkout")->assertOk()->assertJson(['enrolled' => true]);

        // $150 − $20 wallet = $130 → bca_130
        $payment = $this->postJson("/api/course/{$course->id}/checkout")->assertCreated()->json('payment');
        $this->assertSame('bca_130', $payment['product_id']);
        $this->assertEquals(20, $payment['wallet_used']);
        $this->assertEquals(3.0, (float) $user->fresh()->wallet_balance); // $3 bacha

        // Abhi purchase nahi
        $this->postJson("/api/checkout/{$payment['order_id']}/confirm")->assertStatus(402);

        // Sandbox purchase production mein nahi chalti; asli purchase → paid
        $this->buy($user, 'tx_sandbox', 'bca_130', true);
        $this->postJson("/api/checkout/{$payment['order_id']}/confirm")->assertStatus(402);
        $this->buy($user, 'tx_real', 'bca_130');
        $this->postJson("/api/checkout/{$payment['order_id']}/confirm")->assertOk()
            ->assertJsonPath('data.status', 'paid')
            ->assertJsonPath('data.course_booking_id', CourseBooking::where('course_id', $course->id)->value('id'));
        $this->postJson("/api/checkout/{$payment['order_id']}/confirm")->assertOk(); // idempotent

        $booking = CourseBooking::where('course_id', $course->id)->first();
        $this->assertSame('paid', $booking->payment_status);
        $this->assertEquals(20, $booking->meta['wallet_used']);
        $this->assertEquals(130.0, (float) Payments::first()->amount);
        $this->assertTrue($this->getJson("/api/course/{$course->id}")->json('course.is_enrolled'));
        $this->postJson("/api/course/{$course->id}/checkout")->assertStatus(409); // already enrolled

        // Doosra user wahi transaction use nahi kar sakta
        $thief = User::factory()->create();
        $this->buy($thief, 'tx_real', 'bca_130');
        Sanctum::actingAs($thief);
        $order = $this->postJson("/api/course/{$course->id}/checkout")->json('payment.order_id');
        $this->postJson("/api/checkout/{$order}/confirm")->assertStatus(402);
        $this->getJson("/api/checkout/{$payment['order_id']}")->assertNotFound(); // kisi aur ka order
    }

    public function test_webhook_auth_idempotency_autoclaim_and_refund(): void
    {
        $user = User::factory()->create();
        $this->giveWallet($user, 20);
        $course = Course::create(['name' => 'Trading Strategies', 'slug' => 'ts', 'price' => 150, 'status' => true]);
        Sanctum::actingAs($user);
        $order = $this->postJson("/api/course/{$course->id}/checkout")->json('payment');
        $this->assertSame('bca_130', $order['product_id']);

        $event = ['id' => 'evt_1', 'type' => 'NON_RENEWING_PURCHASE', 'app_user_id' => RevenueCatClient::appUserId($user), 'product_id' => 'bca_130', 'transaction_id' => 'tx_w1'];

        $this->webhook($event, 'wrong')->assertStatus(401);
        $this->webhook($event)->assertOk();
        $this->webhook($event)->assertOk()->assertJson(['duplicate' => true]);

        // App band thi, webhook ne hi enrol kar diya
        $this->assertSame('paid', CheckoutOrder::find($order['order_id'])->status);
        $booking = CourseBooking::where('user_id', $user->id)->where('course_id', $course->id)->first();
        $this->assertSame('paid', $booking->payment_status);
        $purchase = StorePurchase::where('transaction_id', 'tx_w1')->first();
        $this->assertSame('PKR', $purchase->currency);

        // Jaali app_user_id → kisi user par nahi lagti
        $this->webhook(['type' => 'NON_RENEWING_PURCHASE', 'app_user_id' => 'u' . $user->id . '_0000000000000000', 'product_id' => 'bca_130', 'transaction_id' => 'tx_forged'])->assertOk();
        $this->assertNull(StorePurchase::where('transaction_id', 'tx_forged')->value('user_id'));

        // Apple refund → access wapas
        $this->webhook(['type' => 'CANCELLATION', 'cancel_reason' => 'CUSTOMER_SUPPORT', 'app_user_id' => RevenueCatClient::appUserId($user), 'product_id' => 'bca_130', 'transaction_id' => 'tx_w1'])->assertOk();
        $this->assertSame('cancelled', $booking->fresh()->payment_status);
        $this->assertSame('refunded', $purchase->fresh()->status);
        $this->assertFalse($this->getJson("/api/course/{$course->id}")->json('course.is_enrolled'));
        $this->getJson('/api/notifications?category=general')->assertJsonPath('data.0.type', 'refund');
        $this->assertDatabaseCount('revenuecat_events', 3);
    }

    public function test_consultation_webhook_expiry_and_orphan_purchase_goes_to_wallet(): void
    {
        $user = User::factory()->create();
        $c = Consultant::create(['name' => 'Maria', 'hourly_rate' => 150, 'session_duration' => 60, 'timezone' => 'UTC']);
        $c->availabilities()->create(['day_of_week' => 1, 'start_time' => '14:00', 'end_time' => '17:00']);
        Sanctum::actingAs($user);

        $booking = $this->postJson("/api/consultants/{$c->id}/book", ['starts_at' => '2027-01-04T15:00:00Z'])->assertCreated()->json('data');
        $this->assertSame('bca_150', $booking['payment']['product_id']);

        // App band, sirf webhook aaya → confirmed
        $this->webhook(['type' => 'NON_RENEWING_PURCHASE', 'app_user_id' => RevenueCatClient::appUserId($user), 'product_id' => 'bca_150', 'transaction_id' => 'tx_c1', 'price' => 150.0])->assertOk();
        $this->assertSame('confirmed', ConsultationBooking::find($booking['id'])->status);
        $this->assertSame('tx_c1', ConsultationBooking::find($booking['id'])->charge_id);
        $this->getJson('/api/notifications?category=consults')->assertJsonPath('data.0.type', 'booked');

        // Doosra checkout, user ne pay nahi kiya → 1 ghante baad expire (scheduler)
        $this->giveWallet($user, 10);
        $hold = $this->postJson("/api/consultants/{$c->id}/book", ['starts_at' => '2027-01-04T16:00:00Z'])->json('data');
        $this->assertEquals(10, $hold['payment']['wallet_used']);
        $this->assertSame('bca_140', $hold['payment']['product_id']);
        $this->assertEquals(0.0, (float) $user->fresh()->wallet_balance);

        Carbon::setTestNow(now()->addMinutes(61));
        Artisan::call('consultations:process');
        $this->assertSame('expired', CheckoutOrder::find($hold['payment']['order_id'])->status);
        $this->assertSame('cancelled', ConsultationBooking::find($hold['id'])->status);
        $this->assertEquals(10.0, (float) $user->fresh()->wallet_balance); // discount wapas

        // Expire ke baad purchase aayi → paisa zaya nahi, wallet mein
        $this->webhook(['type' => 'NON_RENEWING_PURCHASE', 'app_user_id' => RevenueCatClient::appUserId($user), 'product_id' => 'bca_140', 'transaction_id' => 'tx_late', 'price' => 140.0])->assertOk();
        $this->assertEquals(150.0, (float) $user->fresh()->wallet_balance);
        $this->assertSame('wallet', StorePurchase::where('transaction_id', 'tx_late')->value('purchasable_type'));
        $this->postJson("/api/checkout/{$hold['payment']['order_id']}/confirm")->assertStatus(409);
    }

    public function test_consultant_with_invalid_price_cannot_be_booked(): void
    {
        $user = User::factory()->create();
        $c = Consultant::create(['name' => 'Odd', 'hourly_rate' => 123, 'session_duration' => 60, 'timezone' => 'UTC']);
        $c->availabilities()->create(['day_of_week' => 1, 'start_time' => '14:00', 'end_time' => '17:00']);
        Sanctum::actingAs($user);

        $this->postJson("/api/consultants/{$c->id}/book", ['starts_at' => '2027-01-04T15:00:00Z'])->assertStatus(503);
        $this->assertSame(0, ConsultationBooking::count());
    }
}
