<x-guest-layout title="Create your account" subtitle="Get started in less than a minute.">
    <form method="POST" action="{{ route('register') }}" class="space-y-5" x-data="{ show: false, loading: false }" @submit="loading = true">
        @csrf

        {{-- Name --}}
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label for="first_name" class="form-label">First name</label>
                <input id="first_name" type="text" name="first_name" value="{{ old('first_name') }}" required autofocus autocomplete="given-name"
                       placeholder="John" class="form-input h-12 @error('first_name') is-invalid @enderror">
                <x-input-error :messages="$errors->get('first_name')" />
            </div>
            <div>
                <label for="last_name" class="form-label">Last name</label>
                <input id="last_name" type="text" name="last_name" value="{{ old('last_name') }}" required autocomplete="family-name"
                       placeholder="Doe" class="form-input h-12 @error('last_name') is-invalid @enderror">
                <x-input-error :messages="$errors->get('last_name')" />
            </div>
        </div>

        {{-- Email --}}
        <div>
            <label for="email" class="form-label">Email address</label>
            <div class="relative">
                <x-icon name="envelope" class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                       placeholder="you@example.com" class="form-input h-12 pl-11 @error('email') is-invalid @enderror">
            </div>
            <x-input-error :messages="$errors->get('email')" />
        </div>

        {{-- Password --}}
        <div>
            <label for="password" class="form-label">Password</label>
            <div class="relative">
                <x-icon name="lock" class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
                <input id="password" :type="show ? 'text' : 'password'" type="password" name="password" required autocomplete="new-password"
                       placeholder="At least 8 characters" class="form-input h-12 pl-11 pr-11 @error('password') is-invalid @enderror">
                <button type="button" @click="show = !show" class="absolute right-2 top-1/2 -translate-y-1/2 rounded-lg p-1.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200" :aria-label="show ? 'Hide password' : 'Show password'">
                    <x-icon name="eye" class="h-5 w-5" x-show="!show" />
                    <x-icon name="eye-slash" class="h-5 w-5" x-show="show" x-cloak />
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" />
        </div>

        {{-- Confirm password --}}
        <div>
            <label for="password_confirmation" class="form-label">Confirm password</label>
            <div class="relative">
                <x-icon name="shield" class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
                <input id="password_confirmation" :type="show ? 'text' : 'password'" type="password" name="password_confirmation" required autocomplete="new-password"
                       placeholder="Repeat your password" class="form-input h-12 pl-11">
            </div>
            <x-input-error :messages="$errors->get('password_confirmation')" />
        </div>

        <button type="submit" class="btn btn-primary btn-lg w-full" :disabled="loading">
            <svg x-show="loading" x-cloak class="h-5 w-5 animate-spin" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
            <span x-text="loading ? 'Creating account…' : 'Create account'">Create account</span>
        </button>

        <p class="text-center text-sm text-slate-500 dark:text-slate-400">
            Already have an account?
            <a href="{{ route('login') }}" class="link">Sign in</a>
        </p>
    </form>
</x-guest-layout>
