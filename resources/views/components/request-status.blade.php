@props(['domainRequest'])

@php
    $color = match ($domainRequest->status) {
        'submitted' => 'bg-blue-100 text-blue-800',
        'ready', 'forwarded' => 'bg-indigo-100 text-indigo-800',
        'registered', 'renewed' => 'bg-green-100 text-green-800',
        'rejected', 'failed' => 'bg-red-100 text-red-800',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-block whitespace-nowrap rounded-full px-3 py-1 text-xs font-medium $color"]) }}>{{ $domainRequest->statusLabel() }}</span>
