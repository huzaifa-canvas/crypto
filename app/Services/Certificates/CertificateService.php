<?php

namespace App\Services\Certificates;

use App\Models\CourseBooking;
use App\Models\CourseCertificate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CertificateService
{
    /**
     * Completed booking ka certificate (pehle se ho to wahi). Har user + course ka ek hi certificate.
     */
    public function issueFor(CourseBooking $booking): ?CourseCertificate
    {
        // Sirf paid (ya free course ki) booking: bina payment complete mark hui booking ka certificate nahi
        if ($booking->course_status !== 'completed' || $booking->payment_status !== 'paid') {
            return null;
        }

        $booking->loadMissing('user', 'course');
        if (!$booking->user || !$booking->course) {
            return null;
        }

        $certificate = DB::transaction(function () use ($booking) {
            $existing = CourseCertificate::where('user_id', $booking->user_id)
                ->where('course_id', $booking->course_id)->lockForUpdate()->first();
            if ($existing) {
                return $existing;
            }

            $certificate = CourseCertificate::create([
                'user_id'           => $booking->user_id,
                'course_id'         => $booking->course_id,
                'course_booking_id' => $booking->id,
                'recipient_name'    => $this->displayName($booking->user->name),
                'course_name'       => trim($booking->course->name),
                'issued_at'         => now(),
            ]);
            // CCA-2026-0001: saal (learner ke timezone mein) + id (id unique hai, is liye number bhi)
            $certificate->setRelation('user', $booking->user);
            $certificate->update(['certificate_no' => sprintf('CCA-%s-%04d', $this->localIssuedAt($certificate)->format('Y'), $certificate->id)]);

            return $certificate;
        });

        return $this->ensurePdf($certificate);
    }

    /** PDF bana do agar nahi hai (ya file gum ho gayi ho). */
    public function ensurePdf(CourseCertificate $certificate, bool $force = false): CourseCertificate
    {
        $disk = Storage::disk('public');
        if (!$force && $certificate->file_path && $disk->exists($certificate->file_path)) {
            return $certificate;
        }

        $pdf = CertificatePdf::render(
            $certificate->recipient_name,
            $certificate->course_name,
            $certificate->certificate_no,
            $this->localIssuedAt($certificate)->format('M d, Y'),
        );

        // Random naam: link andaza laga kar doosre ka certificate nahi khul sakta
        $path = 'certificates/' . Str::random(40) . '.pdf';
        $disk->put($path, $pdf);

        if ($certificate->file_path && $certificate->file_path !== $path) {
            $disk->delete($certificate->file_path);
        }
        $certificate->update(['file_path' => $path]);

        return $certificate;
    }

    /** issued_at DB mein UTC hai; certificate par learner ke apne timezone ki date (na pata ho to UTC) */
    public function localIssuedAt(CourseCertificate $certificate): \Carbon\CarbonInterface
    {
        return $certificate->issued_at->copy()->setTimezone($certificate->user?->timezone ?: 'UTC');
    }

    /** "huzaifa khan" → "Huzaifa Khan"; jo naam pehle se capital mein hai (McDonald) usay nahi chherte. */
    private function displayName(string $name): string
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name));

        return mb_strtolower($name) === $name ? mb_convert_case($name, MB_CASE_TITLE) : $name;
    }
}
