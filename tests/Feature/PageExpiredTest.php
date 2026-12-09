<?php

namespace Tests\Feature;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Form der tak khula raha (CSRF token expire): "419 Page Expired" ki jagah sahi redirect + error.
 * DB_CONNECTION=sqlite DB_DATABASE=:memory: php -d extension=pdo_sqlite vendor/bin/phpunit --filter=PageExpiredTest
 */
class PageExpiredTest extends TestCase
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

        // Tests mein Laravel CSRF check khud band rakhta hai; yahan asal check chalao
        $this->app->singleton(VerifyCsrfToken::class, fn ($app) => new class($app, $app['encrypter']) extends VerifyCsrfToken {
            protected function runningUnitTests() { return false; }
        });
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        return $admin;
    }

    public function test_expired_login_form_returns_to_login_with_an_error(): void
    {
        $this->from('/login')->post('/login', ['email' => 'a@b.com', 'password' => 'secret', '_token' => 'old'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Your session expired. Please sign in again.'])
            ->assertSessionHasInput('email', 'a@b.com')
            ->assertSessionMissing('_old_input.password');
        $this->assertGuest();
    }

    public function test_expired_session_on_an_admin_form_goes_to_login_and_back_after_sign_in(): void
    {
        $this->from('/courses/create')->post('/courses', ['name' => 'X', '_token' => 'old'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email')
            ->assertSessionHas('url.intended', url('/courses/create'));
    }

    public function test_signed_in_user_goes_back_to_the_form_with_their_input(): void
    {
        $this->actingAs($this->admin())
            ->from('/courses/create')->post('/courses', ['name' => 'My course', '_token' => 'old'])
            ->assertRedirect('/courses/create')
            ->assertSessionHas('error', 'This page expired, so nothing was saved. Please try again.')
            ->assertSessionHasInput('name', 'My course');
    }

    public function test_expired_logout_still_signs_out(): void
    {
        $this->actingAs($this->admin())->post('/logout', ['_token' => 'old'])
            ->assertRedirect('/login')
            ->assertSessionHas('status', 'You have been signed out.');
        $this->assertGuest();
    }

    public function test_json_request_gets_a_419_message(): void
    {
        $this->postJson('/login', ['_token' => 'old'])
            ->assertStatus(419)
            ->assertJson(['status' => false]);
    }
}
