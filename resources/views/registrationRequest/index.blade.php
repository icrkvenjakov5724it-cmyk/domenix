<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Zahtevi
            </h2>
            @can('create', \App\Models\DomainRequest::class)
                <a href="{{ route('registration-requests.create') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                    + Novi zahtev za registraciju
                </a>
            @endcan
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-gray-500">
                            <tr>
                                <th scope="col" class="px-6 py-3 font-medium">Broj</th>
                                <th scope="col" class="px-6 py-3 font-medium">Domen</th>
                                <th scope="col" class="px-6 py-3 font-medium">Tip</th>
                                <th scope="col" class="px-6 py-3 font-medium">Status</th>
                                <th scope="col" class="px-6 py-3 font-medium">Datum podnošenja</th>
                                <th scope="col" class="px-6 py-3 font-medium text-right">Akcije</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 text-gray-900">
                            @forelse ($domainRequests as $domainRequest)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap">#{{ $domainRequest->id }}</td>
                                    <td class="px-6 py-4 font-medium">{{ $domainRequest->fullName() }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap">{{ $domainRequest->typeLabel() }}</td>
                                    <td class="px-6 py-4"><x-request-status :domain-request="$domainRequest" /></td>
                                    <td class="px-6 py-4 whitespace-nowrap">{{ $domainRequest->submitted_at->format('d.m.Y.') }}</td>
                                    <td class="px-6 py-4 text-right">
                                        <a href="{{ route('registration-requests.show', $domainRequest) }}" class="text-indigo-600 hover:text-indigo-900" aria-label="Prikaži zahtev #{{ $domainRequest->id }}">Prikaži</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-8 text-center text-gray-500">Nemate podnetih zahteva.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-4 px-4 sm:px-0">
                {{ $domainRequests->links('pagination.default') }}
            </div>
        </div>
    </div>
</x-app-layout>
