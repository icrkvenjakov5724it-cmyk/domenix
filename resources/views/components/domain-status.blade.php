@props(['domain'])

@php
    $color = match ($domain->status()) {
        'active' => 'bg-green-100 text-green-800',
        'grace' => 'bg-yellow-100 text-yellow-800',
        'pending_deletion' => 'bg-orange-100 text-orange-800',
        'deleted' => 'bg-gray-200 text-gray-700',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-block whitespace-nowrap rounded-full px-3 py-1 text-xs font-medium $color"]) }}>{{ $domain->statusLabel() }}</span>
