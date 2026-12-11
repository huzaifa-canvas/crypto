<x-app-layout :title="$user->name" subtitle="User profile and enrolled courses.">
    <x-slot name="breadcrumb">
        <a href="{{ route('users.index') }}" class="hover:text-slate-900 dark:hover:text-white">Users</a> / Profile
    </x-slot>
    <x-slot name="actions">
        <a href="{{ route('bookings.create', ['user' => $user->id]) }}" class="btn btn-secondary"><x-icon name="plus" class="h-4 w-4" /> Enrol in course</a>
        <a href="{{ route('users.edit', $user) }}" class="btn btn-primary"><x-icon name="pencil" class="h-4 w-4" /> Edit user</a>
    </x-slot>

    @php
        $paidCount = $user->bookings->where('payment_status', 'paid')->count();
        $completedCount = $user->bookings->where('course_status', 'completed')->count();
    @endphp

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Profile card --}}
        <div class="card overflow-hidden">
            <div class="h-24 bg-gradient-to-r from-brand-500 via-violet-500 to-fuchsia-500"></div>
            <div class="card-body -mt-14">
                @if ($user->profile_image)
                    <img src="{{ asset('storage/' . $user->profile_image) }}" alt="" class="h-20 w-20 rounded-full object-cover ring-4 ring-white dark:ring-slate-800">
                @else
                    <span class="avatar h-20 w-20 text-2xl ring-4 ring-white dark:ring-slate-800">{{ $user->initials }}</span>
                @endif
                <h3 class="mt-3 text-lg font-semibold text-slate-900 dark:text-white">{{ $user->name }}</h3>
                <p class="text-sm text-slate-500">{{ $user->email }}</p>

                <div class="mt-5 grid grid-cols-3 divide-x divide-slate-100 rounded-xl bg-slate-50 py-3 text-center dark:divide-slate-700 dark:bg-slate-900/40">
                    <div><p class="text-lg font-bold text-slate-900 dark:text-white">{{ $user->bookings->count() }}</p><p class="text-xs text-slate-500">Courses</p></div>
                    <div><p class="text-lg font-bold text-slate-900 dark:text-white">{{ $paidCount }}</p><p class="text-xs text-slate-500">Paid</p></div>
                    <div><p class="text-lg font-bold text-slate-900 dark:text-white">{{ $completedCount }}</p><p class="text-xs text-slate-500">Completed</p></div>
                </div>

                <dl class="mt-4 divide-y divide-slate-100 dark:divide-slate-700/60">
                    <div class="dl-row"><dt class="flex items-center gap-2"><x-icon name="phone" class="h-4 w-4" /> Phone</dt><dd>{{ $user->phone ?: '—' }}</dd></div>
                    <div class="dl-row"><dt class="flex items-center gap-2"><x-icon name="calendar" class="h-4 w-4" /> Joined</dt><dd>{{ $user->created_at?->format('M d, Y') }}</dd></div>
                    <div class="dl-row"><dt class="flex items-center gap-2"><x-icon name="shield" class="h-4 w-4" /> Email</dt>
                        <dd>@if ($user->email_verified_at)<span class="badge badge-green">Verified</span>@else<span class="badge badge-gray">Unverified</span>@endif</dd>
                    </div>
                </dl>
            </div>
        </div>

        {{-- Enrolments --}}
        <div class="card overflow-hidden lg:col-span-2">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Enrolled courses</h3>
                    <p class="card-subtitle">{{ $user->bookings->count() }} {{ Str::plural('booking', $user->bookings->count()) }}</p>
                </div>
            </div>
            @if ($user->bookings->isNotEmpty())
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Course</th>
                                <th>Booked</th>
                                <th>Payment</th>
                                <th>Progress</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($user->bookings as $booking)
                                @php $progress = max(0, min(100, (int) $booking->progress)); @endphp
                                <tr>
                                    <td class="max-w-[16rem] truncate font-medium text-slate-900 dark:text-white">{{ $booking->course->name ?? 'Deleted course' }}</td>
                                    <td>{{ $booking->booking_date ? \Carbon\Carbon::parse($booking->booking_date)->format('M d, Y') : '—' }}</td>
                                    <td><x-status-badge :status="$booking->payment_status" /></td>
                                    <td>
                                        <div class="flex w-32 items-center gap-2">
                                            <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-700/60">
                                                <div class="h-full rounded-full {{ $progress >= 100 ? 'bg-emerald-500' : 'bg-brand-500' }}" style="width: {{ $progress }}%"></div>
                                            </div>
                                            <span class="w-9 text-right text-xs font-semibold">{{ $progress }}%</span>
                                        </div>
                                    </td>
                                    <td class="text-right">
                                        <a href="{{ route('bookings.show', $booking) }}" class="icon-btn" title="View booking"><x-icon name="eye" class="h-[18px] w-[18px]" /></a>
                                        <a href="{{ route('bookings.edit', $booking) }}" class="icon-btn" title="Manage"><x-icon name="pencil" class="h-[18px] w-[18px]" /></a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <x-empty-state icon="academic-cap" title="Not enrolled in any course" description="Enrol this user manually or wait for them to book via the app.">
                    <a href="{{ route('bookings.create', ['user' => $user->id]) }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="h-4 w-4" /> Enrol in course</a>
                </x-empty-state>
            @endif
        </div>

        {{-- Quiz results (filhal band: config/quiz.php) --}}
        @if (config('quiz.admin_enabled'))
        <div class="card overflow-hidden lg:col-span-3">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Quiz results</h3>
                    <p class="card-subtitle">{{ $quizAttemptsCount }} {{ Str::plural('attempt', $quizAttemptsCount) }} · {{ $quizzesPassed }} lesson {{ Str::plural('quiz', $quizzesPassed) }} passed</p>
                </div>
                @if ($quizAttemptsCount)
                    <a href="{{ route('admin.quiz-results.index', ['user' => $user->id]) }}" class="btn btn-secondary btn-sm">View all</a>
                @endif
            </div>
            @if ($quizAttempts->isNotEmpty())
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Course / lesson</th>
                                <th>Score</th>
                                <th>Correct</th>
                                <th>Result</th>
                                <th>Date</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($quizAttempts as $attempt)
                                <tr>
                                    <td>
                                        <p class="max-w-[18rem] truncate font-medium text-slate-900 dark:text-white">{{ $attempt->course->name ?? 'Deleted course' }}</p>
                                        <p class="max-w-[18rem] truncate text-xs text-slate-500">{{ $attempt->module->title ?? 'Deleted lesson' }}</p>
                                    </td>
                                    <td class="font-semibold">{{ $attempt->score }}% <span class="text-xs font-normal text-slate-500">/ pass {{ $attempt->pass_percentage }}%</span></td>
                                    <td>{{ $attempt->correct_count }} / {{ $attempt->total_questions }}</td>
                                    <td><span class="badge {{ $attempt->passed ? 'badge-green' : 'badge-red' }}">{{ $attempt->passed ? 'Passed' : 'Failed' }}</span></td>
                                    <td class="whitespace-nowrap">{{ $attempt->created_at->format('M d, Y H:i') }}</td>
                                    <td class="text-right"><a href="{{ route('admin.quiz-results.show', $attempt) }}" class="icon-btn" title="View answers"><x-icon name="eye" class="h-[18px] w-[18px]" /></a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <x-empty-state icon="chart" title="No quiz attempts yet" description="Lesson quiz attempts from the app will appear here." />
            @endif
        </div>
        @endif
    </div>
</x-app-layout>
