{{-- Sidebar contents (rendered inside the <aside> in layouts/app) --}}
@php
    // Har section ke links: [route name, label, icon, active pattern]. Naye modules ke routes
    // abhi ban rahe ho sakte hain, is liye sirf woh links dikhte hain jin ka route exist karta hai.
    $sections = [
        'Learning' => [
            ['categories.index', 'Categories', 'tag', 'categories.*'],
            ['courses.index', 'Courses', 'academic-cap', ['courses.*', 'admin.quizzes.*']],
            ['admin.quiz-results.index', 'Quiz Results', 'chart', 'admin.quiz-results.*'],
        ],
        'Sales' => [
            ['bookings.index', 'Course Bookings', 'calendar', 'bookings.*'],
            ['payments.index', 'Payments', 'credit-card', 'payments.*'],
            ['admin.purchases.index', 'In-App Purchases', 'currency', 'admin.purchases.*'],
        ],
        'Consultations' => [
            ['admin.consultants.index', 'Consultants', 'user-group', 'admin.consultants.*'],
            ['admin.specializations.index', 'Specializations', 'tag', 'admin.specializations.*'],
            ['admin.consultations.index', 'Consultation Bookings', 'video', 'admin.consultations.*'],
        ],
        'Growth' => [
            ['admin.referrals.index', 'Referrals', 'gift', 'admin.referrals.*'],
        ],
        'Community' => [
            ['admin.forum.communities.index', 'Communities', 'chat', 'admin.forum.communities.*'],
            ['admin.forum.reports.index', 'Reports', 'flag', 'admin.forum.reports.*'],
        ],
        'People' => [
            ['users.index', 'Users', 'users', 'users.*'],
            ['profile.edit', 'My Profile', 'user-circle', 'profile.*'],
        ],
        'System' => [
            ['admin.settings.edit', 'Settings', 'cog', 'admin.settings.*'],
            ['admin.pages.index', 'Pages', 'document', 'admin.pages.*'],
        ],
    ];
@endphp

<div class="flex h-20 shrink-0 items-center justify-between px-5">
    <a href="{{ route('dashboard') }}" class="rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300/60">
        <x-application-logo />
    </a>
    <button type="button" @click="sidebarOpen = false" class="icon-btn lg:hidden" aria-label="Close sidebar">
        <x-icon name="x" class="h-5 w-5" />
    </button>
</div>

<nav class="flex-1 space-y-7 overflow-y-auto px-4 pb-6 pt-2">
    <div class="space-y-1">
        <x-sidebar-link :href="route('dashboard')" icon="dashboard" :active="request()->routeIs('dashboard')">Dashboard</x-sidebar-link>
    </div>

    @foreach ($sections as $heading => $links)
        @php $links = array_filter($links, fn ($l) => Route::has($l[0]) && ($l[0] !== 'admin.quiz-results.index' || config('quiz.admin_enabled'))); @endphp
        @if (count($links))
            <div>
                <p class="mb-2 px-4 font-display text-[11px] font-medium uppercase tracking-[0.16em] text-slate-500">{{ $heading }}</p>
                <div class="space-y-1">
                    @foreach ($links as [$route, $label, $icon, $pattern])
                        <x-sidebar-link :href="route($route)" :icon="$icon" :active="request()->routeIs($pattern)">{{ $label }}</x-sidebar-link>
                    @endforeach
                </div>
            </div>
        @endif
    @endforeach
</nav>

<div class="border-t border-white/[0.06] p-4">
    <div class="flex items-center gap-3 rounded-2xl bg-white/[0.04] p-3 ring-1 ring-inset ring-white/[0.06]">
        <span class="avatar h-9 w-9 text-sm">{{ Auth::user()->initials }}</span>
        <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-semibold text-white">{{ Auth::user()->name }}</p>
            <p class="truncate text-xs text-slate-400">{{ Auth::user()->email }}</p>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="icon-btn" title="Log out" aria-label="Log out">
                <x-icon name="logout" class="h-5 w-5" />
            </button>
        </form>
    </div>
</div>
