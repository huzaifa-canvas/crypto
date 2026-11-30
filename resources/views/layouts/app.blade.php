<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ? $title . ' · ' : '' }}{{ config('app.name') === 'Laravel' ? 'Billions Crypto Academy' : config('app.name') }}</title>
        @include('partials.favicon')

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700&display=swap" rel="stylesheet">
        <link href="https://api.fontshare.com/v2/css?f[]=clash-display@500,600&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('head')
    </head>
    <body class="h-full font-sans antialiased">
        <div x-data="{ sidebarOpen: false }" @keydown.escape.window="sidebarOpen = false" class="min-h-full">

            {{-- Mobile sidebar backdrop --}}
            <div x-cloak x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false"
                 class="fixed inset-0 z-40 bg-black/60 backdrop-blur-sm lg:hidden"></div>

            {{-- Sidebar --}}
            <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
                   class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col border-r border-white/[0.06] bg-slate-900/95 backdrop-blur transition-transform duration-200 ease-out lg:translate-x-0">
                @include('layouts.navigation')
            </aside>

            {{-- Main column --}}
            <div class="lg:pl-72">
                {{-- Top bar --}}
                <header class="sticky top-0 z-30 border-b border-white/[0.06] bg-slate-950/80 backdrop-blur">
                    <div class="flex h-16 items-center gap-3 px-4 sm:px-6 lg:px-8">
                        <button type="button" @click="sidebarOpen = true" class="icon-btn -ml-1 lg:hidden" aria-label="Open sidebar">
                            <x-icon name="menu" class="h-6 w-6" />
                        </button>

                        <div class="min-w-0 flex-1">
                            @if (isset($header))
                                {{ $header }}
                            @else
                                @if ($title)
                                    <h1 class="truncate font-display text-base font-medium uppercase tracking-wide text-white lg:hidden">{{ $title }}</h1>
                                @endif
                                <p class="hidden items-center gap-2 text-sm text-slate-400 lg:flex">
                                    <x-icon name="calendar" class="h-4 w-4 text-brand-300" /> {{ now()->format('l, F j, Y') }}
                                </p>
                            @endif
                        </div>

                        {{-- User menu --}}
                        <x-dropdown align="right" width="56">
                            <x-slot name="trigger">
                                <button class="flex items-center gap-2.5 rounded-full py-1.5 pl-1.5 pr-3 transition hover:bg-white/[0.06]">
                                    <span class="avatar h-8 w-8 text-xs">{{ Auth::user()->initials }}</span>
                                    <span class="hidden text-left sm:block">
                                        <span class="block text-sm font-semibold leading-tight text-slate-900 dark:text-white">{{ Auth::user()->name }}</span>
                                        <span class="block text-xs leading-tight text-brand-300">Administrator</span>
                                    </span>
                                    <x-icon name="chevron-down" class="hidden h-4 w-4 text-slate-400 sm:block" />
                                </button>
                            </x-slot>

                            <x-slot name="content">
                                <div class="border-b border-slate-100 px-4 py-3 dark:border-slate-600">
                                    <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ Auth::user()->name }}</p>
                                    <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ Auth::user()->email }}</p>
                                </div>
                                <x-dropdown-link :href="route('profile.edit')">
                                    <x-icon name="user-circle" class="h-4 w-4" /> {{ __('My Profile') }}
                                </x-dropdown-link>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="flex w-full items-center gap-2 px-4 py-2 text-start text-sm text-rose-600 transition hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10">
                                        <x-icon name="logout" class="h-4 w-4" /> {{ __('Log Out') }}
                                    </button>
                                </form>
                            </x-slot>
                        </x-dropdown>
                    </div>
                </header>

                {{-- Page content --}}
                <main class="px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                    <div class="mx-auto max-w-7xl">
                        @if ($title && ! isset($header))
                            <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                                <div>
                                    @isset($breadcrumb)
                                        <div class="mb-1 text-sm text-slate-500 dark:text-slate-400">{{ $breadcrumb }}</div>
                                    @endisset
                                    <h2 class="font-display text-2xl font-semibold uppercase tracking-wide text-white sm:text-3xl">{{ $title }}</h2>
                                    @if ($subtitle)
                                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $subtitle }}</p>
                                    @endif
                                </div>
                                @isset($actions)
                                    <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
                                @endisset
                            </div>
                        @endif

                        <x-flash />

                        @isset($slot)
                            {{ $slot }}
                        @endisset
                        @yield('content')
                    </div>
                </main>
            </div>
        </div>

        @stack('scripts')
    </body>
</html>
