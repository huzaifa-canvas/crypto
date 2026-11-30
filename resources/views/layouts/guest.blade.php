<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ? strip_tags($title) . ' · ' : '' }}{{ config('app.name') === 'Laravel' ? 'Billions Crypto Academy' : config('app.name') }}</title>
        @include('partials.favicon')

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700&display=swap" rel="stylesheet">
        <link href="https://api.fontshare.com/v2/css?f[]=clash-display@500,600&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="h-full font-sans antialiased">
        <div class="relative flex min-h-full flex-col items-center justify-center overflow-hidden px-5 py-12 sm:px-8">
            {{-- Soft gold glow, app ke onboarding jaisa --}}
            <div class="pointer-events-none absolute left-1/2 top-0 h-80 w-[36rem] -translate-x-1/2 rounded-full bg-brand-300/10 blur-3xl" aria-hidden="true"></div>

            <div class="relative w-full max-w-md">
                <div class="mb-10 flex justify-center">
                    <a href="/" aria-label="Home"><x-application-logo stacked /></a>
                </div>

                <div class="text-center">
                    @if ($title)
                        <h1 class="text-3xl font-semibold sm:text-4xl">{{ $title }}</h1>
                    @endif
                    @if ($subtitle)
                        <p class="mt-2 text-sm text-slate-300">{{ $subtitle }}</p>
                    @endif
                </div>

                <div class="mt-8">
                    {{ $slot }}
                </div>

                <p class="mt-12 text-center text-xs text-slate-500">
                    &copy; {{ date('Y') }} Billions Crypto Academy · Admin Console
                </p>
            </div>
        </div>
    </body>
</html>
