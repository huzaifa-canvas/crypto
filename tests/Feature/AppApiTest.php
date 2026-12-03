<?php

namespace Tests\Feature;

use App\Models\Consultant;
use App\Models\ConsultationBooking;
use App\Models\ConsultationSpecialization;
use App\Models\Course;
use App\Models\CourseBooking;
use App\Models\CourseModule;
use App\Models\CourseSession;
use App\Models\WalletTransaction;
use App\Models\User;
use App\Models\StorePurchase;
use App\Services\Payments\RevenueCatClient;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * DB_CONNECTION=sqlite DB_DATABASE=:memory: php -d extension=pdo_sqlite vendor/bin/phpunit --filter=AppApiTest
 */
class AppApiTest extends TestCase
{
    use RefreshDatabase {
        refreshDatabase as baseRefreshDatabase;
    }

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
        Storage::fake('public'); // course complete → certificate PDF asli disk par na likhe

        // Monday 2027-01-04 08:00 UTC
        Carbon::setTestNow(Carbon::parse('2027-01-04 08:00:00', 'UTC'));

        // RevenueCat REST API fake: $this->rc[app_user_id] = [[transaction_id, product_id], ...]
        config(['services.revenuecat.secret_key' => 'sk_test', 'services.revenuecat.webhook_auth' => 'whsec_test']);
        Http::fake(function ($request) {
            $appUserId = urldecode(basename(parse_url($request->url(), PHP_URL_PATH)));
            $non = [];
            foreach ($this->rc[$appUserId] ?? [] as [$tx, $product]) {
                $non[$product][] = ['id' => 'rc_' . $tx, 'store_transaction_id' => $tx, 'store' => 'app_store', 'is_sandbox' => false, 'purchase_date' => now()->toIso8601String()];
            }

            return Http::response(['subscriber' => ['non_subscriptions' => (object) $non]]);
        });
    }

    /** RevenueCat mein user ki purchases (fake) */
    private array $rc = [];

    private function rcBuy(User $user, string $tx, string $product): void
    {
        $this->rc[RevenueCatClient::appUserId($user)][] = [$tx, $product];
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function consultant(array $attrs = []): Consultant
    {
        $spec = ConsultationSpecialization::firstOrCreate(['slug' => 'trading'], ['name' => 'Trading']);

        $c = Consultant::create(array_merge([
            'name' => 'Alex Johnson', 'title' => 'Professional Crypto Trader', 'about' => '8+ years',
            'expertise' => ['Trading', 'Technical Analysis'], 'hourly_rate' => 120, 'session_duration' => 60,
            'timezone' => 'UTC', 'is_featured' => true,
        ], $attrs));
        $c->specializations()->attach($spec->id);
        // Monday 14:00-17:00 → 14, 15, 16 baje ke slots
        $c->availabilities()->create(['day_of_week' => 1, 'start_time' => '14:00', 'end_time' => '17:00']);

        return $c;
    }

    public function test_register_with_referral_and_without_name(): void
    {
        $referrer = User::factory()->create();
        $this->assertNotEmpty($referrer->referral_code);

        $this->postJson('/api/referral/validate', ['code' => strtolower($referrer->referral_code)])->assertOk()->assertJson(['valid' => true]);
        $this->postJson('/api/referral/validate', ['code' => 'NOPE1234'])->assertStatus(422);

        $this->postJson('/api/register', [
            'email' => 'john.doe@example.com', 'password' => 'secret123', 'password_confirmation' => 'secret123',
            'referral_code' => 'WRONG',
        ])->assertStatus(422)->assertJsonValidationErrors('referral_code');

        $res = $this->postJson('/api/register', [
            'email' => 'john.doe@example.com', 'phone' => '123', 'password' => 'secret123', 'password_confirmation' => 'secret123',
            'referral_code' => $referrer->referral_code, 'accept_terms' => true,
        ])->assertOk()->json();

        $this->assertSame('John Doe', $res['user']['first_name']);
        $this->assertArrayNotHasKey('otp', $res['user']);
        $this->assertSame($referrer->id, User::where('email', 'john.doe@example.com')->value('referred_by'));

        // Signup hote hi referrer ke wallet mein $5 (default) + notification
        $this->assertEquals(5.0, (float) $referrer->fresh()->wallet_balance);
        $this->assertSame(1, $referrer->notifications()->where('type', 'referral.signup_bonus')->count());

        // Doosra friend → $10 total; ghalat/khali code wale signup se kuch nahi
        $this->postJson('/api/register', [
            'email' => 'sara@example.com', 'password' => 'secret123', 'password_confirmation' => 'secret123',
            'referral_code' => $referrer->referral_code,
        ])->assertOk();
        $this->assertEquals(10.0, (float) $referrer->fresh()->wallet_balance);

        Sanctum::actingAs($referrer);
        $this->getJson('/api/referral')->assertOk()
            ->assertJsonPath('data.referral_code', $referrer->referral_code)
            ->assertJsonPath('data.reward_per_referral', 5)
            ->assertJsonPath('data.wallet_balance', 10)
            ->assertJsonPath('data.total_earnings', 10)
            ->assertJsonPath('data.total_referrals', 2)
            ->assertJsonPath('data.referrals_this_month', 2);

        $history = $this->getJson('/api/referral/history')->assertOk()->json('data');
        $this->assertCount(2, $history);
        $this->assertSame('Sara', $history[0]['name']);
        $this->assertEquals(5.0, $history[0]['amount']);

        $wallet = $this->getJson('/api/wallet')->assertOk()->json();
        $this->assertEquals(10.0, $wallet['balance']);
        $this->assertSame('referral_bonus', $wallet['transactions'][0]['type']);
        $this->assertSame('Sara', $wallet['transactions'][0]['friend']['name']);
        $this->assertEquals(10.0, $wallet['transactions'][0]['balance_after']);

        // Role API se set nahi ho sakta
        $this->postJson('/api/register', [
            'email' => 'hacker@example.com', 'password' => 'secret123', 'password_confirmation' => 'secret123', 'role' => 'admin',
        ])->assertOk();
        $this->assertSame('user', User::where('email', 'hacker@example.com')->first()->role);
    }

    public function test_consultation_booking_flow(): void
    {
        $referrer = User::factory()->create();
        $user = User::factory()->create(['referred_by' => $referrer->id]);
        $other = User::factory()->create();
        $c = $this->consultant();
        Sanctum::actingAs($user);

        $this->getJson('/api/consultation/specializations')->assertOk()->assertJsonPath('data.0.slug', 'trading');
        $this->getJson('/api/consultants?specialization=trading')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/consultants?specialization=defi')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/consultants/{$c->id}")->assertOk()
            ->assertJsonPath('data.session_option.price', 120)
            ->assertJsonPath('data.expertise.1', 'Technical Analysis');

        $this->getJson("/api/consultants/{$c->id}/available-dates?month=2027-01")->assertOk()
            ->assertJsonPath('data.0', '2027-01-04')->assertJsonCount(4, 'data'); // 4 Mondays

        // Karachi (UTC+5) mein dekho: 14:00 UTC = 7:00 PM
        $slots = $this->getJson("/api/consultants/{$c->id}/slots?date=2027-01-04&tz=Asia/Karachi")->assertOk()->json('data');
        $this->assertCount(3, $slots);
        $this->assertSame('7:00 PM', $slots[0]['time_label']);
        $this->assertSame('2027-01-04T14:00:00Z', $slots[0]['starts_at']);

        // Ghalat waqt (schedule se bahar)
        $this->postJson("/api/consultants/{$c->id}/book", ['starts_at' => '2027-01-04T14:30:00Z'])
            ->assertStatus(409);

        // Step 1: slot hold (pending) + RevenueCat product
        $booking = $this->postJson("/api/consultants/{$c->id}/book", [
            'starts_at' => '2027-01-04T19:00:00+05:00', 'topic' => 'Risk management',
        ])->assertCreated()->json('data');

        $this->assertSame('pending', $booking['status']);
        $this->assertSame('bca_120', $booking['payment']['product_id']);
        $this->assertEquals(120, $booking['payment']['payable_amount']);
        $this->assertEquals(0, $booking['payment']['wallet_used']);
        $this->assertTrue($booking['can_cancel']);

        // Purchase abhi nahi hui → 402
        $this->postJson("/api/my-consultations/{$booking['id']}/confirm-payment")->assertStatus(402);

        // Step 2: app ne RevenueCat se khareeda → Step 3: confirm
        $this->rcBuy($user, 'tx_consult_1', 'bca_120');
        $booking = $this->postJson("/api/my-consultations/{$booking['id']}/confirm-payment")->assertOk()->json('data');
        $this->postJson("/api/my-consultations/{$booking['id']}/confirm-payment")->assertOk(); // idempotent

        $this->assertSame('confirmed', $booking['status']);
        $this->assertSame('paid', $booking['payment_status']);
        $this->assertSame(120.0, (float) $booking['amount']);
        $this->assertSame('paid', $booking['payment']['status']);
        $this->assertFalse($booking['join']['available']);
        $this->assertSame('claimed', StorePurchase::where('transaction_id', 'tx_consult_1')->value('status'));
        $this->assertSame(1, StorePurchase::count());

        // Purchase par referral commission NAHI milta (sirf signup bonus)
        $this->assertSame(0, WalletTransaction::count());
        $this->assertEquals(0.0, (float) $referrer->fresh()->wallet_balance);

        // Same slot doosra user nahi le sakta
        Sanctum::actingAs($other);
        $this->postJson("/api/consultants/{$c->id}/book", ['starts_at' => '2027-01-04T14:00:00Z'])
            ->assertStatus(409);
        $this->assertFalse(collect($this->getJson("/api/consultants/{$c->id}/slots?date=2027-01-04")->json('data'))->firstWhere('starts_at', '2027-01-04T14:00:00Z')['available']);
        $this->getJson("/api/my-consultations/{$booking['id']}")->assertNotFound();

        Sanctum::actingAs($user);
        $this->getJson('/api/my-consultations?status=upcoming')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/home')->assertOk()->assertJsonPath('data.next_session.id', $booking['id'])
            ->assertJsonPath('data.next_session.is_today', true);
        $this->getJson('/api/notifications?category=consults')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.category', 'consults')->assertJsonPath('data.0.type', 'booked');
        $this->getJson('/api/notifications?category=courses')->assertOk()->assertJsonCount(0, 'data');

        // 6 ghante se kam baqi → cancel nahi (24h policy)
        $this->postJson("/api/my-consultations/{$booking['id']}/cancel")->assertStatus(422);

        // Reminder (1 ghanta pehle) aur complete
        Carbon::setTestNow(Carbon::parse('2027-01-04 13:10:00', 'UTC'));
        Artisan::call('consultations:process');
        Artisan::call('consultations:process'); // dobara reminder nahi
        $this->assertSame(1, $user->notifications()->where('type', 'consults.reminder')->count());

        $this->postJson("/api/my-consultations/{$booking['id']}/review", ['rating' => 5])->assertStatus(422);

        Carbon::setTestNow(Carbon::parse('2027-01-04 15:45:00', 'UTC'));
        Artisan::call('consultations:process');
        $this->assertSame('completed', ConsultationBooking::find($booking['id'])->status);

        $this->postJson("/api/my-consultations/{$booking['id']}/review", ['rating' => 4, 'review' => 'Great'])->assertOk()
            ->assertJsonPath('data.my_review.rating', 4)->assertJsonPath('data.can_review', false);
        $this->assertSame(4.0, $c->fresh()->rating);
        $this->getJson("/api/consultants/{$c->id}")->assertJsonPath('data.sessions_completed', 1)
            ->assertJsonPath('data.recent_reviews.0.review', 'Great');

        $this->getJson('/api/profile/overview')->assertOk()->assertJsonPath('data.stats.consultation_sessions', 1);
    }

    public function test_cancel_puts_money_in_wallet_and_next_booking_uses_it(): void
    {
        $user = User::factory()->create();
        $c = $this->consultant(['hourly_rate' => 150]);
        Sanctum::actingAs($user);

        // Agle hafte ka Monday (24h se zyada door), $150
        $booking = $this->postJson("/api/consultants/{$c->id}/book", ['starts_at' => '2027-01-11T15:00:00Z'])->assertCreated()->json('data');
        $this->assertSame('bca_150', $booking['payment']['product_id']);
        $this->rcBuy($user, 'tx_1', 'bca_150');
        $this->postJson("/api/checkout/{$booking['payment']['order_id']}/confirm")->assertOk();

        $this->postJson("/api/my-consultations/{$booking['id']}/cancel", ['reason' => 'Busy'])->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.payment_status', 'credited')
            ->assertJsonPath('wallet_credited', 150)
            ->assertJsonPath('wallet_balance', 150);

        // Slot phir se khali
        $this->assertTrue(collect($this->getJson("/api/consultants/{$c->id}/slots?date=2027-01-11")->json('data'))
            ->firstWhere('starts_at', '2027-01-11T15:00:00Z')['available']);

        // Naya $150 session: wallet $150 hai lekin kam az kam $5 in-app purchase → $145 wallet, bca_5
        $new = $this->postJson("/api/consultants/{$c->id}/book", ['starts_at' => '2027-01-11T16:00:00Z'])->assertCreated()->json('data');
        $this->assertSame('pending', $new['status']);
        $this->assertEquals(145, $new['payment']['wallet_used']);
        $this->assertSame('bca_5', $new['payment']['product_id']);
        $this->assertEquals(5.0, (float) $user->fresh()->wallet_balance);

        // Payment screen band → checkout cancel, wallet wapas
        $this->postJson("/api/checkout/{$new['payment']['order_id']}/cancel")->assertOk()->assertJsonPath('wallet_balance', 150);
        $this->assertSame('cancelled', ConsultationBooking::find($new['id'])->status);

        // use_wallet = false → poora $150
        $plain = $this->postJson("/api/consultants/{$c->id}/book", ['starts_at' => '2027-01-11T16:00:00Z', 'use_wallet' => false])->json('data');
        $this->assertSame('bca_150', $plain['payment']['product_id']);

        // Pending hold cancel → wallet same
        $this->postJson("/api/my-consultations/{$plain['id']}/cancel")->assertOk()->assertJsonPath('data.payment_status', 'pending');
        $this->assertEquals(150.0, (float) $user->fresh()->wallet_balance);

        $wallet = $this->getJson('/api/wallet')->assertOk()->json('transactions');
        $this->assertSame(['checkout_return', 'checkout_discount', 'booking_refund'], array_column($wallet, 'type'));
    }

    public function test_courses_home_profile_and_security_fixes(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $course = Course::create(['name' => 'Crypto Trading Basics', 'slug' => 'ctb', 'author' => 'John Doe', 'price' => 149, 'status' => true, 'what_you_learn' => 'Charts']);
        $module = CourseModule::create(['course_id' => $course->id, 'title' => 'Intro', 'sort_order' => 1]);
        $s1 = CourseSession::create(['course_id' => $course->id, 'module_id' => $module->id, 'title' => 'L1', 'file_path' => 'uploads/s1.mp4', 'mime_type' => 'video/mp4', 'duration_seconds' => 3780]);
        $s2 = CourseSession::create(['course_id' => $course->id, 'module_id' => $module->id, 'title' => 'L2', 'file_path' => 'uploads/s2.mp4', 'mime_type' => 'video/mp4', 'duration_seconds' => 1800]);
        $other2 = Course::create(['name' => 'NFT Masterclass', 'slug' => 'nft', 'price' => 199, 'status' => true, 'featured' => true]);

        Sanctum::actingAs($user);

        // Not enrolled: video URL chhupa hua
        $detail = $this->getJson("/api/course/{$course->id}")->assertOk()->json('course');
        $this->assertFalse($detail['is_enrolled']);
        $this->assertSame('1h 3m', $detail['curriculum']['modules'][0]['lessons'][0]['duration_label']);
        $this->assertNull($detail['curriculum']['modules'][0]['lessons'][0]['file_url']);
        $this->getJson('/api/recently-viewed')->assertOk()->assertJsonPath('courses.0.id', $course->id);

        $this->postJson("/api/course/{$other2->id}/save")->assertOk()->assertJson(['is_saved' => true]);
        $this->getJson('/api/saved-courses')->assertOk()->assertJsonPath('courses.data.0.id', $other2->id);

        $booking = CourseBooking::create(['course_id' => $course->id, 'user_id' => $user->id, 'payment_status' => 'paid', 'course_status' => 'not_started', 'progress' => 0]);
        $pending = CourseBooking::create(['course_id' => $other2->id, 'user_id' => $user->id, 'payment_status' => 'pending']);

        $detail = $this->getJson("/api/course/{$course->id}")->json('course');
        $this->assertTrue($detail['is_enrolled']);
        $this->assertNotNull($detail['curriculum']['modules'][0]['lessons'][0]['file_url']);

        // Security: khud ko "paid" mark nahi kar sakta
        $this->postJson("/api/booking/{$pending->id}/payment-status", ['payment_status' => 'paid'])->assertForbidden();

        // Security: kisi aur ki booking par progress nahi
        Sanctum::actingAs($other);
        $this->postJson("/api/courses/progress/{$booking->id}/{$s1->id}")->assertNotFound();
        $this->postJson("/api/booking/{$booking->id}/payment-status", ['payment_status' => 'cancelled'])->assertNotFound();

        Sanctum::actingAs($user);
        $this->postJson("/api/courses/progress/{$booking->id}/{$s1->id}")->assertOk()->assertJson(['progress' => 50]);
        $home = $this->getJson('/api/home')->assertOk()->json('data');
        $this->assertSame(1, $home['courses_in_progress']);
        $this->assertSame($s2->id, $home['continue_learning']['next_lesson']['id']);
        $this->assertSame(1, $home['continue_learning']['current_module']);
        $this->assertSame($other2->id, $home['recommended'][0]['id']);

        $this->postJson("/api/courses/progress/{$booking->id}/{$s2->id}")->assertOk()->assertJson(['course_status' => 'completed']);
        $this->getJson('/api/notifications?category=courses')->assertOk()->assertJsonPath('data.0.type', 'course_completed');

        $profile = $this->getJson('/api/profile/overview')->assertOk()->json('data');
        $this->assertSame(1, $profile['stats']['courses_completed']);
        $this->assertSame(1.6, $profile['stats']['learning_hours']);
        $this->assertSame('Crypto Enthusiast', $profile['headline']);

        $this->postJson('/api/user/settings', ['language' => 'ur', 'push_notifications' => false])->assertOk()
            ->assertJsonPath('settings.push_notifications', false);
        $this->postJson('/api/user/settings', ['language' => 'xx'])->assertStatus(422);
    }

    public function test_pages_social_and_admin_login(): void
    {
        $this->getJson('/api/pages/privacy-policy')->assertOk()->assertJsonPath('data.title', 'Privacy Policy');
        $this->getJson('/api/pages/nope')->assertNotFound();

        config(['services.google.client_ids' => null]);
        $this->postJson('/api/auth/social', ['provider' => 'google', 'id_token' => 'x'])->assertStatus(503);
        $this->postJson('/api/auth/social', ['provider' => 'facebook', 'id_token' => 'x'])->assertStatus(422);

        // Admin panel: normal user ka password sahi ho tab bhi login nahi
        $user = User::factory()->create(['password' => 'password']);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($user)->get('/dashboard')->assertRedirect('/login');

        $admin = User::factory()->create(['password' => 'password']);
        $admin->role = 'admin';
        $admin->save();
        auth()->logout();
        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($admin);
    }
}
