<x-app-layout title="Create course" subtitle="Add a new course to your catalogue.">
    <x-slot name="breadcrumb">
        <a href="{{ route('courses.index') }}" class="hover:text-slate-900 dark:hover:text-white">Courses</a> / New
    </x-slot>

    <form action="{{ route('courses.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @include('courses._form')
    </form>
</x-app-layout>
