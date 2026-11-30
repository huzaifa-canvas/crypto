<x-app-layout title="Edit course" :subtitle="$course->name">
    <x-slot name="breadcrumb">
        <a href="{{ route('courses.index') }}" class="hover:text-slate-900 dark:hover:text-white">Courses</a> / Edit
    </x-slot>
    <x-slot name="actions">
        <a href="{{ route('courses.show', $course) }}" class="btn btn-secondary">
            <x-icon name="stack" class="h-4 w-4" /> Manage content
        </a>
    </x-slot>

    <form action="{{ route('courses.update', $course) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('courses._form', ['course' => $course])
    </form>
</x-app-layout>
