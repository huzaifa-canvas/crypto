<x-guest-layout title="Confirm your password" subtitle="This is a secure area. Please confirm your password before continuing.">
    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
        @csrf

        <div>
            <label for="password" class="form-label">Password</label>
            <div class="relative">
                <x-icon name="lock" class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
                <input id="password" type="password" name="password" required autocomplete="current-password"
                       class="form-input h-12 pl-11 @error('password') is-invalid @enderror">
            </div>
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <button type="submit" class="btn btn-primary btn-lg w-full">Confirm</button>
    </form>
</x-guest-layout>
