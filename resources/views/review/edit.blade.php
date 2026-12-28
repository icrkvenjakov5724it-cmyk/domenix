@php
    $cardClass = 'p-4 sm:p-8 bg-white shadow sm:rounded-lg';
    $nameServers = old('name_servers', $domainRequest->requestNameServers->pluck('hostname')->all());
    $nameServers = array_filter(is_array($nameServers) ? $nameServers : [], is_string(...));
    $nameServers = array_slice(array_pad(array_values($nameServers), 4, ''), 0, 4);
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Ispravka podataka: zahtev #{{ $domainRequest->id }}
            </h2>
            <x-request-status :domain-request="$domainRequest" />
        </div>
    </x-slot>

    <div class="py-12">
        <form method="POST" action="{{ route('review-requests.update', $domainRequest) }}" class="max-w-7xl mx-auto space-y-6 sm:px-6 lg:px-8">
            @csrf
            @method('PUT')

            @if ($errors->any())
                <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                    Podaci nisu sačuvani. Ispravite označena polja.
                </div>
            @endif

            <p class="px-4 text-sm text-gray-600 sm:px-0">
                {{ $domainRequest->fullName() }}, {{ \App\Models\DomainRequest::yearsLabel($domainRequest->years) }}.
                Ispravka važi samo za ovaj zahtev; imenik kontakata se ne menja.
            </p>

            @foreach ($domainRequest->requestParties as $party)
                <section class="{{ $cardClass }}" aria-labelledby="party_{{ $party->id }}">
                    <h3 id="party_{{ $party->id }}" class="text-lg font-medium text-gray-900">
                        {{ \App\Models\RequestPartyRole::labels($party->requestPartyRoles->sortBy('id')->pluck('role')) }}
                    </h3>
                    <div class="mt-6 max-w-xl">
                        <x-input-error :messages="$errors->get('parties.'.$party->id)" class="mb-4" />
                        @include('contact._fields', ['contact' => $party, 'group' => 'parties.'.$party->id])
                    </div>
                </section>
            @endforeach

            <section class="{{ $cardClass }}" aria-labelledby="name_servers">
                <h3 id="name_servers" class="text-lg font-medium text-gray-900">DNS serveri</h3>
                <p class="mt-1 text-sm text-gray-500">Unesite od 2 do 4 servera, npr. ns1.primer.rs, ili ostavite sva polja prazna.</p>
                <x-input-error :messages="$errors->get('name_servers')" class="mt-4 break-words" />
                <div class="mt-6 grid max-w-xl grid-cols-1 gap-6 sm:grid-cols-2">
                    @foreach ($nameServers as $index => $nameServer)
                        <div>
                            <x-input-label for="name_server_{{ $index }}" value="DNS server {{ $index + 1 }}" />
                            <x-text-input id="name_server_{{ $index }}" name="name_servers[]" type="text" class="mt-1 block w-full" :value="$nameServer" autocapitalize="none" spellcheck="false" />
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="{{ $cardClass }}">
                <div class="max-w-xl">
                    <x-input-label for="note" value="Napomena (nije obavezna)" />
                    <textarea id="note" name="note" rows="3" maxlength="1000" aria-describedby="note_help" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('note') }}</textarea>
                    <p id="note_help" class="mt-1 text-sm text-gray-500">Napomenu vide samo operateri. Klijent vidi listu izmena.</p>
                    <x-input-error :messages="$errors->get('note')" class="mt-2" />

                    <div class="mt-6 flex items-center gap-4">
                        <x-primary-button>Sačuvaj</x-primary-button>
                        <a href="{{ route('review-requests.show', $domainRequest) }}" class="text-sm text-gray-600 underline hover:text-gray-900">Odustani</a>
                    </div>
                </div>
            </section>
        </form>
    </div>
</x-app-layout>
