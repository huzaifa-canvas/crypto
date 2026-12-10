<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseBooking;
use App\Models\CourseCertificate;
use App\Models\CourseModule;
use App\Models\CourseSession;
use App\Models\User;
use App\Services\Certificates\CertificateService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * X-Timezone header → users.timezone; certificate ki date learner ke timezone mein.
 * DB_CONNECTION=sqlite DB_DATABASE=:memory: php -d extension=pdo_sqlite vendor/bin/phpunit --filter=CertificateTimezoneTest
 */
class CertificateTimezoneTest extends TestCase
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
        Storage::fake('public');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_x_timezone_header_is_saved_on_the_user_when_valid(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/notifications', ['X-Timezone' => 'Asia/Karachi'])->assertOk();
        $this->assertSame('Asia/Karachi', $user->fresh()->timezone);

        // Galat naam / khali: purana hi rahe
        $this->getJson('/api/notifications', ['X-Timezone' => 'Mars/Olympus'])->assertOk();
        $this->getJson('/api/notifications', ['X-Timezone' => ''])->assertOk();
        $this->getJson('/api/notifications')->assertOk();
        $this->assertSame('Asia/Karachi', $user->fresh()->timezone);

        // Purana IANA naam bhi chalta hai; badalne par update
        $this->getJson('/api/notifications', ['X-Timezone' => 'Asia/Calcutta'])->assertOk();
        $this->assertSame('Asia/Calcutta', $user->fresh()->timezone);
    }

    public function test_guest_requests_with_the_header_still_work(): void
    {
        // Login se pehle (user nahi): header se koi error nahi
        $status = $this->postJson('/api/login', ['email' => 'nobody@example.com', 'password' => 'wrong'], ['X-Timezone' => 'Asia/Karachi'])->status();
        $this->assertLessThan(500, $status);
    }

    public function test_certificate_uses_the_learner_local_date_and_issued_at_stays_utc(): void
    {
        // 31 Dec 2026, 21:00 UTC = 1 Jan 2027, 02:00 Karachi
        Carbon::setTestNow(Carbon::parse('2026-12-31 21:00:00', 'UTC'));

        $user = User::factory()->create();
        $course = Course::create(['name' => 'Trading', 'slug' => 'trading', 'price' => 0, 'is_free' => true, 'status' => true]);
        $module = CourseModule::create(['course_id' => $course->id, 'title' => 'Basics', 'sort_order' => 1]);
        $content = CourseSession::create(['course_id' => $course->id, 'module_id' => $module->id, 'title' => 'L1', 'file_path' => '', 'mime_type' => '']);
        $booking = CourseBooking::create(['course_id' => $course->id, 'user_id' => $user->id, 'payment_status' => 'paid', 'course_status' => 'not_started', 'progress' => 0]);

        // Isi request mein timezone save hota hai aur certificate banta hai
        Sanctum::actingAs($user);
        $this->postJson("/api/courses/progress/{$booking->id}/{$content->id}", [], ['X-Timezone' => 'Asia/Karachi'])
            ->assertOk()->assertJson(['course_status' => 'completed']);

        $certificate = CourseCertificate::sole();
        $this->assertSame('2026-12-31 21:00:00', $certificate->getRawOriginal('issued_at')); // DB mein UTC
        $this->assertSame('Jan 01, 2027', app(CertificateService::class)->localIssuedAt($certificate->fresh())->format('M d, Y'));
        $this->assertStringStartsWith('CCA-2027-', $certificate->certificate_no);
    }

    public function test_without_a_timezone_the_date_is_utc(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-31 21:00:00', 'UTC'));
        $user = User::factory()->create();
        $certificate = CourseCertificate::create([
            'user_id' => $user->id, 'course_id' => Course::create(['name' => 'C', 'slug' => 'c', 'price' => 0, 'is_free' => true, 'status' => true])->id,
            'recipient_name' => 'A', 'course_name' => 'C', 'issued_at' => now(),
        ]);

        $this->assertSame('Dec 31, 2026', app(CertificateService::class)->localIssuedAt($certificate)->format('M d, Y'));
    }
}
