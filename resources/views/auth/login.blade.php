<x-guest-layout title="Login" subtitle="Enter your admin credentials to continue">
    <x-auth-session-status class="mb-6" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5" x-data="{ show: false, loading: false }" @submit="loading = true">
        @csrf

        {{-- Email --}}
        <div>
            <label for="email" class="form-label pl-5">Email Address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                   placeholder="Enter Email Address"
                   class="form-input h-14 @error('email') is-invalid @enderror"
                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')
                <p id="email-error" class="form-error flex items-center gap-1.5 pl-5" role="alert">
                    <x-icon name="exclamation-circle" class="h-4 w-4 shrink-0" /> {{ $message }}
                </p>
            @enderror
        </div>

        {{-- Password --}}
        <div>
            <label for="password" class="form-label pl-5">Password</label>
            <div class="relative">
                <input id="password" :type="show ? 'text' : 'password'" type="password" name="password" required autocomplete="current-password"
                       placeholder="••••••••••••"
                       class="form-input h-14 pr-14 @error('password') is-invalid @enderror">
                <button type="button" @click="show = !show"
                        class="absolute right-3 top-1/2 -translate-y-1/2 rounded-full p-2 text-slate-950 transition hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-400"
                        :aria-label="show ? 'Hide password' : 'Show password'">
                    <x-icon name="eye" class="h-5 w-5" x-show="!show" />
                    <x-icon name="eye-slash" class="h-5 w-5" x-show="show" x-cloak />
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="pl-5" />

            <div class="mt-2 flex items-center justify-between gap-4 px-2">
                <label for="remember_me" class="flex cursor-pointer select-none items-center gap-2.5">
                    <input id="remember_me" type="checkbox" name="remember" class="form-checkbox">
                    <span class="text-sm text-slate-300">Keep me signed in</span>
                </label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="text-sm text-white underline underline-offset-4 hover:text-brand-300">Forgot Password</a>
                @endif
            </div>
        </div>

        <button type="submit" class="btn btn-primary btn-lg h-14 w-full" :disabled="loading">
            <svg x-show="loading" x-cloak class="h-5 w-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
            <span x-text="loading ? 'Signing in…' : 'Login'">Login</span>
        </button>

        <p class="flex items-center justify-center gap-2 text-center text-xs text-slate-400">
            <x-icon name="shield" class="h-4 w-4 text-brand-300" /> Admin access only
        </p>

        @if (Route::has('register'))
            <p class="text-center text-sm text-slate-300">
                Don't have an account?
                <a href="{{ route('register') }}" class="text-white underline underline-offset-4 hover:text-brand-300">Sign Up</a>
            </p>
        @endif
    </form>
</x-guest-layout>
