@props(['status'])

@php
    $value = strtolower((string) $status);
    $color = match ($value) {
        'paid', 'succeeded', 'completed', 'active', 'success', 'confirmed', 'approved', 'resolved', 'published' => 'badge-green',
        'pending', 'in_progress', 'processing', 'draft', 'refund_pending', 'upcoming' => 'badge-yellow',
        'cancelled', 'canceled', 'failed', 'inactive', 'refunded', 'removed', 'banned' => 'badge-red',
        'not_started', 'dismissed', 'hidden' => 'badge-gray',
        'free', 'unpaid' => 'badge-blue',
        default => 'badge-gray',
    };
    $label = $value === '' ? 'N/A' : ucwords(str_replace('_', ' ', $value));
@endphp

<span {{ $attributes->merge(['class' => "badge $color"]) }}>{{ $slot->isEmpty() ? $label : $slot }}</span>
