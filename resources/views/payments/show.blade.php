<x-app-layout title="Payment #{{ $payment->id }}" :subtitle="$payment->created_at?->format('M d, Y \a\t H:i')">
    <x-slot name="breadcrumb">
        <a href="{{ route('payments.index') }}" class="hover:text-slate-900 dark:hover:text-white">Payments</a> / #{{ $payment->id }}
    </x-slot>
    <x-slot name="actions">
        <a href="{{ route('payments.index') }}" class="btn btn-secondary"><x-icon name="arrow-left" class="h-4 w-4" /> Back</a>
    </x-slot>

    @php $ok = in_array(strtolower((string) $payment->status), ['paid', 'succeeded']); @endphp

    <div class="mx-auto grid max-w-5xl grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="card overflow-hidden lg:col-span-2">
            <div class="flex flex-col items-center px-6 py-10 text-center {{ $ok ? 'bg-gradient-to-b from-emerald-50 to-white dark:from-emerald-500/10 dark:to-transparent' : 'bg-gradient-to-b from-amber-50 to-white dark:from-amber-500/10 dark:to-transparent' }}">
                <span class="flex h-14 w-14 items-center justify-center rounded-full {{ $ok ? 'bg-emerald-100 text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-400' : 'bg-amber-100 text-amber-600 dark:bg-amber-500/20 dark:text-amber-400' }}">
                    <x-icon :name="$ok ? 'check-circle' : 'clock'" class="h-7 w-7" />
                </span>
                <p class="mt-4 text-4xl font-bold tracking-tight text-slate-900 dark:text-white">
                    {{ strtoupper($payment->currency ?? 'usd') }} {{ number_format((float) $payment->amount, 2) }}
                </p>
                <div class="mt-3"><x-status-badge :status="$payment->status" /></div>
            </div>
            <dl class="divide-y divide-slate-100 px-6 dark:divide-slate-700/60">
                <div class="dl-row"><dt>Transaction ID</dt><dd>#{{ $payment->id }}</dd></div>
                <div class="dl-row"><dt>Charge ID</dt><dd><code class="text-xs">{{ $payment->charge_id ?: '—' }}</code></dd></div>
                <div class="dl-row"><dt>Currency</dt><dd>{{ strtoupper($payment->currency ?? 'usd') }}</dd></div>
                <div class="dl-row"><dt>Created</dt><dd>{{ $payment->created_at?->format('M d, Y H:i') }}</dd></div>
                <div class="dl-row"><dt>Last updated</dt><dd>{{ $payment->updated_at?->format('M d, Y H:i') }}</dd></div>
            </dl>
        </div>

        <div class="space-y-6">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Customer</h3></div>
                <div class="card-body">
                    @if ($payment->user)
                        <div class="flex items-center gap-3">
                            <span class="avatar h-11 w-11">{{ $payment->user->initials }}</span>
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-slate-900 dark:text-white">{{ $payment->user->name }}</p>
                                <p class="truncate text-sm text-slate-500">{{ $payment->user->email }}</p>
                            </div>
                        </div>
                        <a href="{{ route('users.show', $payment->user) }}" class="btn btn-secondary mt-4 w-full">View profile</a>
                    @else
                        <p class="text-sm text-slate-500">User no longer exists.</p>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title">Booking</h3></div>
                <div class="card-body">
                    @if ($payment->booking)
                        <p class="font-semibold text-slate-900 dark:text-white">{{ $payment->booking->course->name ?? 'Deleted course' }}</p>
                        <p class="text-sm text-slate-500">Booking #{{ $payment->booking->id }}</p>
                        <div class="mt-3 flex gap-2">
                            <x-status-badge :status="$payment->booking->payment_status" />
                            <x-status-badge :status="$payment->booking->course_status ?? 'not_started'" />
                        </div>
                        <a href="{{ route('bookings.show', $payment->booking) }}" class="btn btn-secondary mt-4 w-full">View booking</a>
                    @else
                        <p class="text-sm text-slate-500">Booking #{{ $payment->course_booking_id }} was deleted.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
