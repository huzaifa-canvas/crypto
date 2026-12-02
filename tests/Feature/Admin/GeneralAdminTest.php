<?php

namespace Tests\Feature\Admin;

use App\Models\Comment;
use App\Models\Community;
use App\Models\CommunityMember;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\CourseSession;
use App\Models\Page;
use App\Models\Post;
use App\Models\Report;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Sirf SQLite in-memory par:
 *   DB_CONNECTION=sqlite DB_DATABASE=:memory: php -d extension=pdo_sqlite vendor/bin/phpunit --filter=GeneralAdminTest
 */
class GeneralAdminTest extends TestCase
{
    use RefreshDatabase {
        refreshDatabase as baseRefreshDatabase;
    }

    /** Safety: galti se staging/live DB wipe na ho. */
    public function refreshDatabase()
    {
        if (config('database.default') !== 'sqlite') {
            $this->markTestSkipped('GeneralAdminTest sirf SQLite (in-memory) par chalta hai.');
        }

        $this->baseRefreshDatabase();
    }

    private function admin(): User
    {
        $u = User::factory()->create();
        $u->role = 'admin';
        $u->save();

        return $u;
    }

    public function test_non_admin_is_logged_out_and_redirected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/referrals')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_referrals_wallets_and_adjustment(): void
    {
        $admin = $this->admin();
        $referrer = User::factory()->create();
        $friend = User::factory()->create(['referred_by' => $referrer->id]);
        $friend2 = User::factory()->create(['referred_by' => $referrer->id]);

        $service = app(\App\Services\ReferralService::class);
        $service->rewardSignup($friend);
        $service->rewardSignup($friend2);
        $service->rewardSignup($friend2); // dobara bonus nahi
        $this->assertEquals(10.0, (float) $referrer->fresh()->wallet_balance);

        Notification::fake();

        $this->actingAs($admin)->get('/admin/referrals')->assertOk()
            ->assertSee($referrer->email)->assertSee($friend->email)->assertSee('$10.00');
        $this->get('/admin/referrals?search=' . urlencode($friend->email))->assertOk()->assertSee($friend->email);
        $this->get('/admin/referrals?tab=wallets')->assertOk()->assertSee($referrer->referral_code);

        // Balance $0 se neeche nahi
        $this->post('/admin/referrals/adjust', ['user_id' => $referrer->id, 'amount' => -50, 'note' => 'x'])->assertSessionHas('error');
        $this->assertEquals(10.0, (float) $referrer->fresh()->wallet_balance);

        $this->post('/admin/referrals/adjust', ['user_id' => $referrer->id, 'amount' => -7.5, 'note' => 'Fake signups removed'])
            ->assertRedirect()->assertSessionHas('success');
        $this->post('/admin/referrals/adjust', ['user_id' => $referrer->id, 'amount' => 2, 'note' => 'Support gift'])->assertRedirect();
        $this->assertEquals(4.5, (float) $referrer->fresh()->wallet_balance);
        $this->assertDatabaseHas('wallet_transactions', ['user_id' => $referrer->id, 'type' => 'adjustment', 'amount' => -7.5, 'balance_after' => 2.5, 'created_by' => $admin->id]);
        Notification::assertSentTo($referrer, AppNotification::class, fn ($n) => $n->category === 'referral' && $n->kind === 'wallet_adjustment');

        $this->post('/admin/referrals/adjust', ['user_id' => $referrer->id, 'amount' => 0, 'note' => 'x'])->assertSessionHasErrors('amount');
        $this->post('/admin/referrals/adjust', ['user_id' => $referrer->id, 'amount' => 5])->assertSessionHasErrors('note');
        $this->get('/admin/referrals')->assertOk()->assertSee('Fake signups removed');
    }

    public function test_forum_communities_and_reports_moderation(): void
    {
        $admin = $this->admin();
        $owner = User::factory()->create();
        $reporter = User::factory()->create();

        $community = Community::create(['name' => 'Bitcoin', 'slug' => 'bitcoin', 'created_by' => $owner->id, 'members_count' => 1, 'posts_count' => 2]);
        CommunityMember::create(['community_id' => $community->id, 'user_id' => $owner->id, 'role' => 'owner']);
        $post = Post::create(['community_id' => $community->id, 'user_id' => $owner->id, 'title' => 'Spammy post', 'type' => 'text', 'comments_count' => 1]);
        $post2 = Post::create(['community_id' => $community->id, 'user_id' => $owner->id, 'title' => 'Fine post', 'type' => 'text']);
        $comment = Comment::create(['post_id' => $post2->id, 'user_id' => $owner->id, 'body' => 'rude comment']);
        $post2->update(['comments_count' => 1]);

        Report::create(['reporter_id' => $reporter->id, 'reportable_type' => 'post', 'reportable_id' => $post->id, 'reason' => 'spam']);
        Report::create(['reporter_id' => $admin->id, 'reportable_type' => 'post', 'reportable_id' => $post->id, 'reason' => 'scam']);
        Report::create(['reporter_id' => $reporter->id, 'reportable_type' => 'comment', 'reportable_id' => $comment->id, 'reason' => 'harassment']);
        Report::create(['reporter_id' => $reporter->id, 'reportable_type' => 'post', 'reportable_id' => $post2->id, 'reason' => 'other']);

        $this->actingAs($admin)->get('/admin/forum/communities?search=Bit')->assertOk()->assertSee('Bitcoin');
        $this->get('/admin/forum/posts?community=' . $community->id)->assertOk()->assertSee('Spammy post');

        $this->get('/admin/forum/reports')->assertOk()
            ->assertSee('Spammy post')->assertSee('rude comment')->assertSee('2 reports', false);
        $this->get('/admin/forum/reports?type=comment')->assertOk()->assertDontSee('Spammy post');

        // Remove reported post → soft deleted, posts_count -1, reports resolved
        $this->post('/admin/forum/reports/action', ['type' => 'post', 'id' => $post->id, 'action' => 'remove'])->assertRedirect();
        $this->assertSoftDeleted($post);
        $this->assertSame(1, $community->fresh()->posts_count);
        $this->assertSame(2, Report::where('reportable_type', 'post')->where('reportable_id', $post->id)->where('status', 'resolved')->count());

        // Remove reported comment → post comments_count -1
        $this->post('/admin/forum/reports/action', ['type' => 'comment', 'id' => $comment->id, 'action' => 'remove'])->assertRedirect();
        $this->assertSoftDeleted($comment);
        $this->assertSame(0, $post2->fresh()->comments_count);

        // Dismiss → content stays
        $this->post('/admin/forum/reports/action', ['type' => 'post', 'id' => $post2->id, 'action' => 'dismiss'])->assertRedirect();
        $this->assertNotSoftDeleted($post2);
        $this->assertSame('dismissed', Report::where('reportable_id', $post2->id)->where('reportable_type', 'post')->value('status'));

        $this->get('/admin/forum/reports')->assertOk()->assertSee('No pending reports');
        $this->get('/admin/forum/reports?status=resolved')->assertOk()->assertSee('Spammy post');

        // Pin / lock / delete post
        $this->post("/admin/forum/posts/{$post2->id}/pin")->assertRedirect();
        $this->post("/admin/forum/posts/{$post2->id}/lock")->assertRedirect();
        $this->assertTrue($post2->fresh()->is_pinned);
        $this->assertTrue($post2->fresh()->is_locked);
        $this->delete("/admin/forum/posts/{$post2->id}")->assertRedirect();
        $this->assertSoftDeleted($post2);
        $this->assertSame(0, $community->fresh()->posts_count);

        // Toggle + destroy community
        $this->post("/admin/forum/communities/{$community->id}/toggle")->assertRedirect();
        $this->assertFalse($community->fresh()->is_active);
        $this->post("/admin/forum/communities/{$community->id}/toggle");
        $this->assertTrue($community->fresh()->is_active);
        $this->delete("/admin/forum/communities/{$community->id}")->assertRedirect();
        $this->assertSoftDeleted($community);
    }

    public function test_settings_and_pages(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/settings')->assertOk()->assertSee('Reward per signup');
        $this->put('/admin/settings', ['referral_signup_reward' => 7.5, 'consultation_cancel_hours' => 48])
            ->assertRedirect()->assertSessionHas('success');
        $this->assertSame(7.5, Setting::referralSignupReward());
        $this->assertSame(48, Setting::consultationCancelHours());
        $this->put('/admin/settings', ['referral_signup_reward' => 5000, 'consultation_cancel_hours' => 500])
            ->assertSessionHasErrors(['referral_signup_reward', 'consultation_cancel_hours']);

        $page = Page::where('slug', 'privacy-policy')->firstOrFail();
        $this->get('/admin/pages')->assertOk()->assertSee('Privacy Policy')->assertSee('Help');
        $this->get("/admin/pages/{$page->id}/edit")->assertOk();
        $this->put("/admin/pages/{$page->id}", ['title' => 'Privacy', 'content' => '<p>We respect privacy</p>', 'status' => 1])
            ->assertRedirect(route('admin.pages.index'));
        $page->refresh();
        $this->assertSame('Privacy', $page->title);
        $this->assertSame('<p>We respect privacy</p>', $page->content);
        $this->assertTrue($page->status);
        $this->put("/admin/pages/{$page->id}", ['title' => 'Privacy', 'content' => 'x']);
        $this->assertFalse($page->fresh()->status);
    }

    public function test_course_learning_fields_and_new_course_notification(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $student = User::factory()->create();

        $this->actingAs($admin)->post('/courses', [
            'name' => 'Trading Strategies',
            'price' => 150,
            'is_free' => 0,
            'status' => 1,
            'what_you_learn' => "Read market trends\nManage risk",
            'preview_video' => UploadedFile::fake()->create('p.mp4', 100, 'video/mp4'),
        ])->assertRedirect(route('courses.index'));

        $course = Course::where('slug', 'trading-strategies')->firstOrFail();
        $this->assertSame("Read market trends\nManage risk", $course->what_you_learn);
        $this->assertStringStartsWith('uploads/courses/previews/', $course->preview_video);
        $this->assertFileExists(public_path($course->preview_video));

        Notification::assertSentTo($student, AppNotification::class, fn ($n) => $n->category === 'courses'
            && $n->kind === 'new_course' && $n->data['course_id'] === $course->id);
        Notification::assertNotSentTo($admin, AppNotification::class);

        // Draft course: no notification; publishing later sends it
        // Price $5 ka multiple (in-app purchase tiers)
        $this->post('/courses', ['name' => 'Odd Price', 'price' => 149, 'is_free' => 0])->assertSessionHasErrors('price');
        $this->post('/courses', ['name' => 'No Price', 'price' => 0, 'is_free' => 0])->assertSessionHasErrors('price');
        // Free course: price field khali aaye ya galti se value aaye, 0 save hoti hai
        $this->post('/courses', ['name' => 'Free Stray', 'price' => 150, 'is_free' => 1])->assertSessionHasNoErrors();
        $this->assertEquals(0, (float) Course::where('slug', 'free-stray')->value('price'));
        $this->assertTrue(Course::where('slug', 'free-stray')->firstOrFail()->is_free);
        $this->assertFalse(Course::where('slug', 'trading-strategies')->firstOrFail()->is_free);
        $this->post('/courses', ['name' => 'Draft One', 'is_free' => 1])->assertRedirect();
        $draft = Course::where('slug', 'draft-one')->firstOrFail();
        Notification::assertSentToTimes($student, AppNotification::class, 1);

        $this->put("/courses/{$draft->id}", ['name' => 'Draft One', 'slug' => 'draft-one', 'price' => 0, 'is_free' => 1, 'status' => 1])
            ->assertRedirect();
        Notification::assertSentToTimes($student, AppNotification::class, 2);

        // Edit form renders new fields; replacing the video deletes the old file
        $this->get("/courses/{$course->id}/edit")->assertOk()->assertSee('What you&#039;ll learn', false)->assertSee('Preview video');
        $oldVideo = $course->preview_video;
        $this->put("/courses/{$course->id}", [
            'name' => 'Trading Strategies', 'slug' => 'trading-strategies', 'price' => 150, 'is_free' => 0, 'status' => 1,
            'what_you_learn' => 'Updated',
            'preview_video' => UploadedFile::fake()->create('p2.webm', 50, 'video/webm'),
        ])->assertRedirect();
        $course->refresh();
        $this->assertFileDoesNotExist(public_path($oldVideo));
        $this->assertSame('Updated', $course->what_you_learn);
        Notification::assertSentToTimes($student, AppNotification::class, 2); // already published → no re-notify

        // Session duration (minutes → seconds)
        $module = CourseModule::create(['course_id' => $course->id, 'title' => 'Basics', 'sort_order' => 1]);
        $this->post("/courses/{$course->id}/sessions", ['module_id' => $module->id, 'title' => 'Intro', 'duration_minutes' => 63.5])->assertRedirect();
        $session = CourseSession::where('title', 'Intro')->firstOrFail();
        $this->assertSame(3810, (int) $session->duration_seconds);
        $this->get("/courses/{$course->id}")->assertOk()->assertSee('1h 3m');
        $this->put("/sessions/{$session->id}", ['title' => 'Intro', 'duration_minutes' => 10])->assertRedirect();
        $this->assertSame(600, (int) $session->fresh()->duration_seconds);

        // Doosre course ka module session mein nahi lag sakta
        $otherModule = CourseModule::create(['course_id' => $draft->id, 'title' => 'Other', 'sort_order' => 1]);
        $this->post("/courses/{$course->id}/sessions", ['module_id' => $otherModule->id, 'title' => 'Wrong'])->assertSessionHasErrors('module_id');

        // Module delete: uske sessions aur unki files bhi delete
        Storage::fake('public');
        $module2 = CourseModule::create(['course_id' => $course->id, 'title' => 'Advanced', 'sort_order' => 2]);
        $this->post("/courses/{$course->id}/sessions", [
            'module_id' => $module2->id, 'title' => 'Charts', 'file_path' => UploadedFile::fake()->create('c.pdf', 10, 'application/pdf'),
        ])->assertRedirect();
        $charts = CourseSession::where('title', 'Charts')->firstOrFail();
        Storage::disk('public')->assertExists($charts->file_path);
        $this->delete("/modules/{$module2->id}")->assertRedirect();
        $this->assertModelMissing($charts);
        Storage::disk('public')->assertMissing($charts->file_path);
        $this->assertModelExists($session); // doosre module ka session bacha rahe

        // Course delete: modules, sessions aur preview file sab hat jate hain
        $video = $course->preview_video;
        $this->delete("/courses/{$course->id}")->assertRedirect();
        $this->assertFileDoesNotExist(public_path($video));
        $this->assertSame(0, CourseModule::where('course_id', $course->id)->count());
        $this->assertSame(0, CourseSession::where('course_id', $course->id)->count());
        $this->assertModelExists($otherModule);
    }

    private array $previewFilesBefore = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->previewFilesBefore = glob(public_path('uploads/courses/previews/*')) ?: [];
    }

    protected function tearDown(): void
    {
        // Sirf woh files hatao jo is test ne public/uploads mein banayi
        foreach (array_diff(glob(public_path('uploads/courses/previews/*')) ?: [], $this->previewFilesBefore) as $f) {
            File::delete($f);
        }
        foreach (['uploads/courses/previews', 'uploads/courses'] as $dir) {
            if (is_dir(public_path($dir)) && count(scandir(public_path($dir))) === 2) {
                @rmdir(public_path($dir));
            }
        }

        parent::tearDown();
    }
}
