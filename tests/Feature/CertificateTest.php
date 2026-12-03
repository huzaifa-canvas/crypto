<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseBooking;
use App\Models\CourseCertificate;
use App\Models\CourseModule;
use App\Models\CourseSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * DB_CONNECTION=sqlite DB_DATABASE=:memory: php -d extension=pdo_sqlite vendor/bin/phpunit --filter=CertificateTest
 */
class CertificateTest extends TestCase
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

    public function test_completing_a_course_issues_one_certificate_pdf(): void
    {
        $user = User::factory()->create(['first_name' => 'ali', 'last_name' => 'raza']);
        $other = User::factory()->create();
        $course = Course::create(['name' => 'Trading Strategies', 'slug' => 'trading', 'price' => 150, 'is_free' => false, 'status' => true]);
        $module = CourseModule::create(['course_id' => $course->id, 'title' => 'Basics', 'sort_order' => 1]);
        $s1 = CourseSession::create(['course_id' => $course->id, 'module_id' => $module->id, 'title' => 'L1', 'file_path' => '', 'mime_type' => '']);
        $s2 = CourseSession::create(['course_id' => $course->id, 'module_id' => $module->id, 'title' => 'L2', 'file_path' => '', 'mime_type' => '']);
        $booking = CourseBooking::create(['course_id' => $course->id, 'user_id' => $user->id, 'payment_status' => 'paid', 'course_status' => 'not_started', 'progress' => 0]);

        Sanctum::actingAs($user);
        $this->postJson("/api/courses/progress/{$booking->id}/{$s1->id}")->assertOk();
        $this->assertSame(0, CourseCertificate::count());
        $this->getJson("/api/my-course/{$booking->id}")->assertOk()->assertJsonPath('data.certificate', null);

        $this->postJson("/api/courses/progress/{$booking->id}/{$s2->id}")->assertOk()->assertJson(['course_status' => 'completed']);

        $certificate = CourseCertificate::sole();
        $this->assertSame('Ali Raza', $certificate->recipient_name); // chhote huroof wala naam Title Case
        $this->assertSame('Trading Strategies', $certificate->course_name);
        $this->assertSame(sprintf('CCA-%s-%04d', now()->format('Y'), $certificate->id), $certificate->certificate_no);
        $this->assertMatchesRegularExpression('#^certificates/[A-Za-z0-9]{40}\.pdf$#', $certificate->file_path);
        Storage::disk('public')->assertExists($certificate->file_path);
        $this->assertStringStartsWith('%PDF-', Storage::disk('public')->get($certificate->file_path));

        // Notification mein certificate_id
        $this->getJson('/api/notifications?category=courses')->assertOk()
            ->assertJsonPath('data.0.type', 'course_completed')
            ->assertJsonPath('data.0.certificate_id', $certificate->id);

        // My courses / my course / certificates API
        $this->getJson('/api/my-courses')->assertOk()->assertJsonPath('booking.data.0.certificate.id', $certificate->id);
        $this->getJson("/api/my-course/{$booking->id}")->assertOk()
            ->assertJsonPath('data.certificate.certificate_no', $certificate->certificate_no)
            ->assertJsonPath('data.certificate.pdf_url', asset('storage/' . $certificate->file_path));
        $this->getJson('/api/certificates')->assertOk()
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('data.0.course.name', 'Trading Strategies')
            ->assertJsonPath('data.0.recipient_name', 'Ali Raza');

        // File gum ho jaye to list aur detail API dobara bana deti hain
        Storage::disk('public')->delete($certificate->file_path);
        $url = $this->getJson("/api/certificates/{$certificate->id}")->assertOk()->json('data.pdf_url');
        Storage::disk('public')->assertExists($certificate->fresh()->file_path);
        $this->assertSame(asset('storage/' . $certificate->fresh()->file_path), $url);
        Storage::disk('public')->delete($certificate->fresh()->file_path);
        $this->getJson('/api/certificates')->assertOk();
        Storage::disk('public')->assertExists($certificate->fresh()->file_path);

        // Dobara complete / save karne se doosra certificate nahi
        $booking->update(['course_status' => 'in_progress']);
        $booking->update(['course_status' => 'completed']);
        $this->assertSame(1, CourseCertificate::count());

        // Kisi aur ka certificate nahi khulta
        Sanctum::actingAs($other);
        $this->getJson("/api/certificates/{$certificate->id}")->assertNotFound();
        $this->getJson('/api/certificates')->assertOk()->assertJsonPath('pagination.total', 0);
    }

    public function test_admin_completion_and_backfill_command_issue_certificates(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $course = Course::create(['name' => 'DeFi Basics', 'slug' => 'defi', 'price' => 0, 'is_free' => true, 'status' => true]);
        $other = Course::create(['name' => 'NFT Masterclass', 'slug' => 'nft', 'price' => 0, 'is_free' => true, 'status' => true]);

        // Admin booking ko completed kare → certificate (aur admin page par link)
        $booking = CourseBooking::create(['course_id' => $course->id, 'user_id' => $user->id, 'payment_status' => 'paid', 'course_status' => 'in_progress']);
        $this->actingAs($admin)->put("/bookings/{$booking->id}", ['payment_status' => 'paid', 'course_status' => 'completed', 'progress' => 100])->assertRedirect();
        $certificate = CourseCertificate::where('course_booking_id', $booking->id)->firstOrFail();
        $this->get("/bookings/{$booking->id}")->assertOk()->assertSee($certificate->certificate_no)->assertSee('View certificate');

        // Bina payment complete hui booking ka certificate nahi
        $unpaid = CourseBooking::create(['course_id' => $other->id, 'user_id' => $user->id, 'payment_status' => 'pending', 'course_status' => 'completed']);
        $this->assertNull($unpaid->certificate);

        // Purani completed booking (certificate se pehle ki) → command se certificate
        CourseBooking::withoutEvents(fn () => CourseBooking::where('id', $unpaid->id)->update(['payment_status' => 'paid']));
        $this->artisan('certificates:issue')->expectsOutput('1 certificate(s) issued.')->assertSuccessful();
        $this->assertSame(2, CourseCertificate::where('user_id', $user->id)->count());

        // --regenerate: nayi file, purani delete
        $old = $certificate->file_path;
        $this->artisan('certificates:issue --regenerate')->expectsOutput('2 PDF(s) regenerated.')->assertSuccessful();
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($certificate->fresh()->file_path);
    }
}
