{{-- Consultation booking / payment status badge. Expects $value --}}
@php
    $value = (string) $value;
    $color = match ($value) {
        'confirmed', 'paid' => 'badge-green',
        'completed' => 'badge-blue',
        'pending', 'refund_pending' => 'badge-yellow',
        'cancelled', 'failed' => 'badge-red',
        'refunded' => 'badge-indigo',
        'credited' => 'badge-blue',
        default => 'badge-gray',
    };
@endphp
<span class="badge {{ $color }}">{{ $value === '' ? 'N/A' : ucwords(str_replace('_', ' ', $value)) }}</span>
