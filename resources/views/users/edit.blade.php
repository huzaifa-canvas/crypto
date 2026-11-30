<x-app-layout title="Edit user" :subtitle="$user->name">
    <x-slot name="breadcrumb">
        <a href="{{ route('users.index') }}" class="hover:text-slate-900 dark:hover:text-white">Users</a> /
        <a href="{{ route('users.show', $user) }}" class="hover:text-slate-900 dark:hover:text-white">{{ $user->name }}</a> / Edit
    </x-slot>

    <form action="{{ route('users.update', $user) }}" method="POST" class="mx-auto max-w-3xl">
        @csrf
        @method('PUT')

        <div class="card">
            <div class="card-header">
                <div class="flex items-center gap-3">
                    <span class="avatar h-10 w-10 text-sm">{{ $user->initials }}</span>
                    <div>
                        <h3 class="card-title">Personal information</h3>
                        <p class="card-subtitle">Member since {{ $user->created_at?->format('M d, Y') }}</p>
                    </div>
                </div>
            </div>
            <div class="card-body grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-field label="First name" for="first_name" required>
                    <input type="text" name="first_name" id="first_name" value="{{ old('first_name', $user->first_name) }}" required
                           class="form-input @error('first_name') is-invalid @enderror">
                </x-field>
                <x-field label="Last name" for="last_name" required>
                    <input type="text" name="last_name" id="last_name" value="{{ old('last_name', $user->last_name) }}" required
                           class="form-input @error('last_name') is-invalid @enderror">
                </x-field>
                <x-field label="Email address" for="email" required>
                    <div class="relative">
                        <x-icon name="envelope" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input type="email" name="email" id="email" value="{{ old('email', $user->email) }}" required
                               class="form-input pl-10 @error('email') is-invalid @enderror">
                    </div>
                </x-field>
                <x-field label="Phone" for="phone">
                    <div class="relative">
                        <x-icon name="phone" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input type="text" name="phone" id="phone" value="{{ old('phone', $user->phone) }}" placeholder="+1 555 000 0000"
                               class="form-input pl-10 @error('phone') is-invalid @enderror">
                    </div>
                </x-field>
            </div>
        </div>

        <div class="mt-6 flex items-center justify-end gap-3">
            <a href="{{ route('users.show', $user) }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><x-icon name="check-circle" class="h-4 w-4" /> Save changes</button>
        </div>
    </form>
</x-app-layout>
