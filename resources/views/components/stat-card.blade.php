{{-- App ke "COURSES 02 In-Progress" tiles jaisa: uppercase white label, gold value, muted hint --}}
@props(['label', 'value', 'icon', 'color' => 'brand', 'hint' => null, 'href' => null])

@php
    $tones = [
        'brand'   => 'bg-brand-300/10 text-brand-300 ring-brand-300/20',
        'emerald' => 'bg-emerald-500/10 text-emerald-300 ring-emerald-400/20',
        'amber'   => 'bg-amber-500/10 text-amber-300 ring-amber-400/20',
        'sky'     => 'bg-sky-500/10 text-sky-300 ring-sky-400/20',
        'rose'    => 'bg-rose-500/10 text-rose-300 ring-rose-400/20',
        'violet'  => 'bg-violet-500/10 text-violet-300 ring-violet-400/20',
    ];
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'card card-body flex items-start gap-4 transition hover:-translate-y-0.5 hover:ring-brand-300/30 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300/60']) }}>
    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl ring-1 ring-inset {{ $tones[$color] ?? $tones['brand'] }}">
        <x-icon :name="$icon" class="h-6 w-6" />
    </span>
    <div class="min-w-0">
        <p class="font-display text-sm font-medium uppercase tracking-wide text-white">{{ $label }}</p>
        <p class="mt-1 text-2xl font-bold tracking-tight text-brand-300">{{ $value }}</p>
        @if ($hint)
            <p class="mt-1 text-xs text-slate-400">{{ $hint }}</p>
        @endif
    </div>
</{{ $tag }}>
