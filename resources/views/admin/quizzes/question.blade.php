@php $module = $question->quiz->module; @endphp
<x-app-layout title="Edit question" :subtitle="$module->title . ' · ' . $module->course->name">
    <x-slot name="breadcrumb">
        <a href="{{ route('courses.show', $module->course) }}" class="hover:text-slate-900 dark:hover:text-white">{{ $module->course->name }}</a> /
        <a href="{{ route('admin.quizzes.edit', $module) }}" class="hover:text-slate-900 dark:hover:text-white">Quiz</a> / Edit question
    </x-slot>

    <div class="card max-w-3xl">
        <div class="card-body">
            @include('admin.quizzes._question_form', [
                'action' => route('admin.quizzes.questions.update', $question),
                'method' => 'PUT',
                'question' => $question,
                'submitLabel' => 'Save question',
                'cancelUrl' => route('admin.quizzes.edit', $module),
            ])
        </div>
    </div>
</x-app-layout>
