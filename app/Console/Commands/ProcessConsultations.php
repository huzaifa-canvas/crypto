<?php

namespace App\Console\Commands;

use App\Models\ConsultationBooking;
use App\Notifications\AppNotification;
use App\Services\Payments\PurchaseService;
use Illuminate\Console\Command;

/**
 * Har 5 minute (scheduler se):
 * 1. Jo session agle 60 minute mein shuru hoga → "Consultation Reminder" notification (ek dafa).
 * 2. Jo session khatam ho chuka (30 min grace) → status "completed" + review ki request.
 *
 * Server par cron:  * * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
 */
class ProcessConsultations extends Command
{
    protected $signature = 'consultations:process';

    protected $description = 'Send consultation reminders and complete finished sessions';

    public function handle(): int
    {
        $reminded = 0;
        $completed = 0;

        ConsultationBooking::with('consultant', 'user')
            ->where('status', ConsultationBooking::STATUS_CONFIRMED)
            ->whereNull('reminder_sent_at')
            ->whereBetween('starts_at', [now(), now()->addMinutes(60)])
            ->each(function (ConsultationBooking $b) use (&$reminded) {
                $b->forceFill(['reminder_sent_at' => now()])->save();

                $minutes = max(1, (int) round(now()->diffInSeconds($b->starts_at) / 60));
                $when = $minutes >= 55 ? '1 hour' : "{$minutes} minutes";

                $b->user?->notify(new AppNotification(
                    'consults',
                    'reminder',
                    'Consultation reminder',
                    "Session with {$b->consultant?->name} starts in {$when}",
                    ['booking_id' => $b->id, 'consultant_id' => $b->consultant_id, 'starts_at' => $b->starts_at->toIso8601ZuluString()],
                    $b->consultant?->photo
                ));
                $reminded++;
            });

        ConsultationBooking::with('consultant', 'user')
            ->where('status', ConsultationBooking::STATUS_CONFIRMED)
            ->where('ends_at', '<', now()->subMinutes(30))
            ->each(function (ConsultationBooking $b) use (&$completed) {
                $b->update(['status' => ConsultationBooking::STATUS_COMPLETED]);

                $b->user?->notify(new AppNotification(
                    'consults',
                    'review_request',
                    'How was your session?',
                    "Rate your consultation with {$b->consultant?->name}",
                    ['booking_id' => $b->id, 'consultant_id' => $b->consultant_id],
                    $b->consultant?->photo
                ));
                $completed++;
            });

        // Adhoore checkouts expire (wallet discount wapas, consultation hold band).
        // Baad mein aayi purchase wallet credit ban jati hai.
        $expired = app(PurchaseService::class)->expireOrders();

        $this->info("Reminders sent: {$reminded}, sessions completed: {$completed}, expired holds: {$expired}");

        return self::SUCCESS;
    }
}
