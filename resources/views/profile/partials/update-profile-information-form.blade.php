<form id="send-verification" method="post" action="{{ route('verification.send') }}">
    @csrf
</form>

<form method="post" action="{{ route('profile.update') }}" class="space-y-5">
    @csrf
    @method('patch')

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div>
            <x-input-label for="first_name" :value="__('First name')" />
            <x-text-input id="first_name" name="first_name" type="text" :value="old('first_name', $user->first_name)" required autocomplete="given-name" />
            <x-input-error :messages="$errors->get('first_name')" />
        </div>
        <div>
            <x-input-label for="last_name" :value="__('Last name')" />
            <x-text-input id="last_name" name="last_name" type="text" :value="old('last_name', $user->last_name)" required autocomplete="family-name" />
            <x-input-error :messages="$errors->get('last_name')" />
        </div>
    </div>

    <div>
        <x-input-label for="email" :value="__('Email address')" />
        <x-text-input id="email" name="email" type="email" :value="old('email', $user->email)" required autocomplete="username" />
        <x-input-error :messages="$errors->get('email')" />

        @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
            <p class="mt-2 text-sm text-slate-700 dark:text-slate-300">
                {{ __('Your email address is unverified.') }}
                <button form="send-verification" class="link">{{ __('Re-send the verification email.') }}</button>
            </p>
            @if (session('status') === 'verification-link-sent')
                <p class="mt-2 text-sm font-medium text-emerald-600 dark:text-emerald-400">{{ __('A new verification link has been sent to your email address.') }}</p>
            @endif
        @endif
    </div>

    <div class="flex items-center gap-4">
        <x-primary-button>{{ __('Save changes') }}</x-primary-button>
        @if (session('status') === 'profile-updated')
            <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2500)"
               class="flex items-center gap-1.5 text-sm font-medium text-emerald-600 dark:text-emerald-400">
                <x-icon name="check-circle" class="h-4 w-4" /> {{ __('Saved.') }}
            </p>
        @endif
    </div>
</form>
