@props(['href', 'icon', 'active' => false])

<a href="{{ $href }}"
   {{ $attributes->merge(['class' => 'group flex items-center gap-3 rounded-full px-4 py-2.5 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300/60 ' . ($active
        ? 'bg-brand-300 text-slate-950 shadow-sm shadow-brand-300/20'
        : 'text-slate-300 hover:bg-white/[0.06] hover:text-white')]) }}
   @if($active) aria-current="page" @endif>
    <x-icon :name="$icon" class="h-5 w-5 shrink-0 {{ $active ? 'text-slate-950' : 'text-slate-400 group-hover:text-brand-300' }}" />
    <span class="truncate">{{ $slot }}</span>
</a>
