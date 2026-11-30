<x-app-layout title="Edit category" :subtitle="$category->title">
    <x-slot name="breadcrumb">
        <a href="{{ route('categories.index') }}" class="hover:text-slate-900 dark:hover:text-white">Categories</a> / Edit
    </x-slot>

    <form action="{{ route('categories.update', $category) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('categories._form', ['category' => $category])
    </form>
</x-app-layout>
