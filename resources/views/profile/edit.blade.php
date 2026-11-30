<x-app-layout title="My profile" subtitle="Manage your account details and security.">
    <div class="mx-auto max-w-4xl space-y-6">
        <div class="card card-body">
            <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                <div>
                    <h3 class="form-section-title">Profile information</h3>
                    <p class="form-section-desc">Update your name and email address.</p>
                </div>
                <div class="md:col-span-2">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>
        </div>

        <div class="card card-body">
            <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                <div>
                    <h3 class="form-section-title">Update password</h3>
                    <p class="form-section-desc">Use a long, random password to keep your account secure.</p>
                </div>
                <div class="md:col-span-2">
                    @include('profile.partials.update-password-form')
                </div>
            </div>
        </div>

        <div class="card card-body ring-rose-200 dark:ring-rose-500/30">
            <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                <div>
                    <h3 class="form-section-title text-rose-600 dark:text-rose-400">Delete account</h3>
                    <p class="form-section-desc">Permanently remove your account and its data.</p>
                </div>
                <div class="md:col-span-2">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
