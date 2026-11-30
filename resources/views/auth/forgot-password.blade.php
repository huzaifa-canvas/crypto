<x-guest-layout title="Forgot password?" subtitle="No problem. Enter your email and we'll send you a link to reset it.">
    <x-auth-session-status class="mb-6" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="form-label">Email address</label>
            <div class="relative">
                <x-icon name="envelope" class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                       placeholder="you@example.com" class="form-input h-12 pl-11 @error('email') is-invalid @enderror">
            </div>
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <button type="submit" class="btn btn-primary btn-lg w-full">Email reset link</button>

        <a href="{{ route('login') }}" class="flex items-center justify-center gap-2 text-sm font-medium text-slate-500 hover:text-slate-900 dark:hover:text-white">
            <x-icon name="arrow-left" class="h-4 w-4" /> Back to sign in
        </a>
    </form>
</x-guest-layout>
