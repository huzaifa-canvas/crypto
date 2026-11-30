<x-app-layout title="Edit specialization" :subtitle="$specialization->name">
    <x-slot name="breadcrumb">
        <a href="{{ route('admin.specializations.index') }}" class="hover:text-slate-900 dark:hover:text-white">Specializations</a> / Edit
    </x-slot>

    <form action="{{ route('admin.specializations.update', $specialization) }}" method="POST">
        @csrf
        @method('PUT')
        @include('admin.specializations._form')
    </form>
</x-app-layout>
