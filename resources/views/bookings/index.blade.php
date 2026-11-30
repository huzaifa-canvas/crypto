<x-app-layout title="Bookings" subtitle="All course enrolments with payment and progress status.">
    <x-slot name="actions">
        <a href="{{ route('bookings.create') }}" class="btn btn-primary">
            <x-icon name="plus" class="h-4 w-4" /> Add booking
        </a>
    </x-slot>

    @php
        $filtersActive = request()->hasAny(['search', 'course_status', 'course', 'from', 'to']);
        $tabs = [
            ['All', $counts['all'] ?? 0, null],
            ['Paid', $counts['paid'] ?? 0, 'paid'],
            ['Pending', $counts['pending'] ?? 0, 'pending'],
            ['Cancelled', $counts['cancelled'] ?? 0, 'cancelled'],
        ];
    @endphp

    {{-- Payment status tabs (keep other filters) --}}
    <div class="mb-4 flex gap-1 overflow-x-auto border-b border-slate-200 dark:border-slate-800">
        @foreach ($tabs as [$label, $count, $value])
            @php $active = request('payment_status') === $value; @endphp
            <a href="{{ route('bookings.index', array_filter(array_merge(request()->except('page', 'payment_status'), ['payment_status' => $value]))) }}"
               class="-mb-px flex items-center gap-2 whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium transition
                      {{ $active ? 'border-brand-600 text-brand-700 dark:text-brand-300' : 'border-transparent text-slate-500 hover:text-slate-800 dark:hover:text-slate-200' }}">
                {{ $label }}
                <span class="rounded-full px-2 py-0.5 text-xs {{ $active ? 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' }}">{{ $count }}</span>
            </a>
        @endforeach
    </div>

    <div class="card overflow-hidden" x-data="{ more: {{ request()->hasAny(['from', 'to', 'course']) ? 'true' : 'false' }} }">
        {{-- Filter toolbar --}}
        <form method="GET" class="space-y-3 border-b border-slate-100 p-4 dark:border-slate-700/60">
            @if (request('payment_status'))
                <input type="hidden" name="payment_status" value="{{ request('payment_status') }}">
            @endif
            <div class="flex flex-col gap-3 md:flex-row md:items-center">
                <div class="relative flex-1">
                    <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Search student name, email, course or #ID…" class="form-input pl-10">
                </div>
                <select name="course_status" class="form-select md:w-44" onchange="this.form.submit()">
                    <option value="">Any progress</option>
                    <option value="not_started" @selected(request('course_status') === 'not_started')>Not started</option>
                    <option value="in_progress" @selected(request('course_status') === 'in_progress')>In progress</option>
                    <option value="completed" @selected(request('course_status') === 'completed')>Completed</option>
                </select>
                <div class="flex gap-2">
                    <button type="button" @click="more = !more" class="btn btn-secondary" :class="more && 'ring-brand-400'">
                        <x-icon name="funnel" class="h-4 w-4" /> More
                    </button>
                    <button type="submit" class="btn btn-primary">Apply</button>
                    @if ($filtersActive || request('payment_status'))
                        <a href="{{ route('bookings.index') }}" class="btn btn-ghost">Reset</a>
                    @endif
                </div>
            </div>
            <div x-show="more" x-cloak x-transition class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div>
                    <label class="form-label">Course</label>
                    <select name="course" class="form-select">
                        <option value="">All courses</option>
                        @foreach ($courses as $c)
                            <option value="{{ $c->id }}" @selected(request('course') == $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Booked from</label>
                    <input type="date" name="from" value="{{ request('from') }}" class="form-input">
                </div>
                <div>
                    <label class="form-label">Booked to</label>
                    <input type="date" name="to" value="{{ request('to') }}" class="form-input">
                </div>
            </div>
        </form>

        @if ($bookings->isNotEmpty())
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Student</th>
                            <th>Course</th>
                            <th>Booked on</th>
                            <th>Payment</th>
                            <th>Progress</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($bookings as $booking)
                            @php $progress = max(0, min(100, (int) $booking->progress)); @endphp
                            <tr>
                                <td><a href="{{ route('bookings.show', $booking) }}" class="font-mono text-xs link">#{{ $booking->id }}</a></td>
                                <td>
                                    @if ($booking->user)
                                        <a href="{{ route('users.show', $booking->user) }}" class="flex items-center gap-3 group">
                                            <span class="avatar h-8 w-8 text-xs">{{ $booking->user->initials }}</span>
                                            <span class="min-w-0">
                                                <span class="block max-w-[12rem] truncate font-medium text-slate-900 group-hover:text-brand-600 dark:text-white">{{ $booking->user->name }}</span>
                                                <span class="block max-w-[12rem] truncate text-xs text-slate-500">{{ $booking->user->email }}</span>
                                            </span>
                                        </a>
                                    @else
                                        <span class="text-slate-400">Deleted user</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($booking->course)
                                        <a href="{{ route('courses.show', $booking->course) }}" class="block max-w-[14rem] truncate font-medium text-slate-700 hover:text-brand-600 dark:text-slate-200">{{ $booking->course->name }}</a>
                                        <span class="text-xs text-slate-500">{{ $booking->course->payment_status === 'paid' ? '$' . number_format((float) $booking->course->price, 2) : 'Free' }}</span>
                                    @else
                                        <span class="text-slate-400">Deleted course</span>
                                    @endif
                                </td>
                                <td>
                                    {{ $booking->booking_date ? \Carbon\Carbon::parse($booking->booking_date)->format('M d, Y') : '—' }}
                                </td>
                                <td><x-status-badge :status="$booking->payment_status" /></td>
                                <td>
                                    <div class="w-36">
                                        <div class="mb-1 flex justify-between text-xs">
                                            <span class="text-slate-500">{{ ucwords(str_replace('_', ' ', $booking->course_status ?? 'not_started')) }}</span>
                                            <span class="font-semibold text-slate-700 dark:text-slate-200">{{ $progress }}%</span>
                                        </div>
                                        <div class="h-1.5 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-700/60">
                                            <div class="h-full rounded-full {{ $progress >= 100 ? 'bg-emerald-500' : 'bg-brand-500' }}" style="width: {{ $progress }}%"></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ route('bookings.show', $booking) }}" class="icon-btn" title="View"><x-icon name="eye" class="h-[18px] w-[18px]" /></a>
                                        <a href="{{ route('bookings.edit', $booking) }}" class="icon-btn" title="Edit"><x-icon name="pencil" class="h-[18px] w-[18px]" /></a>
                                        <x-delete-button :action="route('bookings.destroy', $booking)" confirm="Delete booking #{{ $booking->id }}? This cannot be undone." />
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="flex flex-col gap-3 border-t border-slate-100 px-4 py-3 text-sm text-slate-500 dark:border-slate-700/60 sm:flex-row sm:items-center sm:justify-between">
                <span>Showing {{ $bookings->firstItem() }}–{{ $bookings->lastItem() }} of {{ $bookings->total() }}</span>
                @if ($bookings->hasPages())
                    <div>{{ $bookings->onEachSide(1)->links() }}</div>
                @endif
            </div>
        @else
            <x-empty-state icon="calendar"
                           :title="$filtersActive || request('payment_status') ? 'No bookings match your filters' : 'No bookings yet'"
                           description="Try a different search, or create a booking manually.">
                <a href="{{ route('bookings.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> Add booking</a>
            </x-empty-state>
        @endif
    </div>
</x-app-layout>
