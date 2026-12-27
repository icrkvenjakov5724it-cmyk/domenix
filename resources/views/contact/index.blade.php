<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Kontakti
            </h2>
            @can('create', \App\Models\Contact::class)
                <a href="{{ route('contacts.create') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                    Novi kontakt
                </a>
            @endcan
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <x-flash-messages error-key="contact" />

            {{-- Only operators get the list of customers. --}}
            @isset($customers)
                <form method="GET" action="{{ route('contacts.index') }}" class="mb-4 flex flex-wrap items-end gap-4 px-4 sm:px-0">
                    <div>
                        <x-input-label for="customer_id" value="Naručilac" />
                        <select
                            id="customer_id"
                            name="customer_id"
                            class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">Svi naručioci</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}" @selected($selectedCustomerId === $customer->id)>{{ $customer->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-secondary-button type="submit">Filtriraj</x-secondary-button>
                    @if ($selectedCustomerId)
                        <a href="{{ route('contacts.index') }}" class="py-2 text-sm text-gray-600 underline hover:text-gray-900">Poništi filter</a>
                    @endif
                </form>
            @endisset

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-gray-500">
                            <tr>
                                <th scope="col" class="px-6 py-3 font-medium">Kontakt</th>
                                <th scope="col" class="px-6 py-3 font-medium">Tip lica</th>
                                @isset($customers)
                                    <th scope="col" class="px-6 py-3 font-medium">Naručilac</th>
                                @endisset
                                <th scope="col" class="px-6 py-3 font-medium">E-adresa</th>
                                <th scope="col" class="px-6 py-3 font-medium">Telefon</th>
                                <th scope="col" class="px-6 py-3 font-medium">Grad</th>
                                <th scope="col" class="px-6 py-3 font-medium text-right">Akcije</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 text-gray-900">
                            @forelse ($contacts as $contact)
                                <tr>
                                    <td class="px-6 py-4">
                                        <div class="font-medium">{{ $contact->displayName() }}</div>
                                        @if ($contact->displayName() !== $contact->personName())
                                            <div class="text-gray-500">{{ $contact->personName() }}</div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">{{ $contact->typeLabel() }}</td>
                                    @isset($customers)
                                        <td class="px-6 py-4">{{ $contact->customer->name }}</td>
                                    @endisset
                                    <td class="px-6 py-4">{{ $contact->email }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap">{{ $contact->phone }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap">{{ $contact->city }}</td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center justify-end gap-4">
                                            <a href="{{ route('contacts.show', $contact) }}" class="text-indigo-600 hover:text-indigo-900">Prikaži</a>
                                            <a href="{{ route('contacts.edit', $contact) }}" class="text-indigo-600 hover:text-indigo-900">Izmeni</a>
                                            <form method="POST" action="{{ route('contacts.destroy', $contact) }}" onsubmit="return confirm(@js('Da li sigurno želite da obrišete kontakt „'.$contact->displayName().'“?'))">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:text-red-900">Obriši</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ isset($customers) ? 7 : 6 }}" class="px-6 py-8 text-center text-gray-500">Nema kontakata.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-4 px-4 sm:px-0">
                {{ $contacts->links('pagination.default') }}
            </div>
        </div>
    </div>
</x-app-layout>
