{{-- Session flash messages (success / error) shown at the top of every app page --}}
@foreach (['success' => 'emerald', 'error' => 'rose'] as $type => $color)
    @if (session($type))
        <div x-data="{ show: true }" x-show="show" x-transition.opacity x-init="setTimeout(() => show = false, 5000)"
             class="mb-6 flex items-start gap-3 rounded-xl border px-4 py-3 text-sm
                    {{ $color === 'emerald'
                        ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300'
                        : 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300' }}">
            <x-icon :name="$type === 'success' ? 'check-circle' : 'exclamation-circle'" class="h-5 w-5 shrink-0" />
            <p class="flex-1 font-medium">{{ session($type) }}</p>
            <button type="button" @click="show = false" class="opacity-60 hover:opacity-100" aria-label="Dismiss">
                <x-icon name="x" class="h-4 w-4" />
            </button>
        </div>
    @endif
@endforeach

@if ($errors->any() && ! ($hideErrors ?? false))
    <div class="mb-6 flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
        <x-icon name="exclamation-circle" class="h-5 w-5 shrink-0" />
        <div>
            <p class="font-semibold">Please fix the highlighted fields and try again.</p>
        </div>
    </div>
@endif
