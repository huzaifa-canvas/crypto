<x-app-layout title="Edit consultant" :subtitle="$consultant->name">
    <x-slot name="breadcrumb">
        <a href="{{ route('admin.consultants.index') }}" class="hover:text-slate-900 dark:hover:text-white">Consultants</a> /
        <a href="{{ route('admin.consultants.show', $consultant) }}" class="hover:text-slate-900 dark:hover:text-white">{{ $consultant->name }}</a> / Edit
    </x-slot>

    <form action="{{ route('admin.consultants.update', $consultant) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('admin.consultants._form')
    </form>
</x-app-layout>
