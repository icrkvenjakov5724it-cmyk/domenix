{{-- Needs $domain with its roles and contacts; the operator's page also sets $forOperator. --}}
@php
    $forOperator ??= false;
    $details = [
        ...($forOperator ? ['Naručilac' => $domain->customer->name] : []),
        'Naziv domena' => $domain->fullName(),
        'Datum registracije' => $domain->registered_at->format('d.m.Y.'),
        'Datum isteka' => $domain->expires_at->format('d.m.Y.'),
        'Registar' => $domain->registrar_name,
        'DNS aktivan' => $domain->dns_active ? 'Da' : 'Ne',
        ...($domain->deleted_from_registry_at ? ['Obrisan iz registra' => $domain->deleted_from_registry_at->format('d.m.Y.')] : []),
        ...($forOperator && $domain->deletedFromRegistryBy ? ['Brisanje evidentirao/la' => $domain->deletedFromRegistryBy->name] : []),
    ];
    $sent = $domain->lastSentSnapshot();
    $requests = $domain->requests()->latest('submitted_at')->latest('id')->get();
    $cardClass = 'p-4 sm:p-8 bg-white shadow sm:rounded-lg';
@endphp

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

@if ($sent && $domain->differsFrom($sent))
    <p class="rounded-md border border-yellow-300 bg-yellow-50 px-4 py-3 text-sm text-yellow-800">
        Podaci u imeniku se razlikuju od podataka poslatih registru.
    </p>
@endif

<section class="{{ $cardClass }}">
    <h3 class="text-lg font-medium text-gray-900">Podaci iz imenika</h3>
    <p class="mt-1 text-sm text-gray-500">Trenutni podaci kontakata ovog domena.</p>
    <x-request-parties class="mt-4" :parties="$domain->parties()" detailed />
</section>

<section class="{{ $cardClass }}">
    <h3 class="text-lg font-medium text-gray-900">Podaci poslati registru</h3>
    @if ($sent)
        <p class="mt-1 text-sm text-gray-500">Poslednji podaci koji su poslati registru. Finansijski kontakt se ne šalje.</p>
        <x-request-parties
            class="mt-4"
            :parties="$sent->parties()"
            :roles="\Illuminate\Support\Arr::only(\App\Models\RequestPartyRole::ROLE_LABELS, \App\Services\SnapshotRecorder::SENT_ROLES)"
            detailed
        />
        <h4 class="mt-6 font-medium text-gray-900">DNS serveri</h4>
        @if ($domain->status() === 'deleted' && $sent->payload['name_servers'] === [])
            <p class="mt-2 text-gray-900">Nema DNS servera.</p>
        @else
            <x-request-name-servers class="mt-2" :hostnames="$sent->payload['name_servers']" />
        @endif
    @else
        <p class="mt-1 text-sm text-gray-500">Nema sačuvanih podataka o slanju.</p>
    @endif
</section>

<section class="{{ $cardClass }}">
    <h3 class="text-lg font-medium text-gray-900">Zahtevi za ovaj domen</h3>
    <div class="mt-4 overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
            <thead>
                <tr class="text-gray-500">
                    <th scope="col" class="py-2 pe-4 font-medium">Broj</th>
                    <th scope="col" class="px-4 py-2 font-medium">Tip</th>
                    <th scope="col" class="px-4 py-2 font-medium">Status</th>
                    <th scope="col" class="px-4 py-2 font-medium">Datum podnošenja</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 text-gray-900">
                @foreach ($requests as $domainRequest)
                    <tr>
                        <td class="py-3 pe-4">
                            <a href="{{ route($forOperator ? 'review-requests.show' : 'registration-requests.show', $domainRequest) }}" class="text-indigo-600 hover:text-indigo-900" aria-label="Prikaži zahtev #{{ $domainRequest->id }}">#{{ $domainRequest->id }}</a>
                        </td>
                        <td class="px-4 py-3">{{ $domainRequest->typeLabel() }}</td>
                        <td class="px-4 py-3"><x-request-status :domain-request="$domainRequest" /></td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $domainRequest->submitted_at->format('d.m.Y.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
