@php
    $details = [
        'Naziv domena' => $domainRequest->fullName(),
        'Tip' => $domainRequest->typeLabel(),
        'Period' => \App\Models\DomainRequest::yearsLabel($domainRequest->years),
        'Datum podnošenja' => $domainRequest->submitted_at->format('d.m.Y.'),
        'Podnosilac' => $domainRequest->submittedBy->name,
    ];
    [$reasonTitle, $reason] = match ($domainRequest->status) {
        'rejected' => ['Obrazloženje odbijanja', $domainRequest->rejection_reason],
        'failed' => ['Razlog neuspeha', $domainRequest->failure_reason],
        default => [null, null],
    };
    $cardClass = 'p-4 sm:p-8 bg-white shadow sm:rounded-lg';
@endphp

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

            @if ($reason)
                <section class="border-l-4 border-red-500 bg-red-50 p-4 text-red-800 sm:px-8">
                    <h3 class="font-medium">{{ $reasonTitle }}</h3>
                    <p class="mt-1 whitespace-pre-line break-words">{{ $reason }}</p>
                </section>
            @endif

            <section class="{{ $cardClass }}">
                <dl class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($details as $label => $value)
                        <div>
                            <dt class="text-sm text-gray-500">{{ $label }}</dt>
                            <dd class="mt-1 break-words text-gray-900">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            {{-- A renewal does not change the contacts or the name servers. --}}
            @if ($domainRequest->type === 'registration')
                <section class="{{ $cardClass }}">
                    <h3 class="text-lg font-medium text-gray-900">Kontakti</h3>
                    <div class="mt-4 overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead>
                                <tr class="text-gray-500">
                                    <th scope="col" class="py-2 pe-4 text-left font-medium">Kontakt</th>
                                    @foreach (\App\Models\RequestPartyRole::ROLE_LABELS as $roleLabel)
                                        <th scope="col" class="px-2 py-2 text-center font-medium">{{ $roleLabel }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @foreach ($domainRequest->requestParties as $party)
                                    <tr>
                                        <th scope="row" class="py-3 pe-4 text-left font-normal text-gray-500">
                                            <span class="block font-medium text-gray-900">{{ $party->displayName() }}</span>
                                            @if ($party->displayName() !== $party->personName())
                                                <span class="block">{{ $party->personName() }}</span>
                                            @endif
                                            <span class="block">{{ $party->email }}</span>
                                            <span class="block">{{ $party->phone }}</span>
                                        </th>
                                        @foreach (\App\Models\RequestPartyRole::ROLE_LABELS as $role => $roleLabel)
                                            <td class="px-2 py-3 text-center text-indigo-700">
                                                @if ($party->requestPartyRoles->contains('role', $role))
                                                    <span role="img" aria-label="{{ $roleLabel }}">✓</span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="{{ $cardClass }}">
                    <h3 class="text-lg font-medium text-gray-900">DNS serveri</h3>
                    @if ($domainRequest->requestNameServers->isEmpty())
                        <x-no-name-servers-warning class="mt-4" />
                    @else
                        <ol class="mt-4 list-inside list-decimal space-y-1 break-words text-gray-900">
                            @foreach ($domainRequest->requestNameServers as $nameServer)
                                <li>{{ $nameServer->hostname }}</li>
                            @endforeach
                        </ol>
                    @endif
                </section>
            @endif

            <section class="{{ $cardClass }}">
                <h3 class="text-lg font-medium text-gray-900">Istorija obrade</h3>
                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                        <thead>
                            <tr class="text-gray-500">
                                <th scope="col" class="py-2 pe-4 font-medium">Datum i vreme</th>
                                <th scope="col" class="px-4 py-2 font-medium">Radnja</th>
                                <th scope="col" class="px-4 py-2 font-medium">Status</th>
                                <th scope="col" class="px-4 py-2 font-medium">Ko</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 text-gray-900">
                            @foreach ($domainRequest->processingLogs as $log)
                                <tr>
                                    <td class="whitespace-nowrap py-3 pe-4">{{ $log->created_at->format('d.m.Y. H:i') }}</td>
                                    <td class="px-4 py-3">{{ $log->actionLabel() }}</td>
                                    <td class="px-4 py-3">{{ collect([$log->from_status, $log->to_status])->filter()->map($domainRequest->statusLabel(...))->implode(' → ') ?: '—' }}</td>
                                    <td class="px-4 py-3">{{ $log->user->name }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <a href="{{ route('registration-requests.index') }}" class="inline-block px-4 text-sm text-gray-600 underline hover:text-gray-900 sm:px-0">Nazad na listu</a>
        </div>
    </div>
</x-app-layout>
