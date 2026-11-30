{{-- Payment status, course status & progress fields shared by create/edit. Expects optional $booking --}}
@php $booking = $booking ?? null; @endphp

<div class="space-y-5" x-data="{ progress: {{ (int) old('progress', $booking?->progress ?? 0) }}, status: @js(old('course_status', $booking?->course_status ?? 'not_started')) }"
     x-init="$watch('status', v => { if (v === 'completed') progress = 100; if (v === 'not_started') progress = 0; })">

    <x-field label="Payment status" name="payment_status" required>
        <div class="grid grid-cols-3 gap-2">
            @foreach (['pending' => ['Pending', 'clock', 'peer-checked:border-amber-400 peer-checked:bg-amber-50 peer-checked:text-amber-700 dark:peer-checked:bg-amber-500/10 dark:peer-checked:text-amber-300'],
                       'paid' => ['Paid', 'check-circle', 'peer-checked:border-emerald-400 peer-checked:bg-emerald-50 peer-checked:text-emerald-700 dark:peer-checked:bg-emerald-500/10 dark:peer-checked:text-emerald-300'],
                       'cancelled' => ['Cancelled', 'x', 'peer-checked:border-rose-400 peer-checked:bg-rose-50 peer-checked:text-rose-700 dark:peer-checked:bg-rose-500/10 dark:peer-checked:text-rose-300']] as $value => [$label, $icon, $checked])
                <label class="cursor-pointer">
                    <input type="radio" name="payment_status" value="{{ $value }}" class="peer sr-only"
                           @checked(old('payment_status', $booking?->payment_status ?? 'pending') === $value)>
                    <span class="flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50 dark:border-slate-600 dark:text-slate-300 dark:hover:bg-slate-700/40 {{ $checked }}">
                        <x-icon :name="$icon" class="h-4 w-4" /> {{ $label }}
                    </span>
                </label>
            @endforeach
        </div>
    </x-field>

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-field label="Course status" for="course_status" required>
            <select name="course_status" id="course_status" x-model="status" class="form-select @error('course_status') is-invalid @enderror">
                <option value="not_started">Not started</option>
                <option value="in_progress">In progress</option>
                <option value="completed">Completed</option>
            </select>
        </x-field>

        <x-field label="Progress" for="progress" name="progress">
            <div class="flex items-center gap-3">
                <input type="range" min="0" max="100" step="5" x-model.number="progress" class="h-2 flex-1 cursor-pointer accent-brand-600">
                <div class="relative w-24">
                    <input type="number" name="progress" id="progress" min="0" max="100" x-model.number="progress"
                           class="form-input pr-8 text-right @error('progress') is-invalid @enderror">
                    <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-sm text-slate-400">%</span>
                </div>
            </div>
        </x-field>
    </div>
</div>
