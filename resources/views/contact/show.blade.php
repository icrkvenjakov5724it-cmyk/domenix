@php
    $details = [
        'Tip lica' => $contact->typeLabel(),
        ...($contact->isCompany() ? [
            'Naziv firme' => $contact->company_name,
            'Matični ili drugi identifikacioni broj' => $contact->registration_number,
            'Osoba za kontakt' => $contact->personName(),
        ] : [
            'Ime i prezime' => $contact->personName(),
        ]),
        ...(Auth::user()->isOperator() ? ['Naručilac' => $contact->customer->name] : []),
        'Ulica i broj' => $contact->street,
        'Poštanski broj i grad' => $contact->postal_code.' '.$contact->city,
        'Država' => $contact->country,
        'E-adresa' => $contact->email,
        'Telefon' => $contact->phone,
        'Poslednja izmena' => collect([$contact->updated_at?->format('d.m.Y.'), $contact->updatedBy?->name])->filter()->implode(', '),
        'Korišćen u zahtevima' => $requestsCount,
        'Korišćen na domenima' => $domainsCount,
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $contact->displayName() }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <x-flash-messages error-key="contact" />

            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <dl class="grid max-w-3xl grid-cols-1 gap-6 sm:grid-cols-2">
                    @foreach ($details as $label => $value)
                        <div>
                            <dt class="text-sm text-gray-500">{{ $label }}</dt>
                            <dd class="mt-1 break-words text-gray-900">{{ $value === null || $value === '' ? '—' : $value }}</dd>
                        </div>
                    @endforeach
                </dl>

                <div class="mt-8 flex items-center gap-4 text-sm">
                    <a href="{{ route('contacts.edit', $contact) }}" class="text-indigo-600 hover:text-indigo-900">Izmeni</a>
                    <a href="{{ route('contacts.index') }}" class="text-gray-600 underline hover:text-gray-900">Nazad na listu</a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
