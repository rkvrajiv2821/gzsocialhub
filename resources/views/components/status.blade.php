@props(['value'])
@php
    $raw = $value instanceof \BackedEnum ? $value->value : $value;
    $color = match ($raw) {
        'published', 'success', 'approved', 'connected', 'reconciled_published' => 'bg-green-100 text-green-800',
        'failed', 'rejected', 'blocked', 'error' => 'bg-red-100 text-red-800',
        'needs_reconciliation', 'unknown', 'pending_approval' => 'bg-amber-100 text-amber-900',
        'scheduled', 'publishing', 'processing' => 'bg-sky-100 text-sky-800',
        default => '',
    };
@endphp
<span class="badge {{ $color }}">{{ ucwords(str_replace('_', ' ', $raw)) }}</span>
