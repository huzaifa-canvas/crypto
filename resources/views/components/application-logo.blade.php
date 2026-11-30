{{--
    Brand mark: gold lion + "Billions Crypto Academy" wordmark (public/images).
    Props: `wordmark` (text dikhana hai ya nahi), `stacked` (login page: poora logo, lion + naam + tagline).
    `dark` prop purane calls ke liye rakha hai (panel ab hamesha dark hai).
--}}
@props(['wordmark' => true, 'dark' => true, 'stacked' => false])

@if ($stacked)
    <img {{ $attributes->merge(['class' => 'mx-auto h-auto w-64 max-w-full']) }}
         src="{{ asset('images/logo.png') }}" alt="Billions Crypto Academy — Empowering wealth, one block at a time"
         width="261" height="148">
@else
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-3']) }}>
        <img src="{{ asset('images/lion.png') }}" alt="{{ $wordmark ? '' : 'Billions Crypto Academy' }}"
             class="h-10 w-auto shrink-0" width="135" height="101">

        @if ($wordmark)
            <span class="leading-tight">
                <span class="block font-display text-[13px] font-semibold uppercase tracking-wider text-brand-300">
                    Billions Crypto Academy
                </span>
                <span class="block text-[10px] font-medium uppercase tracking-[0.18em] text-brand-200/70">
                    Admin Console
                </span>
            </span>
        @endif
    </span>
@endif
