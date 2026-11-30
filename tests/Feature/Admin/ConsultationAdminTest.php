<?php

namespace Tests\Feature\Admin;

use App\Models\Consultant;
use App\Models\ConsultationBooking;
use App\Models\ConsultationSpecialization;
use App\Models\User;
use Database\Seeders\ConsultationDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Sirf SQLite in-memory par:
 *   DB_CONNECTION=sqlite DB_DATABASE=:memory: php -d extension=pdo_sqlite vendor/bin/phpunit --filter=ConsultationAdminTest
 */
class ConsultationAdminTest extends TestCase
{
    use RefreshDatabase {
        refreshDatabase as baseRefreshDatabase;
    }

    /** Safety: galti se staging/live DB wipe na ho. */
    public function refreshDatabase()
    {
        if (config('database.default') !== 'sqlite') {
            $this->markTestSkipped('ConsultationAdminTest sirf SQLite (in-memory) par chalta hai.');
        }

        $this->baseRefreshDatabase();
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->role = 'admin';
        $user->save();

        return $user;
    }

    public function test_non_admin_is_kicked_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/consultants')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_specializations_crud(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('admin.specializations.index'))->assertOk();
        $this->get(route('admin.specializations.create'))->assertOk();

        $this->post(route('admin.specializations.store'), ['name' => 'Technical Analysis', 'sort_order' => 2, 'status' => 1])
            ->assertRedirect(route('admin.specializations.index'));

        $spec = ConsultationSpecialization::where('slug', 'technical-analysis')->firstOrFail();
        $this->assertTrue($spec->status);

        $this->get(route('admin.specializations.edit', $spec))->assertOk()->assertSee('Technical Analysis');
        $this->put(route('admin.specializations.update', $spec), ['name' => 'TA', 'slug' => 'ta'])
            ->assertRedirect(route('admin.specializations.index'));
        $this->assertSame('ta', $spec->fresh()->slug);
        $this->assertFalse($spec->fresh()->status);

        $this->delete(route('admin.specializations.destroy', $spec))->assertRedirect();
        $this->assertDatabaseMissing('consultation_specializations', ['id' => $spec->id]);
    }

    public function test_consultants_crud_with_availability(): void
    {
        $this->actingAs($this->admin());
        $spec = ConsultationSpecialization::create(['name' => 'Trading', 'slug' => 'trading', 'status' => true]);

        $this->get(route('admin.consultants.index'))->assertOk();
        $this->get(route('admin.consultants.create'))->assertOk();

        $payload = [
            'name'             => 'Alex Johnson',
            'title'            => 'Professional Crypto Trader',
            'about'            => 'Pro trader',
            'expertise'        => 'Trading, Technical Analysis , trading, Risk Management',
            'hourly_rate'      => 120,
            'session_duration' => 60,
            'session_title'    => '1-on-1 Consultation',
            'timezone'         => 'Asia/Karachi',
            'min_notice_hours' => 2,
            'max_advance_days' => 60,
            'is_featured'      => 1,
            'status'           => 1,
            'specializations'  => [$spec->id],
            'availability'     => [
                ['day_of_week' => 1, 'start_time' => '14:00', 'end_time' => '18:00'],
                ['day_of_week' => 3, 'start_time' => '09:00', 'end_time' => '11:00'],
            ],
        ];

        $this->post(route('admin.consultants.store'), $payload)->assertRedirect(route('admin.consultants.index'));

        $consultant = Consultant::where('name', 'Alex Johnson')->firstOrFail();
        $this->assertSame(['Trading', 'Technical Analysis', 'Risk Management'], $consultant->expertise);
        $this->assertTrue($consultant->is_featured);
        $this->assertCount(2, $consultant->availabilities);
        $this->assertSame([$spec->id], $consultant->specializations->pluck('id')->all());

        // Overlap + end before start rejected
        $bad = $payload;
        $bad['name'] = 'Bad';
        $bad['availability'] = [
            ['day_of_week' => 1, 'start_time' => '14:00', 'end_time' => '18:00'],
            ['day_of_week' => 1, 'start_time' => '17:00', 'end_time' => '19:00'],
            ['day_of_week' => 2, 'start_time' => '12:00', 'end_time' => '10:00'],
        ];
        $this->post(route('admin.consultants.store'), $bad)
            ->assertSessionHasErrors(['availability.1.start_time', 'availability.2.end_time']);
        $this->assertDatabaseMissing('consultants', ['name' => 'Bad']);

        $this->get(route('admin.consultants.show', $consultant))->assertOk()->assertSee('Alex Johnson')->assertSee('Monday');
        $this->get(route('admin.consultants.edit', $consultant))->assertOk();

        $update = $payload;
        // 123/hr × 60 = $123 → in-app purchase tiers ($5 steps) se nahi khareeda ja sakta
        $this->put(route('admin.consultants.update', $consultant), array_merge($update, ['hourly_rate' => 123]))
            ->assertSessionHasErrors('hourly_rate');

        $update['hourly_rate'] = 150;
        $update['is_featured'] = 0;
        $update['availability'] = [['day_of_week' => 5, 'start_time' => '10:00', 'end_time' => '12:00']];
        $update['specializations'] = [];
        $this->put(route('admin.consultants.update', $consultant), $update)->assertRedirect(route('admin.consultants.show', $consultant));

        $consultant->refresh();
        $this->assertEquals(150, $consultant->hourly_rate);
        $this->assertFalse($consultant->is_featured);
        $this->assertSame([5], $consultant->availabilities->pluck('day_of_week')->all());
        $this->assertCount(0, $consultant->specializations);

        $this->get(route('admin.consultants.index', ['search' => 'Alex', 'status' => 'active']))->assertOk()->assertSee('Alex Johnson');

        $this->delete(route('admin.consultants.destroy', $consultant))->assertRedirect(route('admin.consultants.index'));
        $this->assertSoftDeleted('consultants', ['id' => $consultant->id]);
    }

    public function test_bookings_index_show_cancel_complete(): void
    {
        $this->actingAs($this->admin());
        (new ConsultationDemoSeeder())->run();
        (new ConsultationDemoSeeder())->run(); // idempotent
        $this->assertSame(3, Consultant::count());
        $this->assertSame(3, ConsultationSpecialization::count());

        $consultant = Consultant::where('name', 'Alex Johnson')->firstOrFail();
        $customer = User::factory()->create();

        $make = fn (array $attrs = []) => ConsultationBooking::create($attrs + [
            'user_id'          => $customer->id,
            'consultant_id'    => $consultant->id,
            'starts_at'        => now()->addDays(3)->startOfHour(),
            'ends_at'          => now()->addDays(3)->startOfHour()->addHour(),
            'duration_minutes' => 60,
            'topic'            => 'Risk management',
            'status'           => 'confirmed',
            'amount'           => 120,
            'payment_status'   => 'paid',
            'charge_id'        => 'ch_test_123',
        ]);

        $paid = $make();
        $toComplete = $make(['starts_at' => now()->subDay(), 'ends_at' => now()->subDay()->addHour()]);

        $this->get(route('admin.consultations.index'))->assertOk()->assertSee($paid->reference);
        $this->get(route('admin.consultations.index', ['status' => 'confirmed', 'upcoming' => 1, 'consultant' => $consultant->id, 'search' => $customer->email]))
            ->assertOk()->assertSee($paid->reference);
        $this->get(route('admin.consultations.show', $paid))->assertOk()
            ->assertSee('Risk management')
            ->assertSee('Mark completed')
            ->assertDontSee('Refund payment');

        // Notes + meeting link
        $this->patch(route('admin.consultations.update', $paid), [
            'admin_notes' => 'VIP', 'meeting_provider' => 'zoom', 'meeting_url' => 'https://zoom.us/j/123',
        ])->assertRedirect();
        $this->assertSame('https://zoom.us/j/123', $paid->fresh()->meeting_url);

        // Complete
        $this->post(route('admin.consultations.complete', $toComplete))->assertRedirect();
        $this->assertSame('completed', $toComplete->fresh()->status);

        // Cancel paid → poori qeemat user ke wallet mein + notification
        $this->post(route('admin.consultations.cancel', $paid), ['cancel_reason' => 'Consultant sick'])->assertRedirect();
        $paid->refresh();
        $this->assertSame('cancelled', $paid->status);
        $this->assertSame('credited', $paid->payment_status);
        $this->assertEquals(120.0, (float) $customer->fresh()->wallet_balance);
        $this->assertDatabaseHas('wallet_transactions', ['user_id' => $customer->id, 'type' => 'booking_refund', 'amount' => 120]);
        $this->assertSame('admin', $paid->cancelled_by);

        $this->assertSame(2, $customer->notifications()->count());
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $customer->id, 'type' => 'consults.cancelled']);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $customer->id, 'type' => 'consults.completed']);

        // Cancel again not allowed; complete on cancelled not allowed
        $this->post(route('admin.consultations.cancel', $paid))->assertSessionHas('error');
        $this->post(route('admin.consultations.complete', $paid))->assertSessionHas('error');

        // Stripe refund route ab nahi hai (refunds Apple / Google se, RevenueCat webhook status update karta hai)
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('admin.consultations.refund'));

        $this->get(route('admin.consultations.show', $paid))->assertOk()->assertSee('Consultant sick');
    }
}
