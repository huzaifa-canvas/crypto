<x-app-layout title="Payments" subtitle="Every transaction recorded through the payment gateway.">

    <div class="mb-6 grid grid-cols-1 gap-5 sm:grid-cols-3">
        <x-stat-card label="Total revenue" :value="'$' . number_format($totals['revenue'], 2)" icon="currency" color="emerald" />
        <x-stat-card label="Successful payments" :value="number_format($totals['successful'])" icon="check-circle" color="brand" />
        <x-stat-card label="Pending / failed" :value="number_format($totals['other'])" icon="clock" color="amber" />
    </div>

    <div class="card overflow-hidden">
        <form method="GET" class="flex flex-col gap-3 border-b border-slate-100 p-4 dark:border-slate-700/60 md:flex-row md:items-center">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Search customer or charge ID…" class="form-input pl-10">
            </div>
            <select name="status" class="form-select md:w-48" onchange="this.form.submit()">
                <option value="">All statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucwords(str_replace('_', ' ', $status)) }}</option>
                @endforeach
            </select>
            <div class="flex gap-2">
                <button type="submit" class="btn btn-secondary"><x-icon name="funnel" class="h-4 w-4" /> Filter</button>
                @if (request()->hasAny(['search', 'status']))
                    <a href="{{ route('payments.index') }}" class="btn btn-ghost">Reset</a>
                @endif
            </div>
        </form>

        @if ($payments->isNotEmpty())
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Course / Booking</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Charge ID</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($payments as $payment)
                            <tr>
                                <td><a href="{{ route('payments.show', $payment) }}" class="font-mono text-xs link">#{{ $payment->id }}</a></td>
                                <td>
                                    @if ($payment->user)
                                        <div class="flex items-center gap-3">
                                            <span class="avatar h-8 w-8 text-xs">{{ $payment->user->initials }}</span>
                                            <div class="min-w-0">
                                                <p class="max-w-[12rem] truncate font-medium text-slate-900 dark:text-white">{{ $payment->user->name }}</p>
                                                <p class="max-w-[12rem] truncate text-xs text-slate-500">{{ $payment->user->email }}</p>
                                            </div>
                                        </div>
                                    @else
                                        <span class="text-slate-400">Unknown</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($payment->booking)
                                        <a href="{{ route('bookings.show', $payment->booking) }}" class="block max-w-[14rem] truncate font-medium text-slate-700 hover:text-brand-600 dark:text-slate-200">
                                            {{ $payment->booking->course->name ?? 'Course' }}
                                        </a>
                                        <span class="text-xs text-slate-500">Booking #{{ $payment->course_booking_id }}</span>
                                    @else
                                        <span class="text-slate-400">#{{ $payment->course_booking_id }} (deleted)</span>
                                    @endif
                                </td>
                                <td class="font-semibold text-slate-900 dark:text-white">{{ strtoupper($payment->currency ?? 'usd') }} {{ number_format((float) $payment->amount, 2) }}</td>
                                <td><x-status-badge :status="$payment->status" /></td>
                                <td>{{ $payment->created_at?->format('M d, Y') }}<span class="block text-xs text-slate-400">{{ $payment->created_at?->format('H:i') }}</span></td>
                                <td>
                                    @if ($payment->charge_id)
                                        <code class="rounded-md bg-slate-100 px-2 py-1 text-xs text-slate-600 dark:bg-slate-900/60 dark:text-slate-300">{{ Str::limit($payment->charge_id, 18) }}</code>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    <a href="{{ route('payments.show', $payment) }}" class="icon-btn" title="View"><x-icon name="eye" class="h-[18px] w-[18px]" /></a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($payments->hasPages())
                <div class="border-t border-slate-100 px-4 py-3 dark:border-slate-700/60">{{ $payments->links() }}</div>
            @endif
        @else
            <x-empty-state icon="credit-card" :title="request()->hasAny(['search', 'status']) ? 'No payments match your filters' : 'No payments yet'"
                           description="Transactions from the mobile app will appear here." />
        @endif
    </div>
</x-app-layout>
