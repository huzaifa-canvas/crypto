<x-app-layout title="Consultations" subtitle="1-on-1 sessions booked by users from the app.">
    <x-slot name="actions">
        <a href="{{ route('admin.consultants.index') }}" class="btn btn-secondary"><x-icon name="users" class="h-4 w-4" /> Consultants</a>
    </x-slot>

    @php
        $filtersActive = request()->hasAny(['search', 'payment_status', 'consultant', 'from', 'to', 'upcoming']);
        $tabs = [
            ['All', $counts['all'] ?? 0, null],
            ['Confirmed', $counts['confirmed'] ?? 0, 'confirmed'],
            ['Completed', $counts['completed'] ?? 0, 'completed'],
            ['Pending', $counts['pending'] ?? 0, 'pending'],
            ['Cancelled', $counts['cancelled'] ?? 0, 'cancelled'],
        ];
    @endphp

    <div class="mb-4 flex gap-1 overflow-x-auto border-b border-slate-200 dark:border-slate-800">
        @foreach ($tabs as [$label, $count, $value])
            @php $active = request('status') === $value; @endphp
            <a href="{{ route('admin.consultations.index', array_filter(array_merge(request()->except('page', 'status'), ['status' => $value]))) }}"
               class="-mb-px flex items-center gap-2 whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium transition
                      {{ $active ? 'border-brand-600 text-brand-700 dark:text-brand-300' : 'border-transparent text-slate-500 hover:text-slate-800 dark:hover:text-slate-200' }}">
                {{ $label }}
                <span class="rounded-full px-2 py-0.5 text-xs {{ $active ? 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' }}">{{ $count }}</span>
            </a>
        @endforeach
    </div>

    <div class="card overflow-hidden" x-data="{ more: {{ request()->hasAny(['from', 'to', 'consultant', 'payment_status']) ? 'true' : 'false' }} }">
        <form method="GET" class="space-y-3 border-b border-slate-100 p-4 dark:border-slate-700/60">
            @if (request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            <div class="flex flex-col gap-3 md:flex-row md:items-center">
                <div class="relative flex-1">
                    <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Search reference, user name or email…" class="form-input pl-10">
                </div>
                <label class="flex items-center gap-2 whitespace-nowrap text-sm text-slate-600 dark:text-slate-300">
                    <input type="checkbox" name="upcoming" value="1" class="form-checkbox" @checked(request()->boolean('upcoming')) onchange="this.form.submit()">
                    Upcoming first
                </label>
                <div class="flex gap-2">
                    <button type="button" @click="more = !more" class="btn btn-secondary"><x-icon name="funnel" class="h-4 w-4" /> More</button>
                    <button type="submit" class="btn btn-primary">Apply</button>
                    @if ($filtersActive || request('status'))
                        <a href="{{ route('admin.consultations.index') }}" class="btn btn-ghost">Reset</a>
                    @endif
                </div>
            </div>
            <div x-show="more" x-cloak x-transition class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                <div>
                    <label class="form-label">Consultant</label>
                    <select name="consultant" class="form-select">
                        <option value="">All consultants</option>
                        @foreach ($consultants as $c)
                            <option value="{{ $c->id }}" @selected(request('consultant') == $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Payment</label>
                    <select name="payment_status" class="form-select">
                        <option value="">Any payment</option>
                        @foreach (\App\Models\ConsultationBooking::PAYMENT_STATUSES as $ps)
                            <option value="{{ $ps }}" @selected(request('payment_status') === $ps)>{{ ucwords(str_replace('_', ' ', $ps)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Session from</label>
                    <input type="date" name="from" value="{{ request('from') }}" class="form-input">
                </div>
                <div>
                    <label class="form-label">Session to</label>
                    <input type="date" name="to" value="{{ request('to') }}" class="form-input">
                </div>
            </div>
        </form>

        @if ($bookings->isNotEmpty())
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>User</th>
                            <th>Consultant</th>
                            <th>Session (UTC)</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Payment</th>
                            <th class="text-right"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($bookings as $b)
                            <tr>
                                <td><a href="{{ route('admin.consultations.show', $b) }}" class="link">{{ $b->reference }}</a></td>
                                <td>
                                    @if ($b->user)
                                        <span class="block font-medium text-slate-900 dark:text-white">{{ trim($b->user->first_name . ' ' . $b->user->last_name) }}</span>
                                        <span class="block text-xs text-slate-500">{{ $b->user->email }}</span>
                                    @else
                                        <span class="text-slate-400">Deleted user</span>
                                    @endif
                                </td>
                                <td>{{ $b->consultant->name ?? '—' }}</td>
                                <td>
                                    <span class="block">{{ $b->starts_at->format('M d, Y') }}</span>
                                    <span class="block text-xs text-slate-500">{{ $b->starts_at->format('g:i A') }} · {{ $b->duration_minutes }} min</span>
                                </td>
                                <td class="font-semibold text-slate-900 dark:text-white">${{ number_format((float) $b->amount, 2) }}</td>
                                <td>@include('admin.consultations._status', ['value' => $b->status])</td>
                                <td>@include('admin.consultations._status', ['value' => $b->payment_status])</td>
                                <td class="text-right">
                                    <a href="{{ route('admin.consultations.show', $b) }}" class="icon-btn" title="View"><x-icon name="eye" class="h-[18px] w-[18px]" /></a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($bookings->hasPages())
                <div class="border-t border-slate-100 p-4 dark:border-slate-700/60">{{ $bookings->links() }}</div>
            @endif
        @else
            <x-empty-state icon="calendar" :title="$filtersActive || request('status') ? 'No bookings match your filters' : 'No consultation bookings yet'"
                           description="Bookings appear here when users book a session from the app." />
        @endif
    </div>
</x-app-layout>
