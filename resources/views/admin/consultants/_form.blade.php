{{-- Shared create/edit consultant form. Expects $consultant, $specializations, $selectedSpecs, $availability, $timezones, $durations --}}
@php
    $days = \App\Models\ConsultantAvailability::DAYS;
    $isEdit = $consultant->exists;
@endphp

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3"
     x-data="{
        preview: @js($consultant->photo ? asset($consultant->photo) : null),
        rows: @js($availability),
        addRow(day = 1) { this.rows.push({ day_of_week: day, start_time: '14:00', end_time: '18:00' }); },
        removeRow(i) { this.rows.splice(i, 1); },
        weekdays() { [1,2,3,4,5].forEach(d => this.addRow(d)); },
     }">

    <div class="space-y-6 lg:col-span-2">
        {{-- Profile --}}
        <div class="card">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Profile</h3>
                    <p class="card-subtitle">Shown on the app's Consultation Profile screen.</p>
                </div>
            </div>
            <div class="card-body space-y-5">
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <x-field label="Full name" for="name" required>
                        <input type="text" name="name" id="name" value="{{ old('name', $consultant->name) }}" required maxlength="191"
                               placeholder="e.g. Alex Johnson" class="form-input @error('name') is-invalid @enderror">
                    </x-field>
                    <x-field label="Title" for="title" hint="e.g. Professional Crypto Trader">
                        <input type="text" name="title" id="title" value="{{ old('title', $consultant->title) }}" maxlength="191"
                               class="form-input @error('title') is-invalid @enderror">
                    </x-field>
                </div>

                <x-field label="About" for="about">
                    <textarea name="about" id="about" rows="4" placeholder="Experience, background, what users get from a session…"
                              class="form-textarea @error('about') is-invalid @enderror">{{ old('about', $consultant->about) }}</textarea>
                </x-field>

                <x-field label="Expertise" for="expertise" hint="Comma separated, e.g. Trading, Technical Analysis, Risk Management">
                    <input type="text" name="expertise" id="expertise" value="{{ old('expertise', implode(', ', $consultant->expertise ?? [])) }}"
                           class="form-input @error('expertise') is-invalid @enderror">
                </x-field>

                <x-field label="Photo" name="photo">
                    <div class="flex items-center gap-5">
                        <div class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-full bg-slate-100 ring-1 ring-slate-200 dark:bg-slate-900/40 dark:ring-slate-700">
                            <template x-if="preview"><img :src="preview" alt="" class="h-full w-full object-cover"></template>
                            <x-icon name="user" class="h-8 w-8 text-slate-400" x-show="!preview" />
                        </div>
                        <div class="flex-1">
                            <input type="file" name="photo" id="photo" accept="image/*" class="form-file"
                                   @change="const f = $event.target.files[0]; if (f) preview = URL.createObjectURL(f)">
                            <p class="form-hint">PNG, JPG or WEBP up to 4MB.</p>
                            @if ($isEdit && $consultant->photo)
                                <label class="mt-2 inline-flex items-center gap-2 text-xs text-slate-500">
                                    <input type="checkbox" name="remove_photo" value="1" class="form-checkbox"> Remove current photo
                                </label>
                            @endif
                        </div>
                    </div>
                </x-field>
            </div>
        </div>

        {{-- Weekly availability --}}
        <div class="card">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Weekly availability</h3>
                    <p class="card-subtitle">Bookable slots are generated from these windows in the consultant's timezone.</p>
                </div>
                <div class="flex gap-2">
                    <button type="button" class="btn btn-secondary btn-sm" @click="weekdays()" x-show="rows.length === 0">Mon–Fri 2–6 PM</button>
                    <button type="button" class="btn btn-secondary btn-sm" @click="addRow()"><x-icon name="plus" class="h-4 w-4" /> Add window</button>
                </div>
            </div>
            <div class="card-body space-y-3">
                <template x-if="rows.length === 0">
                    <p class="rounded-xl border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500 dark:border-slate-600">
                        No availability yet. Users can't book this consultant until you add at least one window.
                    </p>
                </template>

                <template x-for="(row, i) in rows" :key="i">
                    <div class="grid grid-cols-12 items-start gap-3">
                        <div class="col-span-12 sm:col-span-4">
                            <select :name="`availability[${i}][day_of_week]`" x-model.number="row.day_of_week" class="form-select">
                                @foreach ($days as $num => $day)
                                    <option value="{{ $num }}">{{ $day }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-span-5 sm:col-span-3">
                            <input type="time" :name="`availability[${i}][start_time]`" x-model="row.start_time" class="form-input" required>
                        </div>
                        <div class="col-span-5 sm:col-span-3">
                            <input type="time" :name="`availability[${i}][end_time]`" x-model="row.end_time" class="form-input" required>
                        </div>
                        <div class="col-span-2 flex justify-end sm:col-span-2">
                            <button type="button" class="icon-btn icon-btn-danger mt-1.5" @click="removeRow(i)" title="Remove">
                                <x-icon name="trash" class="h-[18px] w-[18px]" />
                            </button>
                        </div>
                    </div>
                </template>

                @php
                    $availabilityErrors = collect($errors->getMessages())->filter(fn ($m, $k) => str_starts_with($k, 'availability'));
                @endphp
                @if ($availabilityErrors->isNotEmpty())
                    <div class="space-y-1">
                        @foreach ($availabilityErrors as $key => $messages)
                            @php preg_match('/availability\.(\d+)\./', $key, $m); @endphp
                            <p class="form-error">{{ isset($m[1]) ? 'Row ' . ($m[1] + 1) . ': ' : '' }}{{ $messages[0] }}</p>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="space-y-6">
        {{-- Session --}}
        <div class="card">
            <div class="card-header"><h3 class="card-title">Session</h3></div>
            <div class="card-body space-y-5">
                <x-field label="Session title" for="session_title" required>
                    <input type="text" name="session_title" id="session_title" value="{{ old('session_title', $consultant->session_title) }}" required maxlength="191"
                           class="form-input @error('session_title') is-invalid @enderror">
                </x-field>
                <div class="grid grid-cols-2 gap-4">
                    <x-field label="Hourly rate ($)" for="hourly_rate" required>
                        <input type="number" step="0.01" min="0" name="hourly_rate" id="hourly_rate" value="{{ old('hourly_rate', $consultant->hourly_rate) }}" required
                               class="form-input @error('hourly_rate') is-invalid @enderror">
                    </x-field>
                    <x-field label="Duration" for="session_duration" required>
                        <select name="session_duration" id="session_duration" class="form-select @error('session_duration') is-invalid @enderror">
                            @foreach ($durations as $d)
                                <option value="{{ $d }}" @selected((int) old('session_duration', $consultant->session_duration) === $d)>{{ $d }} min</option>
                            @endforeach
                        </select>
                    </x-field>
                </div>

                <x-field label="Timezone" for="timezone" required hint="Availability windows are in this timezone.">
                    <select name="timezone" id="timezone" class="form-select @error('timezone') is-invalid @enderror">
                        @foreach ($timezones as $tz)
                            <option value="{{ $tz }}" @selected(old('timezone', $consultant->timezone ?: 'UTC') === $tz)>{{ $tz }}</option>
                        @endforeach
                    </select>
                </x-field>
                <div class="grid grid-cols-2 gap-4">
                    <x-field label="Min notice (hours)" for="min_notice_hours" required>
                        <input type="number" min="0" name="min_notice_hours" id="min_notice_hours" value="{{ old('min_notice_hours', $consultant->min_notice_hours) }}" required
                               class="form-input @error('min_notice_hours') is-invalid @enderror">
                    </x-field>
                    <x-field label="Book ahead (days)" for="max_advance_days" required>
                        <input type="number" min="1" name="max_advance_days" id="max_advance_days" value="{{ old('max_advance_days', $consultant->max_advance_days) }}" required
                               class="form-input @error('max_advance_days') is-invalid @enderror">
                    </x-field>
                </div>
            </div>
        </div>

        {{-- Specializations --}}
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Specializations</h3>
                <a href="{{ route('admin.specializations.create') }}" class="link text-xs">+ New</a>
            </div>
            <div class="card-body space-y-2">
                @forelse ($specializations as $spec)
                    <label class="flex items-center gap-3 text-sm">
                        <input type="checkbox" name="specializations[]" value="{{ $spec->id }}" class="form-checkbox" @checked(in_array($spec->id, $selectedSpecs, true))>
                        <span class="text-slate-700 dark:text-slate-300">{{ $spec->name }}</span>
                        @unless ($spec->status)<span class="badge badge-gray">Inactive</span>@endunless
                    </label>
                @empty
                    <p class="text-sm text-slate-500">No specializations yet.</p>
                @endforelse
                @error('specializations')<p class="form-error">{{ $message }}</p>@enderror
            </div>
        </div>

        {{-- Visibility --}}
        <div class="card card-body space-y-3">
            @foreach ([['status', 'Active', 'Inactive consultants are hidden in the app.', $isEdit ? $consultant->status : true],
                       ['is_featured', 'Featured', 'Shown at the top of the consultation screen.', $consultant->is_featured]] as [$field, $label, $hint, $value])
                <label class="flex cursor-pointer items-center justify-between gap-4 rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                    <span>
                        <span class="block text-sm font-medium text-slate-900 dark:text-white">{{ $label }}</span>
                        <span class="block text-xs text-slate-500">{{ $hint }}</span>
                    </span>
                    <input type="checkbox" name="{{ $field }}" value="1" class="peer sr-only" @checked(old($field, $value))>
                    <span class="relative h-6 w-11 shrink-0 rounded-full bg-slate-200 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-brand-600 peer-checked:after:translate-x-5 dark:bg-slate-600"></span>
                </label>
            @endforeach
        </div>

        <div class="flex items-center justify-end gap-3">
            <a href="{{ $isEdit ? route('admin.consultants.show', $consultant) : route('admin.consultants.index') }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><x-icon name="check-circle" class="h-4 w-4" /> {{ $isEdit ? 'Save changes' : 'Create consultant' }}</button>
        </div>
    </div>
</div>
