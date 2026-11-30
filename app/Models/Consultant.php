<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Consultant extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 'title', 'about', 'photo', 'expertise', 'hourly_rate', 'session_duration',
        'session_title', 'timezone', 'min_notice_hours', 'max_advance_days',
        'rating', 'reviews_count', 'is_featured', 'status',
    ];

    protected $casts = [
        'expertise'        => 'array',
        'hourly_rate'      => 'decimal:2',
        'session_duration' => 'integer',
        'min_notice_hours' => 'integer',
        'max_advance_days' => 'integer',
        'rating'           => 'float',
        'reviews_count'    => 'integer',
        'is_featured'      => 'boolean',
        'status'           => 'boolean',
    ];

    public function specializations()
    {
        return $this->belongsToMany(ConsultationSpecialization::class, 'consultant_specialization', 'consultant_id', 'specialization_id');
    }

    public function availabilities()
    {
        return $this->hasMany(ConsultantAvailability::class)->orderBy('day_of_week')->orderBy('start_time');
    }

    public function bookings()
    {
        return $this->hasMany(ConsultationBooking::class);
    }

    public function reviews()
    {
        return $this->hasMany(ConsultantReview::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    /** Ek session ki qeemat: hourly rate × duration. */
    public function sessionPrice(): float
    {
        return round((float) $this->hourly_rate * $this->session_duration / 60, 2);
    }

    public function recalculateRating(): void
    {
        $this->forceFill([
            'rating'        => round((float) $this->reviews()->avg('rating'), 2),
            'reviews_count' => $this->reviews()->count(),
        ])->save();
    }

    /**
     * Ek din ke slots, viewer ke timezone ke hisaab se.
     * "2026-12-05" + "Asia/Karachi" → us din (Karachi time) mein shuru hone wale saare slots.
     *
     * @return array<int, array{starts_at: CarbonImmutable, ends_at: CarbonImmutable, available: bool}>
     */
    public function slotsForDate(string $date, string $viewerTz = 'UTC'): array
    {
        $dayStart = CarbonImmutable::parse($date, $viewerTz)->startOfDay()->utc();
        $dayEnd = $dayStart->addDay();

        $slots = $this->generateSlots($dayStart, $dayEnd);
        $booked = $this->blockedRanges($dayStart, $dayEnd);

        $earliest = CarbonImmutable::now('UTC')->addHours($this->min_notice_hours);
        $latest = CarbonImmutable::now('UTC')->addDays($this->max_advance_days);

        return array_map(function (array $slot) use ($booked, $earliest, $latest) {
            $free = $slot['starts_at']->gte($earliest) && $slot['starts_at']->lte($latest);

            foreach ($booked as [$bStart, $bEnd]) {
                if ($free && $slot['starts_at']->lt($bEnd) && $slot['ends_at']->gt($bStart)) {
                    $free = false;
                }
            }

            return $slot + ['available' => $free];
        }, $slots);
    }

    /** Kya ye exact waqt bookable hai? (Booking se pehle check) */
    public function isSlotAvailable(CarbonImmutable $startsAtUtc): bool
    {
        foreach ($this->slotsForDate($startsAtUtc->format('Y-m-d'), 'UTC') as $slot) {
            if ($slot['starts_at']->equalTo($startsAtUtc)) {
                return $slot['available'];
            }
        }

        return false;
    }

    /** Mahine ki woh dates (viewer timezone) jin mein kam az kam ek slot khali hai. */
    public function availableDatesInMonth(string $month, string $viewerTz = 'UTC'): array
    {
        $start = CarbonImmutable::parse($month . '-01', $viewerTz);
        $dates = [];

        foreach (CarbonPeriod::create($start, $start->endOfMonth()) as $day) {
            $d = $day->format('Y-m-d');
            foreach ($this->slotsForDate($d, $viewerTz) as $slot) {
                if ($slot['available']) {
                    $dates[] = $d;
                    break;
                }
            }
        }

        return $dates;
    }

    /** Weekly schedule se [from, to) UTC range ke saare slots banao. */
    private function generateSlots(CarbonImmutable $fromUtc, CarbonImmutable $toUtc): array
    {
        $tz = $this->timezone ?: 'UTC';
        $duration = max(15, $this->session_duration);
        $windows = $this->availabilities->groupBy('day_of_week');
        $slots = [];

        // Consultant ke local dates jo is range ko cover karti hain (timezone difference ki wajah se ±1 din)
        $localDay = $fromUtc->setTimezone($tz)->startOfDay()->subDay();
        $lastLocalDay = $toUtc->setTimezone($tz)->startOfDay()->addDay();

        for (; $localDay->lte($lastLocalDay); $localDay = $localDay->addDay()) {
            foreach ($windows->get($localDay->dayOfWeek, []) as $window) {
                $cursor = CarbonImmutable::parse($localDay->format('Y-m-d') . ' ' . $window->start_time, $tz);
                $windowEnd = CarbonImmutable::parse($localDay->format('Y-m-d') . ' ' . $window->end_time, $tz);

                while ($cursor->addMinutes($duration)->lte($windowEnd)) {
                    $startUtc = $cursor->utc();
                    if ($startUtc->gte($fromUtc) && $startUtc->lt($toUtc)) {
                        $slots[$startUtc->timestamp] = [
                            'starts_at' => $startUtc,
                            'ends_at'   => $startUtc->addMinutes($duration),
                        ];
                    }
                    $cursor = $cursor->addMinutes($duration);
                }
            }
        }

        ksort($slots);

        return array_values($slots);
    }

    /** Is range mein pehle se booked waqt. */
    private function blockedRanges(CarbonImmutable $fromUtc, CarbonImmutable $toUtc): array
    {
        return ConsultationBooking::where('consultant_id', $this->id)
            ->blocking()
            ->where('starts_at', '<', $toUtc->addHours(24))
            ->where('ends_at', '>', $fromUtc->subHours(24))
            ->get(['starts_at', 'ends_at'])
            ->map(fn ($b) => [
                CarbonImmutable::parse($b->getRawOriginal('starts_at'), 'UTC'),
                CarbonImmutable::parse($b->getRawOriginal('ends_at'), 'UTC'),
            ])
            ->all();
    }
}
