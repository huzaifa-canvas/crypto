<x-app-layout title="Settings" subtitle="App-wide rules for referrals and consultations.">
    <form method="POST" action="{{ route('admin.settings.update') }}" class="max-w-3xl space-y-6">
        @csrf
        @method('PUT')

        <div class="card">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Referral program</h3>
                    <p class="card-subtitle">When a new user signs up with someone's referral code, the referrer gets this reward in their wallet.</p>
                </div>
            </div>
            <div class="card-body">
                <x-field label="Reward per signup (USD)" for="referral_signup_reward" name="referral_signup_reward" required
                         hint="Added to the referrer's wallet as soon as someone signs up with their code. 0 = no reward. Already-given rewards don't change." class="sm:w-64">
                    <div class="relative">
                        <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm text-slate-400">$</span>
                        <input type="number" step="0.01" min="0" max="1000" name="referral_signup_reward" id="referral_signup_reward" required
                               value="{{ old('referral_signup_reward', $reward) }}"
                               class="form-input pl-8 @error('referral_signup_reward') is-invalid @enderror">
                    </div>
                </x-field>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Consultations</h3>
                    <p class="card-subtitle">How close to the session time a user can still cancel from the app.</p>
                </div>
            </div>
            <div class="card-body">
                <x-field label="Cancellation window (hours before session)" for="consultation_cancel_hours" name="consultation_cancel_hours" required
                         hint="0 = users can cancel any time before the session starts. Max 168 (7 days)." class="sm:w-64">
                    <input type="number" step="1" min="0" max="168" name="consultation_cancel_hours" id="consultation_cancel_hours" required
                           value="{{ old('consultation_cancel_hours', $cancelHours) }}"
                           class="form-input @error('consultation_cancel_hours') is-invalid @enderror">
                </x-field>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="btn btn-primary"><x-icon name="check-circle" class="h-4 w-4" /> Save settings</button>
        </div>
    </form>
</x-app-layout>
