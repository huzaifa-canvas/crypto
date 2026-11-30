<x-app-layout title="Users" subtitle="Registered students and their enrolments.">

    <div class="card overflow-hidden">
        <form method="GET" class="flex gap-3 border-b border-slate-100 p-4 dark:border-slate-700/60">
            <div class="relative flex-1 sm:max-w-md">
                <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Search name, email or phone…" class="form-input pl-10">
            </div>
            <button class="btn btn-secondary">Search</button>
            @if (request('search'))
                <a href="{{ route('users.index') }}" class="btn btn-ghost">Reset</a>
            @endif
            <span class="ml-auto hidden items-center text-sm text-slate-500 sm:flex">{{ number_format($users->total()) }} {{ Str::plural('user', $users->total()) }}</span>
        </form>

        @if ($users->isNotEmpty())
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Phone</th>
                            <th class="text-center">Bookings</th>
                            <th>Verified</th>
                            <th>Joined</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            <tr>
                                <td>
                                    <a href="{{ route('users.show', $user) }}" class="group flex items-center gap-3">
                                        @if ($user->profile_image)
                                            <img src="{{ asset('storage/' . $user->profile_image) }}" alt="" class="h-9 w-9 rounded-full object-cover">
                                        @else
                                            <span class="avatar h-9 w-9 text-xs">{{ $user->initials }}</span>
                                        @endif
                                        <span class="min-w-0">
                                            <span class="block max-w-[14rem] truncate font-medium text-slate-900 group-hover:text-brand-600 dark:text-white">
                                                {{ $user->name }}
                                                @if ($user->is(auth()->user()))<span class="ml-1 text-xs font-normal text-slate-400">(you)</span>@endif
                                            </span>
                                            <span class="block max-w-[14rem] truncate text-xs text-slate-500">{{ $user->email }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td>{{ $user->phone ?: '—' }}</td>
                                <td class="text-center">
                                    <span class="inline-flex min-w-[2rem] justify-center rounded-full px-2 py-0.5 text-xs font-semibold {{ $user->bookings_count ? 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300' : 'bg-slate-100 text-slate-500 dark:bg-slate-800' }}">{{ $user->bookings_count }}</span>
                                </td>
                                <td>
                                    @if ($user->email_verified_at)
                                        <span class="badge badge-green">Verified</span>
                                    @else
                                        <span class="badge badge-gray">Unverified</span>
                                    @endif
                                </td>
                                <td>{{ $user->created_at?->format('M d, Y') }}</td>
                                <td>
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ route('users.show', $user) }}" class="icon-btn" title="View"><x-icon name="eye" class="h-[18px] w-[18px]" /></a>
                                        <a href="{{ route('users.edit', $user) }}" class="icon-btn" title="Edit"><x-icon name="pencil" class="h-[18px] w-[18px]" /></a>
                                        @unless ($user->is(auth()->user()))
                                            <x-delete-button :action="route('users.destroy', $user)" icon="user-minus" label="Deactivate"
                                                             confirm="Deactivate this user? Their bookings will be preserved." />
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($users->hasPages())
                <div class="border-t border-slate-100 px-4 py-3 dark:border-slate-700/60">{{ $users->links() }}</div>
            @endif
        @else
            <x-empty-state icon="users" :title="request('search') ? 'No users found' : 'No users yet'" description="Users who sign up through the app will appear here." />
        @endif
    </div>
</x-app-layout>
