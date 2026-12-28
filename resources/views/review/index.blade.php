<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Zahtevi
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto space-y-6 sm:px-6 lg:px-8">
            <form method="GET" action="{{ route('review-requests.index') }}" class="bg-white p-4 shadow-sm sm:rounded-lg sm:px-6">
                <fieldset>
                    <legend class="text-sm font-medium text-gray-700">Status</legend>
                    <div class="mt-3 flex flex-wrap items-center gap-x-6 gap-y-3 text-sm text-gray-900">
                        @foreach (\App\Models\DomainRequest::STATUS_LABELS as $status => $label)
                            <label class="inline-flex items-center gap-2">
                                <input type="checkbox" name="status[]" value="{{ $status }}" @checked(in_array($status, $statuses, true)) class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                                {{ $status === 'failed' ? 'Registracija ili produženje neuspešno' : $label }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <div class="mt-4 flex flex-wrap items-center gap-4">
                    <x-primary-button>Filtriraj</x-primary-button>
                    <a href="{{ route('review-requests.index') }}" class="text-sm text-gray-600 underline hover:text-gray-900">Poništi filter</a>
                </div>
            </form>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-gray-500">
                            <tr>
                                <th scope="col" class="px-6 py-3 font-medium">Broj</th>
                                <th scope="col" class="px-6 py-3 font-medium">Domen</th>
                                <th scope="col" class="px-6 py-3 font-medium">Naručilac</th>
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
                                    <td class="px-6 py-4">{{ $domainRequest->customer->name }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap">{{ $domainRequest->typeLabel() }}</td>
                                    <td class="px-6 py-4"><x-request-status :domain-request="$domainRequest" /></td>
                                    <td class="px-6 py-4 whitespace-nowrap">{{ $domainRequest->submitted_at->format('d.m.Y.') }}</td>
                                    <td class="px-6 py-4 text-right">
                                        <a href="{{ route('review-requests.show', $domainRequest) }}" class="text-indigo-600 hover:text-indigo-900" aria-label="Prikaži zahtev #{{ $domainRequest->id }}">Prikaži</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-8 text-center text-gray-500">Nema zahteva sa izabranim statusom.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="px-4 sm:px-0">
                {{ $domainRequests->links('pagination.default') }}
            </div>
        </div>
    </div>
</x-app-layout>
