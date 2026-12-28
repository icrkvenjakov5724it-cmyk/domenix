<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Zahtev #{{ $domainRequest->id }}
            </h2>
            <x-request-status :domain-request="$domainRequest" />
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto space-y-6 sm:px-6 lg:px-8">
            <x-flash-messages error-key="request" />

            @include('registrationRequest._details')

            @include('registrationRequest._history')

            <a href="{{ route('registration-requests.index') }}" class="inline-block px-4 text-sm text-gray-600 underline hover:text-gray-900 sm:px-0">Nazad na listu</a>
        </div>
    </div>
</x-app-layout>
