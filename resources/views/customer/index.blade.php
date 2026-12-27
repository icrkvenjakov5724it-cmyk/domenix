<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Naručioci
            </h2>
            <a href="{{ route('customers.create') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                Novi naručilac
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <x-flash-messages error-key="customer" />

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-gray-500">
                            <tr>
                                <th scope="col" class="px-6 py-3 font-medium">Naziv</th>
                                <th scope="col" class="px-6 py-3 font-medium">Tip</th>
                                <th scope="col" class="px-6 py-3 font-medium text-right">Broj naloga</th>
                                <th scope="col" class="px-6 py-3 font-medium text-right">Broj kontakata</th>
                                <th scope="col" class="px-6 py-3 font-medium text-right">Akcije</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 text-gray-900">
                            @forelse ($customers as $customer)
                                <tr>
                                    <td class="px-6 py-4 font-medium">{{ $customer->name }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap">{{ $customer->typeLabel() }}</td>
                                    <td class="px-6 py-4 text-right">{{ $customer->users_count }}</td>
                                    <td class="px-6 py-4 text-right">{{ $customer->contacts_count }}</td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center justify-end gap-4">
                                            <a href="{{ route('customers.show', $customer) }}" class="text-indigo-600 hover:text-indigo-900">Prikaži</a>
                                            <a href="{{ route('customers.edit', $customer) }}" class="text-indigo-600 hover:text-indigo-900">Izmeni</a>
                                            <form method="POST" action="{{ route('customers.destroy', $customer) }}" onsubmit="return confirm(@js('Da li sigurno želite da obrišete naručioca „'.$customer->name.'“?'))">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:text-red-900">Obriši</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-8 text-center text-gray-500">Još nema naručilaca.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-4 px-4 sm:px-0">
                {{ $customers->links('pagination.default') }}
            </div>
        </div>
    </div>
</x-app-layout>
