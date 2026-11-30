<x-app-layout :title="$consultant->name" :subtitle="$consultant->title ?: 'Consultant'">
    <x-slot name="breadcrumb">
        <a href="{{ route('admin.consultants.index') }}" class="hover:text-slate-900 dark:hover:text-white">Consultants</a> / {{ $consultant->name }}
    </x-slot>
    <x-slot name="actions">
        <a href="{{ route('admin.consultations.index', ['consultant' => $consultant->id]) }}" class="btn btn-secondary"><x-icon name="calendar" class="h-4 w-4" /> Bookings</a>
        <a href="{{ route('admin.consultants.edit', $consultant) }}" class="btn btn-primary"><x-icon name="pencil" class="h-4 w-4" /> Edit</a>
    </x-slot>

    @php $days = \App\Models\ConsultantAvailability::DAYS; @endphp

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Left: profile --}}
        <div class="space-y-6">
            <div class="card card-body text-center">
                @if ($consultant->photo)
                    <img src="{{ asset($consultant->photo) }}" alt="" class="mx-auto h-28 w-28 rounded-full object-cover ring-4 ring-brand-500/20">
                @else
                    <span class="avatar mx-auto h-28 w-28 text-3xl">{{ Str::upper(Str::substr($consultant->name, 0, 1)) }}</span>
                @endif
                <h2 class="mt-4 text-lg font-semibold text-slate-900 dark:text-white">{{ $consultant->name }}</h2>
                <p class="text-sm text-slate-500">{{ $consultant->title ?: '—' }}</p>
                <p class="mt-2 inline-flex items-center justify-center gap-1 text-sm">
                    <x-icon name="star" class="h-4 w-4 text-amber-400" />
                    <span class="font-semibold text-slate-900 dark:text-white">{{ number_format($consultant->rating, 1) }}</span>
                    <span class="text-slate-500">· {{ $consultant->reviews_count }} reviews · {{ $stats['completed'] }} sessions</span>
                </p>
                <div class="mt-3 flex flex-wrap justify-center gap-1">
                    <x-status-badge :status="$consultant->status ? 'active' : 'inactive'" />
                    @if ($consultant->is_featured)<span class="badge badge-yellow">Featured</span>@endif
                </div>

                @if (!empty($consultant->expertise))
                    <div class="mt-5 flex flex-wrap justify-center gap-2">
                        @foreach ($consultant->expertise as $tag)
                            <span class="badge badge-indigo">{{ $tag }}</span>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title">Session</h3></div>
                <dl class="card-body divide-y divide-slate-100 py-2 dark:divide-slate-700/60">
                    <div class="dl-row"><dt>Session</dt><dd>{{ $consultant->session_title }}</dd></div>
                    <div class="dl-row"><dt>Hourly rate</dt><dd>${{ number_format((float) $consultant->hourly_rate, 2) }}/hr</dd></div>
                    <div class="dl-row"><dt>Duration</dt><dd>{{ $consultant->session_duration }} min</dd></div>
                    <div class="dl-row"><dt>Price / session</dt><dd>${{ number_format($consultant->sessionPrice(), 2) }}</dd></div>
                    <div class="dl-row"><dt>Timezone</dt><dd>{{ $consultant->timezone }}</dd></div>
                    <div class="dl-row"><dt>Min notice</dt><dd>{{ $consultant->min_notice_hours }} h</dd></div>
                    <div class="dl-row"><dt>Book ahead</dt><dd>{{ $consultant->max_advance_days }} days</dd></div>
                    <div class="dl-row"><dt>Specializations</dt><dd>{{ $consultant->specializations->pluck('name')->join(', ') ?: '—' }}</dd></div>
                    <div class="dl-row"><dt>Revenue (paid)</dt><dd>${{ number_format($stats['revenue'], 2) }}</dd></div>
                </dl>
            </div>
        </div>

        {{-- Right --}}
        <div class="space-y-6 lg:col-span-2">
            @if ($consultant->about)
                <div class="card">
                    <div class="card-header"><h3 class="card-title">About</h3></div>
                    <div class="card-body whitespace-pre-line text-sm text-slate-600 dark:text-slate-300">{{ $consultant->about }}</div>
                </div>
            @endif

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Weekly availability</h3>
                    <span class="card-subtitle">{{ $consultant->timezone }}</span>
                </div>
                <div class="card-body">
                    @php $byDay = $consultant->availabilities->groupBy('day_of_week'); @endphp
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        @foreach ([1, 2, 3, 4, 5, 6, 0] as $d)
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 px-4 py-2.5 text-sm dark:border-slate-700">
                                <span class="font-medium text-slate-900 dark:text-white">{{ $days[$d] }}</span>
                                <span class="text-right text-slate-500">
                                    @forelse ($byDay->get($d, []) as $w)
                                        {{ \Carbon\Carbon::parse($w->start_time)->format('g:i A') }} – {{ \Carbon\Carbon::parse($w->end_time)->format('g:i A') }}@if (!$loop->last),<br>@endif
                                    @empty
                                        Unavailable
                                    @endforelse
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            @foreach ([['Upcoming sessions', $upcoming, 'No upcoming sessions.'], ['Recent sessions', $recent, 'No past sessions yet.']] as [$heading, $list, $emptyText])
                <div class="card overflow-hidden">
                    <div class="card-header"><h3 class="card-title">{{ $heading }}</h3></div>
                    @if ($list->isNotEmpty())
                        <div class="table-wrap">
                            <table class="table">
                                <thead><tr><th>Reference</th><th>User</th><th>When (UTC)</th><th>Status</th><th>Payment</th></tr></thead>
                                <tbody>
                                    @foreach ($list as $b)
                                        <tr>
                                            <td><a href="{{ route('admin.consultations.show', $b) }}" class="link">{{ $b->reference }}</a></td>
                                            <td>{{ $b->user ? trim($b->user->first_name . ' ' . $b->user->last_name) : '—' }}</td>
                                            <td>{{ $b->starts_at->format('M d, Y g:i A') }}</td>
                                            <td>@include('admin.consultations._status', ['value' => $b->status])</td>
                                            <td>@include('admin.consultations._status', ['value' => $b->payment_status])</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="card-body text-sm text-slate-500">{{ $emptyText }}</p>
                    @endif
                </div>
            @endforeach

            <div class="card">
                <div class="card-header"><h3 class="card-title">Reviews</h3></div>
                <div class="card-body space-y-4">
                    @forelse ($reviews as $review)
                        <div class="border-b border-slate-100 pb-4 last:border-0 last:pb-0 dark:border-slate-700/60">
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-sm font-semibold text-slate-900 dark:text-white">{{ $review->user ? trim($review->user->first_name . ' ' . $review->user->last_name) : 'Deleted user' }}</span>
                                <span class="flex items-center gap-0.5">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <x-icon name="star" class="h-4 w-4 {{ $i <= $review->rating ? 'text-amber-400' : 'text-slate-300 dark:text-slate-600' }}" />
                                    @endfor
                                </span>
                            </div>
                            @if ($review->review)<p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ $review->review }}</p>@endif
                            <p class="mt-1 text-xs text-slate-400">{{ $review->created_at->diffForHumans() }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">No reviews yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
