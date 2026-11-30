{{-- Label + input slot + hint + validation error for one form field --}}
@props(['label' => null, 'for' => null, 'name' => null, 'required' => false, 'hint' => null])

@php $errorKey = $name ?? $for; @endphp

<div {{ $attributes }}>
    @if ($label)
        <label @if($for) for="{{ $for }}" @endif class="form-label">
            {{ $label }} @if($required)<span class="req">*</span>@endif
        </label>
    @endif

    {{ $slot }}

    @if ($errorKey && $errors->has($errorKey))
        <p class="form-error">{{ $errors->first($errorKey) }}</p>
    @elseif ($hint)
        <p class="form-hint">{{ $hint }}</p>
    @endif
</div>
