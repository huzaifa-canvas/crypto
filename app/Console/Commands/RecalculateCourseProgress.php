<?php

namespace App\Console\Commands;

use App\Models\CourseBooking;
use App\Services\Learning\LessonProgressService;
use Illuminate\Console\Command;

/**
 *   php artisan courses:recalculate-progress
 *
 * Har paid (adhoori) booking ka progress % aur status naye rule se dobara: lesson = content + quiz.
 * Completed bookings waise hi rehti hain (wapas nahi khulti). Notifications nahi jati.
 * Jo is se complete ho jaye uska certificate ban jata hai (CourseBooking hook).
 */
class RecalculateCourseProgress extends Command
{
    protected $signature = 'courses:recalculate-progress';

    protected $description = 'Recalculate progress and status of every unfinished paid course booking (content + lesson quizzes)';

    public function handle(LessonProgressService $progress): int
    {
        $checked = $changed = $completed = 0;

        CourseBooking::where('payment_status', 'paid')
            ->where(fn ($q) => $q->where('course_status', '!=', 'completed')->orWhereNull('course_status'))
            ->has('course')
            ->chunkById(100, function ($bookings) use ($progress, &$checked, &$changed, &$completed) {
                foreach ($bookings as $booking) {
                    $before = [(int) $booking->progress, $booking->course_status];
                    $progress->sync($booking, null, false);
                    $checked++;
                    $changed += $before !== [(int) $booking->progress, $booking->course_status] ? 1 : 0;
                    $completed += $booking->course_status === 'completed' ? 1 : 0;
                }
            });

        $this->info("{$checked} booking(s) checked, {$changed} updated, {$completed} now completed.");

        return self::SUCCESS;
    }
}
