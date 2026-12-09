<x-app-layout :title="'Lesson ' . $lessonNumber . ' quiz'" :subtitle="$module->title . ' · ' . $module->course->name">
    <x-slot name="breadcrumb">
        <a href="{{ route('courses.index') }}" class="hover:text-slate-900 dark:hover:text-white">Courses</a> /
        <a href="{{ route('courses.show', $module->course) }}" class="hover:text-slate-900 dark:hover:text-white">{{ $module->course->name }}</a> / Quiz
    </x-slot>
    <x-slot name="actions">
        <a href="{{ route('courses.show', $module->course) }}" class="btn btn-secondary"><x-icon name="arrow-left" class="h-4 w-4" /> Back to course</a>
        <a href="{{ route('admin.quiz-results.index', ['course' => $module->course_id, 'lesson' => $module->id]) }}" class="btn btn-secondary"><x-icon name="chart" class="h-4 w-4" /> Results</a>
        <a href="#add-question" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> Add questions</a>
    </x-slot>

    @php $questions = $quiz?->questions ?? collect(); @endphp

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- ===== Questions ===== --}}
        <div class="space-y-4 lg:col-span-2">
            @forelse ($questions as $question)
                <div class="card">
                    <div class="card-body">
                        <div class="flex items-start gap-3">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-600 text-sm font-bold text-white">{{ $loop->iteration }}</span>
                            <div class="min-w-0 flex-1">
                                <span class="badge badge-indigo">{{ $question->typeLabel() }}</span>
                                <p class="mt-2 whitespace-pre-line font-medium text-slate-900 dark:text-white">{{ $question->question }}</p>
                            </div>
                            <div class="flex shrink-0 items-center gap-1">
                                <a href="{{ route('admin.quizzes.questions.edit', $question) }}" class="icon-btn" title="Edit question"><x-icon name="pencil" class="h-[18px] w-[18px]" /></a>
                                <x-delete-button :action="route('admin.quizzes.questions.destroy', $question)" confirm="Delete this question? Past attempts keep their record." label="Delete question" />
                            </div>
                        </div>

                        <ul class="mt-4 space-y-2 sm:pl-11">
                            @foreach ($question->options as $option)
                                <li class="flex items-center gap-2 rounded-xl border px-3 py-2 text-sm {{ $option->is_correct ? 'border-emerald-200 bg-emerald-50 font-medium text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300' : 'border-slate-200 text-slate-600 dark:border-slate-700 dark:text-slate-300' }}">
                                    @if ($option->is_correct)
                                        <x-icon name="check-circle" class="h-4 w-4 shrink-0" />
                                    @else
                                        <span class="h-4 w-4 shrink-0"></span>
                                    @endif
                                    <span class="min-w-0 flex-1">{{ $option->text }}</span>
                                    @if ($option->is_correct)<span class="text-xs">Correct</span>@endif
                                </li>
                            @endforeach
                        </ul>

                        @if ($question->explanation)
                            <div class="mt-3 flex gap-2 rounded-xl bg-slate-50 px-3 py-2.5 text-sm text-slate-600 dark:bg-slate-900/40 dark:text-slate-300 sm:ml-11">
                                <x-icon name="academic-cap" class="mt-0.5 h-4 w-4 shrink-0 text-brand-600 dark:text-brand-400" />
                                <p class="min-w-0 whitespace-pre-line"><span class="font-semibold text-slate-700 dark:text-slate-200">Explanation:</span> {{ $question->explanation }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="card">
                    <x-empty-state icon="check-circle" title="No questions yet"
                        description="Until a question is added, learners complete this lesson with its content only. Add questions below." />
                </div>
            @endforelse

            {{-- Add question --}}
            <div id="add-question" class="card scroll-mt-24">
                <div class="card-header">
                    <div>
                        <h3 class="card-title">Add questions</h3>
                        <p class="card-subtitle">Build as many questions as you like, then save them all at once. Each needs at least 2 options.</p>
                    </div>
                </div>
                <div class="card-body">
                    @include('admin.quizzes._quiz_builder', [
                        'action' => route('admin.quizzes.questions.store', $module),
                        'startNumber' => $questions->count(),
                    ])
                </div>
            </div>
        </div>

        {{-- ===== Settings sidebar ===== --}}
        <div class="space-y-6">
            <div class="card">
                <div class="card-header">
                    <div>
                        <h3 class="card-title">Passing score</h3>
                        <p class="card-subtitle">Learners must score at least this much to pass. They can retake until they pass.</p>
                    </div>
                </div>
                <form action="{{ route('admin.quizzes.update', $module) }}" method="POST" class="card-body space-y-4">
                    @csrf @method('PUT')
                    <x-field label="Pass mark (%)" for="pass_percentage" name="pass_percentage" required>
                        <input type="number" id="pass_percentage" name="pass_percentage" min="1" max="100" required
                               value="{{ old('pass_percentage', $quiz?->pass_percentage ?? 70) }}" class="form-input @error('pass_percentage') is-invalid @enderror">
                    </x-field>
                    <button class="btn btn-primary w-full">Save passing score</button>
                </form>
            </div>

            <div class="card card-body">
                <dl class="divide-y divide-slate-100 dark:divide-slate-700/60">
                    <div class="dl-row"><dt>Questions</dt><dd>{{ $questions->count() }}</dd></div>
                    <div class="dl-row"><dt>Pass mark</dt><dd>{{ $quiz?->pass_percentage ?? 70 }}%</dd></div>
                    <div class="dl-row"><dt>Attempts so far</dt><dd><a href="{{ route('admin.quiz-results.index', ['course' => $module->course_id, 'lesson' => $module->id]) }}" class="link">{{ $quiz?->attempts_count ?? 0 }}</a></dd></div>
                </dl>
                <p class="mt-4 text-xs leading-relaxed text-slate-500">
                    The lesson is complete when the learner finishes all of its content and passes this quiz.
                    The course certificate is issued when every lesson is complete.
                </p>
            </div>
        </div>
    </div>
</x-app-layout>
