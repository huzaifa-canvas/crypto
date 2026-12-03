<?php

namespace App\Console\Commands;

use App\Models\CourseBooking;
use App\Models\CourseCertificate;
use App\Services\Certificates\CertificateService;
use Illuminate\Console\Command;

/**
 *   php artisan certificates:issue               → jin completed courses ka certificate nahi, unka bana do
 *   php artisan certificates:issue --regenerate  → saari PDFs dobara (template/design badla ho to)
 */
class IssueCertificates extends Command
{
    protected $signature = 'certificates:issue {--regenerate : Rebuild the PDF of every existing certificate}';

    protected $description = 'Issue certificates for completed courses that do not have one yet';

    public function handle(CertificateService $service): int
    {
        $issued = 0;
        CourseBooking::where('course_status', 'completed')
            ->whereDoesntHave('certificate')
            ->whereNotExists(fn ($q) => $q->from('course_certificates')
                ->whereColumn('course_certificates.user_id', 'course_bookings.user_id')
                ->whereColumn('course_certificates.course_id', 'course_bookings.course_id'))
            ->with('user', 'course')
            ->chunkById(100, function ($bookings) use ($service, &$issued) {
                foreach ($bookings as $booking) {
                    $issued += $service->issueFor($booking) ? 1 : 0;
                }
            });
        $this->info("{$issued} certificate(s) issued.");

        if ($this->option('regenerate')) {
            $count = 0;
            CourseCertificate::chunkById(100, function ($certificates) use ($service, &$count) {
                foreach ($certificates as $certificate) {
                    $service->ensurePdf($certificate, true);
                    $count++;
                }
            });
            $this->info("{$count} PDF(s) regenerated.");
        }

        return self::SUCCESS;
    }
}
