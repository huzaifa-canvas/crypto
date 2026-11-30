<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Consultant;
use App\Models\ConsultationBooking;
use App\Models\ConsultationSpecialization;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ConsultantController extends Controller
{
    public const DURATIONS = [30, 45, 60, 90, 120];

    public function index(Request $request)
    {
        $consultants = Consultant::with('specializations:id,name')
            ->withCount(['bookings as upcoming_bookings_count' => fn ($q) => $q->upcoming()])
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->search . '%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('title', 'like', $term));
            })
            ->when($request->status === 'active', fn ($q) => $q->where('status', true))
            ->when($request->status === 'inactive', fn ($q) => $q->where('status', false))
            ->when($request->status === 'featured', fn ($q) => $q->where('is_featured', true))
            ->orderByDesc('is_featured')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.consultants.index', compact('consultants'));
    }

    public function create()
    {
        return view('admin.consultants.create', $this->formData(new Consultant([
            'session_duration' => 60,
            'session_title'    => '1-on-1 Consultation',
            'timezone'         => 'UTC',
            'min_notice_hours' => 2,
            'max_advance_days' => 60,
            'status'           => true,
        ])));
    }

    public function store(Request $request)
    {
        [$data, $availability, $specializations] = $this->validated($request);

        if ($request->hasFile('photo')) {
            $data['photo'] = $this->uploadPhoto($request->file('photo'));
        }

        DB::transaction(function () use ($data, $availability, $specializations) {
            $consultant = Consultant::create($data);
            $consultant->specializations()->sync($specializations);
            $consultant->availabilities()->createMany($availability);
        });

        return redirect()->route('admin.consultants.index')->with('success', 'Consultant created successfully.');
    }

    public function show(Consultant $consultant)
    {
        $consultant->load(['specializations', 'availabilities']);

        $upcoming = $consultant->bookings()->with('user')
            ->whereIn('status', [ConsultationBooking::STATUS_CONFIRMED, ConsultationBooking::STATUS_PENDING])
            ->where('ends_at', '>', now())
            ->orderBy('starts_at')
            ->limit(10)
            ->get();

        $recent = $consultant->bookings()->with('user')
            ->where(fn ($q) => $q->where('ends_at', '<=', now())->orWhere('status', ConsultationBooking::STATUS_CANCELLED))
            ->orderByDesc('starts_at')
            ->limit(10)
            ->get();

        $reviews = $consultant->reviews()->with('user')->latest()->limit(10)->get();

        $stats = [
            'completed' => $consultant->bookings()->where('status', ConsultationBooking::STATUS_COMPLETED)->count(),
            'upcoming'  => $consultant->bookings()->upcoming()->count(),
            'revenue'   => (float) $consultant->bookings()->where('payment_status', 'paid')->sum('amount'),
        ];

        return view('admin.consultants.show', compact('consultant', 'upcoming', 'recent', 'reviews', 'stats'));
    }

    public function edit(Consultant $consultant)
    {
        $consultant->load(['specializations', 'availabilities']);

        return view('admin.consultants.edit', $this->formData($consultant));
    }

    public function update(Request $request, Consultant $consultant)
    {
        [$data, $availability, $specializations] = $this->validated($request, $consultant);

        if ($request->hasFile('photo')) {
            $this->deletePhoto($consultant->photo);
            $data['photo'] = $this->uploadPhoto($request->file('photo'));
        } elseif ($request->boolean('remove_photo')) {
            $this->deletePhoto($consultant->photo);
            $data['photo'] = null;
        }

        DB::transaction(function () use ($consultant, $data, $availability, $specializations) {
            $consultant->update($data);
            $consultant->specializations()->sync($specializations);
            $consultant->availabilities()->delete();
            $consultant->availabilities()->createMany($availability);
        });

        return redirect()->route('admin.consultants.show', $consultant)->with('success', 'Consultant updated successfully.');
    }

    public function destroy(Consultant $consultant)
    {
        $consultant->delete(); // soft delete: purani bookings ka record rehta hai

        return redirect()->route('admin.consultants.index')->with('success', 'Consultant deleted successfully.');
    }

    private function formData(Consultant $consultant): array
    {
        $availability = old('availability', $consultant->exists
            ? $consultant->availabilities->map(fn ($a) => [
                'day_of_week' => $a->day_of_week,
                'start_time'  => substr($a->start_time, 0, 5),
                'end_time'    => substr($a->end_time, 0, 5),
            ])->values()->all()
            : []);

        return [
            'consultant'      => $consultant,
            'specializations' => ConsultationSpecialization::orderBy('sort_order')->orderBy('name')->get(),
            'selectedSpecs'   => array_map('intval', old('specializations', $consultant->exists ? $consultant->specializations->pluck('id')->all() : [])),
            'availability'    => array_values($availability),
            'timezones'       => timezone_identifiers_list(),
            'durations'       => self::DURATIONS,
        ];
    }

    /** @return array{0: array, 1: array, 2: array} */
    private function validated(Request $request, ?Consultant $consultant = null): array
    {
        $data = $request->validate([
            'name'                        => 'required|string|max:191',
            'title'                       => 'nullable|string|max:191',
            'about'                       => 'nullable|string|max:5000',
            'photo'                       => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:4096',
            'expertise'                   => 'nullable|string|max:1000',
            // Ek session ki qeemat (rate × duration) in-app purchase price step ($5) ka multiple ho
            'hourly_rate'                 => ['required', 'numeric', 'min:0', 'max:99999', function ($attr, $value, $fail) use ($request) {
                $sessionPrice = round((float) $value * (int) $request->input('session_duration', 60) / 60, 2);
                if (!\App\Services\Payments\PriceTiers::isValidPrice($sessionPrice)) {
                    $fail(sprintf('One session costs $%s. It must be 0 (free) or a multiple of $%d up to $%d (in-app purchase price steps).',
                        number_format($sessionPrice, 2), \App\Services\Payments\PriceTiers::step(), \App\Services\Payments\PriceTiers::max()));
                }
            }],
            'session_duration'            => ['required', 'integer', Rule::in(self::DURATIONS)],
            'session_title'               => 'required|string|max:191',
            'timezone'                    => ['required', Rule::in(timezone_identifiers_list())],
            'min_notice_hours'            => 'required|integer|min:0|max:720',
            'max_advance_days'            => 'required|integer|min:1|max:365',
            'specializations'             => 'nullable|array',
            'specializations.*'           => 'integer|exists:consultation_specializations,id',
            'availability'                => 'nullable|array|max:50',
            'availability.*.day_of_week'  => 'required|integer|between:0,6',
            'availability.*.start_time'   => 'required|date_format:H:i',
            'availability.*.end_time'     => 'required|date_format:H:i',
        ], [
            'availability.*.start_time.date_format' => 'Use HH:MM format.',
            'availability.*.end_time.date_format'   => 'Use HH:MM format.',
        ]);

        $availability = $this->validateAvailability($data['availability'] ?? [], (int) $data['session_duration']);
        $specializations = $data['specializations'] ?? [];

        $expertise = collect(explode(',', (string) ($data['expertise'] ?? '')))
            ->map(fn ($t) => trim($t))
            ->filter()
            ->unique(fn ($t) => Str::lower($t))
            ->values()
            ->all();

        $fields = collect($data)->only([
            'name', 'title', 'about', 'hourly_rate', 'session_duration', 'session_title',
            'timezone', 'min_notice_hours', 'max_advance_days',
        ])->all();

        $fields['expertise'] = $expertise;
        $fields['is_featured'] = $request->boolean('is_featured');
        $fields['status'] = $request->boolean('status');

        return [$fields, $availability, $specializations];
    }

    /** end > start, kam az kam ek session fit ho, aur ek din mein rows overlap na karein. */
    private function validateAvailability(array $rows, int $duration): array
    {
        $errors = [];
        $clean = [];

        foreach (array_values($rows) as $i => $row) {
            $start = $row['start_time'];
            $end = $row['end_time'];

            if ($end <= $start) {
                $errors["availability.$i.end_time"] = 'End time must be after start time.';
                continue;
            }

            [$sh, $sm] = array_map('intval', explode(':', $start));
            [$eh, $em] = array_map('intval', explode(':', $end));
            if (($eh * 60 + $em) - ($sh * 60 + $sm) < $duration) {
                $errors["availability.$i.end_time"] = "Window must be at least {$duration} minutes (one session).";
                continue;
            }

            $clean[] = ['_i' => $i, 'day_of_week' => (int) $row['day_of_week'], 'start_time' => $start, 'end_time' => $end];
        }

        foreach (collect($clean)->groupBy('day_of_week') as $dayRows) {
            $sorted = $dayRows->sortBy('start_time')->values();
            for ($k = 1; $k < $sorted->count(); $k++) {
                if ($sorted[$k]['start_time'] < $sorted[$k - 1]['end_time']) {
                    $errors['availability.' . $sorted[$k]['_i'] . '.start_time'] = 'Overlaps another time window on the same day.';
                }
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return array_map(fn ($r) => [
            'day_of_week' => $r['day_of_week'],
            'start_time'  => $r['start_time'] . ':00',
            'end_time'    => $r['end_time'] . ':00',
        ], $clean);
    }

    private function uploadPhoto(UploadedFile $file): string
    {
        $name = now()->format('YmdHis') . '_' . Str::random(10) . '.' . $file->extension();
        $file->move(public_path('uploads/consultants'), $name);

        return 'uploads/consultants/' . $name;
    }

    private function deletePhoto(?string $path): void
    {
        if ($path && str_starts_with($path, 'uploads/consultants/')) {
            File::delete(public_path($path));
        }
    }
}
