<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $page->title }} · Billions Crypto Academy</title>
        @include('partials.favicon')
        <meta name="description" content="{{ Str::limit(strip_tags((string) $page->content), 155) }}">

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700&display=swap" rel="stylesheet">
        <link href="https://api.fontshare.com/v2/css?f[]=clash-display@500,600&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css'])
    </head>
    <body class="min-h-full font-sans antialiased">
        <div class="relative overflow-hidden">
            <div class="pointer-events-none absolute left-1/2 top-0 h-80 w-[36rem] -translate-x-1/2 rounded-full bg-brand-300/10 blur-3xl" aria-hidden="true"></div>

            <header class="relative mx-auto flex max-w-3xl items-center gap-3 px-5 pt-8 sm:px-8">
                <x-application-logo :wordmark="false" />
                <span class="font-display text-[13px] font-semibold uppercase tracking-wider text-brand-300">Billions Crypto Academy</span>
            </header>

            <main class="relative mx-auto max-w-3xl px-5 pb-16 pt-10 sm:px-8">
                <h1 class="font-display text-3xl font-semibold text-white sm:text-4xl">{{ $page->title }}</h1>
                <p class="mt-2 text-sm text-slate-400">Last updated {{ $page->updated_at?->format('F j, Y') }}</p>

                <article class="mt-8 rounded-2xl bg-white/[0.03] p-6 ring-1 ring-white/10 sm:p-8">
                    @forelse ($blocks as $block)
                        @switch($block['type'])
                            @case('heading')
                                <h2 class="mb-3 mt-8 font-display text-lg font-semibold text-brand-300 first:mt-0">{{ $block['text'] }}</h2>
                                @break
                            @case('question')
                                <h3 class="mb-2 mt-6 font-semibold text-white first:mt-0">{{ $block['text'] }}</h3>
                                @break
                            @case('list')
                                <ul class="mb-4 list-disc space-y-1.5 pl-5 text-[15px] leading-relaxed text-slate-300 marker:text-brand-300">
                                    @foreach ($block['items'] as $item)
                                        <li>{{ $item }}</li>
                                    @endforeach
                                </ul>
                                @break
                            @default
                                <p class="mb-4 text-[15px] leading-relaxed text-slate-300">
                                    @foreach ($block['lines'] as $line)
                                        {{ $line }}@if (!$loop->last)<br>@endif
                                    @endforeach
                                </p>
                        @endswitch
                    @empty
                        <p class="text-slate-400">This page has no content yet.</p>
                    @endforelse
                </article>

                @if ($others->isNotEmpty())
                    <nav class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm">
                        @foreach ($others as $other)
                            <a href="{{ route('pages.show', $other->slug) }}" class="font-medium text-brand-300 hover:text-brand-200">{{ $other->title }} &rarr;</a>
                        @endforeach
                    </nav>
                @endif
            </main>

            <footer class="relative border-t border-white/10 py-6 text-center text-xs text-slate-500">
                &copy; {{ date('Y') }} Billions Crypto Academy
            </footer>
        </div>
    </body>
</html>
