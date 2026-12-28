<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-4">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ $domain->fullName() }}
                </h2>
                <x-domain-status :domain="$domain" />
            </div>
            @if ($renewalProblem === null)
                <a href="{{ route('domains.renew', $domain) }}" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                    Produži registraciju
                </a>
            @endif
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto space-y-6 sm:px-6 lg:px-8">
            @if ($renewalProblem !== null)
                <p class="rounded-md border border-gray-300 bg-white px-4 py-3 text-sm text-gray-700">{{ $renewalProblem }}</p>
            @endif

            @include('domain._details')

            <a href="{{ route('domains.index') }}" class="inline-block px-4 text-sm text-gray-600 underline hover:text-gray-900 sm:px-0">Nazad na listu</a>
        </div>
    </div>
</x-app-layout>
