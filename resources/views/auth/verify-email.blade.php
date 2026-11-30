<x-guest-layout title="Verify your email" subtitle="Thanks for signing up! Please click the link we just emailed you. Didn't get it? We can send another.">
    @if (session('status') == 'verification-link-sent')
        <x-auth-session-status class="mb-6" status="A new verification link has been sent to the email address you provided during registration." />
    @endif

    <div class="space-y-4">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="btn btn-primary btn-lg w-full">
                <x-icon name="envelope" class="h-5 w-5" /> Resend verification email
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-ghost w-full">Log out</button>
        </form>
    </div>
</x-guest-layout>
