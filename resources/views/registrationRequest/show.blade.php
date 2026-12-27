@php
    $details = [
        'Broj zahteva' => '#'.$domainRequest->id,
        'Naziv domena' => $domainRequest->fullName(),
        'Status' => $domainRequest->statusLabel(),
        'Datum podnošenja' => $domainRequest->submitted_at->format('d.m.Y.'),
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Zahtev za registraciju #{{ $domainRequest->id }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <x-flash-messages error-key="request" />

            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <dl class="grid max-w-3xl grid-cols-1 gap-6 sm:grid-cols-2">
                    @foreach ($details as $label => $value)
                        <div>
                            <dt class="text-sm text-gray-500">{{ $label }}</dt>
                            <dd class="mt-1 break-words text-gray-900">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </div>
    </div>
</x-app-layout>
