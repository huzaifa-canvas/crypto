<x-app-layout title="Quiz Results" subtitle="Every lesson quiz attempt, by learner and by course.">
    @php
        $attempts = (int) ($stats->attempts ?? 0);
        $passRate = $attempts ? round(($stats->passed / $attempts) * 100) : 0;
        $query = request()->except('page', 'view');
    @endphp

    <div class="mb-6 grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Attempts" :value="number_format($attempts)" icon="check-circle" color="brand" />
        <x-stat-card label="Pass rate" :value="$passRate . '%'" icon="trending-up" color="emerald" />
        <x-stat-card label="Average score" :value="$attempts ? round($stats->avg_score) . '%' : '—'" icon="chart" color="amber" />
        <x-stat-card label="Learners" :value="number_format((int) ($stats->learners ?? 0))" icon="users" color="rose" />
    </div>

    <div class="card overflow-hidden">
        {{-- Tabs: har attempt / learner + course summary --}}
        <div class="flex gap-2 border-b border-slate-100 px-4 pt-4 dark:border-slate-700/60">
            @foreach (['attempts' => 'All attempts', 'learners' => 'By learner & course'] as $key => $label)
                <a href="{{ route('admin.quiz-results.index', array_merge($query, ['view' => $key])) }}"
                   class="-mb-px border-b-2 px-3 pb-3 text-sm font-semibold {{ $view === $key ? 'border-brand-500 text-slate-900 dark:text-white' : 'border-transparent text-slate-500 hover:text-slate-700 dark:hover:text-slate-300' }}">{{ $label }}</a>
            @endforeach
        </div>

        <form method="GET" class="flex flex-col gap-3 border-b border-slate-100 p-4 dark:border-slate-700/60 lg:flex-row lg:items-center">
            <input type="hidden" name="view" value="{{ $view }}">
            @if ($filterUser)<input type="hidden" name="user" value="{{ $filterUser->id }}">@endif
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Search learner name or email…" class="form-input pl-10">
            </div>
            <select name="course" class="form-select lg:w-56" onchange="this.form.lesson && (this.form.lesson.value = ''); this.form.submit()">
                <option value="">All courses</option>
                @foreach ($courses as $c)
                    <option value="{{ $c->id }}" @selected((int) request('course') === $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
            @if ($lessons->isNotEmpty())
                <select name="lesson" class="form-select lg:w-52" onchange="this.form.submit()">
                    <option value="">All lessons</option>
                    @foreach ($lessons as $l)
                        <option value="{{ $l->id }}" @selected((int) request('lesson') === $l->id)>Lesson {{ $loop->iteration }}: {{ Str::limit($l->title, 30) }}</option>
                    @endforeach
                </select>
            @endif
            <select name="result" class="form-select lg:w-36" onchange="this.form.submit()">
                <option value="">Any result</option>
                <option value="passed" @selected(request('result') === 'passed')>Passed</option>
                <option value="failed" @selected(request('result') === 'failed')>Failed</option>
            </select>
            <div class="flex gap-2">
                <button type="submit" class="btn btn-secondary"><x-icon name="funnel" class="h-4 w-4" /> Filter</button>
                @if (request()->hasAny(['search', 'course', 'lesson', 'result', 'user']))
                    <a href="{{ route('admin.quiz-results.index', ['view' => $view]) }}" class="btn btn-ghost">Reset</a>
                @endif
            </div>
        </form>

        @if ($filterUser)
            <div class="border-b border-slate-100 px-4 py-3 text-sm text-slate-600 dark:border-slate-700/60 dark:text-slate-300">
                Showing results for <a href="{{ route('users.show', $filterUser) }}" class="link font-semibold">{{ $filterUser->name }}</a>
                · <a href="{{ route('admin.quiz-results.index', array_merge(request()->except('user', 'page'))) }}" class="link">show everyone</a>
            </div>
        @endif

        @if ($rows->isNotEmpty())
            <div class="table-wrap">
                <table class="table">
                    @if ($view === 'learners')
                        <thead>
                            <tr>
                                <th>Learner</th>
                                <th>Course</th>
                                <th>Lessons passed</th>
                                <th>Attempts</th>
                                <th>Best score</th>
                                <th>Average score</th>
                                <th>Last attempt</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                @php $quizTotal = (int) ($quizzesPerCourse[$row->course_id] ?? 0); @endphp
                                <tr>
                                    <td>
                                        <p class="max-w-[12rem] truncate font-medium text-slate-900 dark:text-white">{{ $row->user->name ?? 'Deleted user' }}</p>
                                        <p class="max-w-[12rem] truncate text-xs text-slate-500">{{ $row->user->email ?? '' }}</p>
                                    </td>
                                    <td class="max-w-[14rem] truncate">{{ $row->course->name ?? 'Deleted course' }}</td>
                                    <td>
                                        <span class="badge {{ $quizTotal && $row->lessons_passed >= $quizTotal ? 'badge-green' : 'badge-gray' }}">{{ $row->lessons_passed }} / {{ $quizTotal }}</span>
                                    </td>
                                    <td>{{ $row->attempts_count }}</td>
                                    <td class="font-semibold">{{ $row->best_score }}%</td>
                                    <td>{{ round($row->avg_score) }}%</td>
                                    <td class="whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($row->last_attempt_at)->format('M d, Y') }}</td>
                                    <td class="text-right">
                                        <a href="{{ route('admin.quiz-results.index', ['user' => $row->user_id, 'course' => $row->course_id]) }}" class="icon-btn" title="View attempts"><x-icon name="eye" class="h-[18px] w-[18px]" /></a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    @else
                        <thead>
                            <tr>
                                <th>Learner</th>
                                <th>Course / lesson</th>
                                <th>Score</th>
                                <th>Correct</th>
                                <th>Result</th>
                                <th>Date</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $attempt)
                                <tr>
                                    <td>
                                        <p class="max-w-[12rem] truncate font-medium text-slate-900 dark:text-white">{{ $attempt->user->name ?? 'Deleted user' }}</p>
                                        <p class="max-w-[12rem] truncate text-xs text-slate-500">{{ $attempt->user->email ?? '' }}</p>
                                    </td>
                                    <td>
                                        <p class="max-w-[16rem] truncate font-medium text-slate-900 dark:text-white">{{ $attempt->course->name ?? 'Deleted course' }}</p>
                                        <p class="max-w-[16rem] truncate text-xs text-slate-500">{{ $attempt->module->title ?? 'Deleted lesson' }}</p>
                                    </td>
                                    <td class="font-semibold">{{ $attempt->score }}% <span class="text-xs font-normal text-slate-500">/ pass {{ $attempt->pass_percentage }}%</span></td>
                                    <td>{{ $attempt->correct_count }} / {{ $attempt->total_questions }}</td>
                                    <td><span class="badge {{ $attempt->passed ? 'badge-green' : 'badge-red' }}">{{ $attempt->passed ? 'Passed' : 'Failed' }}</span></td>
                                    <td class="whitespace-nowrap">{{ $attempt->created_at->format('M d, Y H:i') }}</td>
                                    <td class="text-right">
                                        <a href="{{ route('admin.quiz-results.show', $attempt) }}" class="icon-btn" title="View answers"><x-icon name="eye" class="h-[18px] w-[18px]" /></a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    @endif
                </table>
            </div>
            <div class="border-t border-slate-100 px-4 py-3 dark:border-slate-700/60">{{ $rows->links() }}</div>
        @else
            <x-empty-state icon="chart" title="No quiz attempts yet" description="Attempts appear here when learners submit lesson quizzes in the app." />
        @endif
    </div>
</x-app-layout>
