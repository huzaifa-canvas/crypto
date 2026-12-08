<x-app-layout title="Quiz attempt" :subtitle="($attempt->user->name ?? 'Deleted user') . ' · attempt ' . $attemptNumber">
    <x-slot name="breadcrumb">
        <a href="{{ route('admin.quiz-results.index') }}" class="hover:text-slate-900 dark:hover:text-white">Quiz Results</a> / Attempt #{{ $attempt->id }}
    </x-slot>
    <x-slot name="actions">
        @if ($attempt->user)
            <a href="{{ route('admin.quiz-results.index', ['user' => $attempt->user_id, 'course' => $attempt->course_id]) }}" class="btn btn-secondary"><x-icon name="chart" class="h-4 w-4" /> All attempts by this learner</a>
        @endif
    </x-slot>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Answers --}}
        <div class="space-y-4 lg:col-span-2">
            @foreach ($attempt->answers as $answer)
                @php
                    $selectedIds = array_column($answer->selected_options, 'id');
                    $correctIds = array_column($answer->correct_options, 'id');
                    $shown = collect($answer->selected_options)->concat($answer->correct_options)->unique('id')->sortBy('id')->values();
                @endphp
                <div class="card card-body">
                    <div class="flex items-start gap-3">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-sm font-bold text-white {{ $answer->is_correct ? 'bg-emerald-500' : 'bg-rose-500' }}">{{ $loop->iteration }}</span>
                        <div class="min-w-0 flex-1">
                            <span class="badge {{ $answer->is_correct ? 'badge-green' : 'badge-red' }}">{{ $answer->is_correct ? 'Correct' : 'Wrong' }}</span>
                            <span class="badge badge-gray">{{ \App\Models\QuizQuestion::TYPES[$answer->question_type] ?? $answer->question_type }}</span>
                            <p class="mt-2 whitespace-pre-line font-medium text-slate-900 dark:text-white">{{ $answer->question }}</p>
                        </div>
                    </div>
                    <ul class="mt-4 space-y-2 sm:pl-11">
                        @foreach ($shown as $option)
                            @php
                                $picked = in_array($option['id'], $selectedIds, true);
                                $right = in_array($option['id'], $correctIds, true);
                            @endphp
                            <li class="flex items-center gap-2 rounded-xl border px-3 py-2 text-sm {{ $right ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300' : 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300' }}">
                                <span class="min-w-0 flex-1">{{ $option['text'] }}</span>
                                @if ($picked)<span class="badge badge-gray">Learner's answer</span>@endif
                                @if ($right)<span class="text-xs font-semibold">Correct answer</span>@endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>

        {{-- Summary --}}
        <div class="space-y-6">
            <div class="card card-body">
                <p class="text-4xl font-bold {{ $attempt->passed ? 'text-emerald-600' : 'text-rose-600' }}">{{ $attempt->score }}%</p>
                <p class="mt-1"><span class="badge {{ $attempt->passed ? 'badge-green' : 'badge-red' }}">{{ $attempt->passed ? 'Passed' : 'Failed' }}</span></p>
                <dl class="mt-4 divide-y divide-slate-100 dark:divide-slate-700/60">
                    <div class="dl-row"><dt>Learner</dt><dd>@if ($attempt->user)<a href="{{ route('users.show', $attempt->user) }}" class="link">{{ $attempt->user->name }}</a>@else Deleted user @endif</dd></div>
                    <div class="dl-row"><dt>Course</dt><dd>{{ $attempt->course->name ?? '—' }}</dd></div>
                    <div class="dl-row"><dt>Lesson</dt><dd>{{ $attempt->module->title ?? '—' }}</dd></div>
                    <div class="dl-row"><dt>Correct</dt><dd>{{ $attempt->correct_count }} / {{ $attempt->total_questions }}</dd></div>
                    <div class="dl-row"><dt>Pass mark</dt><dd>{{ $attempt->pass_percentage }}%</dd></div>
                    <div class="dl-row"><dt>Attempt</dt><dd>#{{ $attemptNumber }}</dd></div>
                    <div class="dl-row"><dt>Submitted</dt><dd>{{ $attempt->created_at->format('M d, Y H:i') }}</dd></div>
                </dl>
            </div>
        </div>
    </div>
</x-app-layout>
