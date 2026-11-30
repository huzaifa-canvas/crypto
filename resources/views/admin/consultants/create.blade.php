<x-app-layout title="Add consultant" subtitle="Create a consultant profile and weekly availability.">
    <x-slot name="breadcrumb">
        <a href="{{ route('admin.consultants.index') }}" class="hover:text-slate-900 dark:hover:text-white">Consultants</a> / New
    </x-slot>

    <form action="{{ route('admin.consultants.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @include('admin.consultants._form')
    </form>
</x-app-layout>
