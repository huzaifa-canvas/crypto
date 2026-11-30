<x-app-layout title="Add specialization" subtitle="Create a new consultant specialization.">
    <x-slot name="breadcrumb">
        <a href="{{ route('admin.specializations.index') }}" class="hover:text-slate-900 dark:hover:text-white">Specializations</a> / New
    </x-slot>

    <form action="{{ route('admin.specializations.store') }}" method="POST">
        @csrf
        @include('admin.specializations._form')
    </form>
</x-app-layout>
