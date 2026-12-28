@props(['hostnames'])

@if ($hostnames === [])
    <x-no-name-servers-warning {{ $attributes }} />
@else
    <ol {{ $attributes->merge(['class' => 'list-inside list-decimal space-y-1 break-words text-gray-900']) }}>
        @foreach ($hostnames as $hostname)
            <li>{{ $hostname }}</li>
        @endforeach
    </ol>
@endif
