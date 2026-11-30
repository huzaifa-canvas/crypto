<x-app-layout title="Dashboard" subtitle="Welcome back, {{ Auth::user()->first_name ?: Auth::user()->name }} — here's what's happening on your platform.">
    <x-slot name="actions">
        <a href="{{ route('bookings.create') }}" class="btn btn-secondary">
            <x-icon name="calendar" class="h-4 w-4" /> New booking
        </a>
        <a href="{{ route('courses.create') }}" class="btn btn-primary">
            <x-icon name="plus" class="h-4 w-4" /> New course
        </a>
    </x-slot>

    {{-- ===== Stat tiles ===== --}}
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Total revenue" :value="'$' . number_format($totalRevenue, 2)" icon="currency" color="emerald"
                     hint="From successful payments" :href="route('payments.index')" />
        <x-stat-card label="Total bookings" :value="number_format($totalBookings)" icon="calendar" color="brand"
                     :hint="$bookingsThisMonth . ' this month' . ($bookingGrowth !== null ? ' · ' . ($bookingGrowth >= 0 ? '+' : '') . $bookingGrowth . '% vs last month' : '')"
                     :href="route('bookings.index')" />
        <x-stat-card label="Courses" :value="number_format($totalCourses)" icon="academic-cap" color="violet"
                     :hint="$activeCourses . ' active'" :href="route('courses.index')" />
        <x-stat-card label="Users" :value="number_format($totalUsers)" icon="users" color="sky"
                     :hint="$newUsersThisMonth . ' joined this month'" :href="route('users.index')" />
    </div>

    {{-- ===== App modules: consultations, referrals, community ===== --}}
    <div class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Upcoming sessions" :value="number_format($upcomingConsultations)" icon="video" color="brand"
                     :hint="'Consultation revenue $' . number_format($consultationRevenue, 2)"
                     :href="Route::has('admin.consultations.index') ? route('admin.consultations.index') : null" />
        <x-stat-card label="Wallet balances" :value="'$' . number_format($pendingPayouts, 2)" icon="gift" color="violet"
                     :hint="$pendingPayoutsCount . ' pending / approved earnings'"
                     :href="Route::has('admin.referrals.index') ? route('admin.referrals.index') : null" />
        <x-stat-card label="Open reports" :value="number_format($openReports)" icon="flag" :color="$openReports > 0 ? 'rose' : 'emerald'"
                     hint="Forum posts & comments to review"
                     :href="Route::has('admin.forum.reports.index') ? route('admin.forum.reports.index') : null" />
        <x-stat-card label="Communities" :value="number_format($communitiesCount)" icon="chat" color="sky"
                     hint="Discussion forum communities"
                     :href="Route::has('admin.forum.communities.index') ? route('admin.forum.communities.index') : null" />
    </div>

    {{-- ===== Chart + status ===== --}}
    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="card lg:col-span-2" x-data="{ metric: 'bookings' }">
            <div class="card-header">
                <div>
                    <h3 class="card-title" x-text="metric === 'bookings' ? 'Bookings per month' : 'Revenue per month'">Bookings per month</h3>
                    <p class="card-subtitle">January – December {{ $year }}</p>
                </div>
                <div class="tabs text-xs" role="tablist">
                    <button type="button" role="tab" :aria-selected="metric === 'bookings'" @click="metric = 'bookings'; window.dashboardChart?.show('bookings')"
                            :class="metric === 'bookings' && 'tab-active'" class="tab">Bookings</button>
                    <button type="button" role="tab" :aria-selected="metric === 'revenue'" @click="metric = 'revenue'; window.dashboardChart?.show('revenue')"
                            :class="metric === 'revenue' && 'tab-active'" class="tab">Revenue</button>
                </div>
            </div>
            <div class="card-body">
                <div class="relative h-72 w-full">
                    <canvas id="dashboardChart" role="img" aria-label="Monthly bookings and revenue chart for {{ $year }}"></canvas>
                </div>
            </div>
        </div>

        {{-- Booking payment status breakdown --}}
        <div class="card">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Booking payments</h3>
                    <p class="card-subtitle">Status of all {{ number_format($totalBookings) }} bookings</p>
                </div>
            </div>
            <div class="card-body space-y-5">
                @php
                    $statusMeta = [
                        'paid' => ['Paid', 'bg-emerald-500', 'check-circle', 'text-emerald-600 dark:text-emerald-400'],
                        'pending' => ['Pending', 'bg-amber-500', 'clock', 'text-amber-600 dark:text-amber-400'],
                        'cancelled' => ['Cancelled', 'bg-rose-500', 'x', 'text-rose-600 dark:text-rose-400'],
                    ];
                    $statusTotal = max(array_sum($statusCounts), 1);
                @endphp
                @foreach ($statusMeta as $key => [$label, $bar, $icon, $text])
                    @php $pct = round($statusCounts[$key] / $statusTotal * 100); @endphp
                    <a href="{{ route('bookings.index', ['payment_status' => $key]) }}" class="block group">
                        <div class="mb-2 flex items-center justify-between text-sm">
                            <span class="flex items-center gap-2 font-medium text-slate-700 group-hover:text-slate-900 dark:text-slate-300 dark:group-hover:text-white">
                                <x-icon :name="$icon" class="h-4 w-4 {{ $text }}" /> {{ $label }}
                            </span>
                            <span class="text-slate-500 dark:text-slate-400">
                                <span class="font-semibold text-slate-900 dark:text-white">{{ number_format($statusCounts[$key]) }}</span> · {{ $pct }}%
                            </span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-700/60">
                            <div class="h-full rounded-full {{ $bar }}" style="width: {{ $pct }}%"></div>
                        </div>
                    </a>
                @endforeach

                <div class="rounded-xl bg-slate-50 p-4 dark:bg-slate-900/40">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Conversion</p>
                    <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">
                        {{ $totalBookings > 0 ? round($statusCounts['paid'] / $totalBookings * 100) : 0 }}%
                    </p>
                    <p class="text-xs text-slate-500 dark:text-slate-400">of bookings are paid</p>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== Lists ===== --}}
    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-5">
        {{-- Recent bookings --}}
        <div class="card overflow-hidden xl:col-span-3">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Recent bookings</h3>
                    <p class="card-subtitle">Latest enrolments across all courses</p>
                </div>
                <a href="{{ route('bookings.index') }}" class="text-sm link">View all &rarr;</a>
            </div>
            @if ($recentBookings->isNotEmpty())
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Course</th>
                                <th>Date</th>
                                <th>Payment</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentBookings as $booking)
                                <tr class="cursor-pointer" onclick="window.location='{{ route('bookings.show', $booking) }}'">
                                    <td>
                                        <div class="flex items-center gap-3">
                                            <span class="avatar h-8 w-8 text-xs">{{ $booking->user->initials ?? '?' }}</span>
                                            <div class="min-w-0">
                                                <p class="truncate font-medium text-slate-900 dark:text-white">{{ $booking->user->name ?? 'Deleted user' }}</p>
                                                <p class="truncate text-xs text-slate-500">{{ $booking->user->email ?? '' }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="max-w-[14rem] truncate">{{ $booking->course->name ?? 'Deleted course' }}</td>
                                    <td>{{ optional($booking->booking_date ? \Carbon\Carbon::parse($booking->booking_date) : $booking->created_at)->format('M d, Y') }}</td>
                                    <td><x-status-badge :status="$booking->payment_status" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <x-empty-state icon="calendar" title="No bookings yet" description="Bookings will appear here as soon as students enrol." />
            @endif
        </div>

        {{-- Top courses --}}
        <div class="card xl:col-span-2">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Top courses</h3>
                    <p class="card-subtitle">Ranked by number of bookings</p>
                </div>
                <a href="{{ route('courses.index') }}" class="text-sm link">All courses &rarr;</a>
            </div>
            @if ($topCourses->isNotEmpty())
                @php $maxBookings = max($topCourses->max('bookings_count'), 1); @endphp
                <ul class="divide-y divide-slate-100 dark:divide-slate-700/60">
                    @foreach ($topCourses as $i => $course)
                        <li class="flex items-center gap-4 px-5 py-3.5 sm:px-6">
                            <span class="w-5 text-center text-sm font-bold text-slate-400">{{ $i + 1 }}</span>
                            @if ($course->feature_image)
                                <img src="{{ asset('storage/' . $course->feature_image) }}" alt="" class="thumb h-10 w-10">
                            @else
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300">
                                    <x-icon name="academic-cap" class="h-5 w-5" />
                                </span>
                            @endif
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('courses.show', $course) }}" class="block truncate text-sm font-medium text-slate-900 hover:text-brand-600 dark:text-white">{{ $course->name }}</a>
                                <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-700/60">
                                    <div class="h-full rounded-full bg-brand-300" style="width: {{ round($course->bookings_count / $maxBookings * 100) }}%"></div>
                                </div>
                            </div>
                            <span class="text-sm font-semibold text-slate-900 dark:text-white">{{ $course->bookings_count }}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <x-empty-state icon="academic-cap" title="No courses yet">
                    <a href="{{ route('courses.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="h-4 w-4" /> Add course</a>
                </x-empty-state>
            @endif
        </div>
    </div>

    {{-- Upcoming consultations --}}
    <div class="card mt-6 overflow-hidden">
        <div class="card-header">
            <div>
                <h3 class="card-title">Upcoming consultations</h3>
                <p class="card-subtitle">Next confirmed 1-on-1 sessions</p>
            </div>
            @if (Route::has('admin.consultations.index'))
                <a href="{{ route('admin.consultations.index') }}" class="text-sm link">View all &rarr;</a>
            @endif
        </div>
        @if ($nextConsultations->isNotEmpty())
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Consultant</th>
                            <th>When (UTC)</th>
                            <th>Topic</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($nextConsultations as $session)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <span class="avatar h-8 w-8 text-xs">{{ $session->user->initials ?? '?' }}</span>
                                        <span class="font-medium text-white">{{ $session->user->name ?? 'Deleted user' }}</span>
                                    </div>
                                </td>
                                <td>{{ $session->consultant->name ?? '—' }}</td>
                                <td>{{ $session->starts_at?->format('M d, Y · h:i A') }}</td>
                                <td class="max-w-[16rem] truncate">{{ $session->topic ?: '—' }}</td>
                                <td class="price">${{ number_format((float) $session->amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <x-empty-state icon="video" title="No upcoming sessions" description="Confirmed consultation bookings will appear here." />
        @endif
    </div>

    {{-- Recent payments --}}
    <div class="card mt-6 overflow-hidden">
        <div class="card-header">
            <div>
                <h3 class="card-title">Recent payments</h3>
                <p class="card-subtitle">Latest transactions</p>
            </div>
            <a href="{{ route('payments.index') }}" class="text-sm link">View all &rarr;</a>
        </div>
        @if ($recentPayments->isNotEmpty())
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Payment</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentPayments as $payment)
                            <tr>
                                <td><a href="{{ route('payments.show', $payment) }}" class="link">#{{ $payment->id }}</a></td>
                                <td class="font-medium text-slate-900 dark:text-white">{{ $payment->user->name ?? 'Unknown' }}</td>
                                <td class="font-semibold text-slate-900 dark:text-white">{{ strtoupper($payment->currency ?? 'usd') }} {{ number_format((float) $payment->amount, 2) }}</td>
                                <td><x-status-badge :status="$payment->status" /></td>
                                <td>{{ $payment->created_at?->format('M d, Y H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <x-empty-state icon="credit-card" title="No payments yet" description="Successful and failed payments will be listed here." />
        @endif
    </div>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const el = document.getElementById('dashboardChart');
                if (!el || typeof Chart === 'undefined') return;

                // Admin panel hamesha dark hai: app ke gold accent ke saath
                const ink = '#a89cae';
                const grid = 'rgba(255,255,255,0.06)';
                const brand = '#f6d48b';
                const brandHover = '#fae6b2';

                const series = {
                    bookings: { label: 'Bookings', data: @json($chartData), money: false },
                    revenue:  { label: 'Revenue',  data: @json($revenueData), money: true },
                };
                const fmt = (v, money) => money
                    ? '$' + Number(v).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 })
                    : Number(v).toLocaleString();

                let current = 'bookings';

                const chart = new Chart(el, {
                    type: 'bar',
                    data: {
                        labels: @json($chartLabels),
                        datasets: [{
                            label: series.bookings.label,
                            data: series.bookings.data,
                            backgroundColor: brand,
                            hoverBackgroundColor: brandHover,
                            borderRadius: { topLeft: 8, topRight: 8 },
                            borderSkipped: 'start',
                            maxBarThickness: 28,
                            categoryPercentage: 0.7,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: '#2b2430',
                                titleColor: '#ffffff',
                                bodyColor: '#f6d48b',
                                borderColor: 'rgba(255,255,255,0.1)',
                                borderWidth: 1,
                                padding: 10,
                                cornerRadius: 8,
                                displayColors: false,
                                callbacks: {
                                    label: (ctx) => series[current].label + ': ' + fmt(ctx.parsed.y, series[current].money),
                                },
                            },
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                border: { display: false },
                                grid: { color: grid },
                                ticks: { color: ink, precision: 0, callback: (v) => fmt(v, series[current].money) },
                            },
                            x: {
                                border: { display: false },
                                grid: { display: false },
                                ticks: { color: ink },
                            },
                        },
                    },
                });

                window.dashboardChart = {
                    show(key) {
                        current = key;
                        chart.data.datasets[0].label = series[key].label;
                        chart.data.datasets[0].data = series[key].data;
                        chart.update();
                    },
                };
            });
        </script>
    @endpush
</x-app-layout>
