<x-app-layout title="Add category" subtitle="Create a new course category.">
    <x-slot name="breadcrumb">
        <a href="{{ route('categories.index') }}" class="hover:text-slate-900 dark:hover:text-white">Categories</a> / New
    </x-slot>

    <form action="{{ route('categories.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @include('categories._form')
    </form>
</x-app-layout>
