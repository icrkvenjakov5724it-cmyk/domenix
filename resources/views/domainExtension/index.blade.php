<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Ekstenzije
            </h2>
            <a href="{{ route('domain-extensions.create') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                Nova ekstenzija
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <x-flash-messages error-key="extension" />

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-gray-500">
                            <tr>
                                <th scope="col" class="px-6 py-3 font-medium">Naziv</th>
                                <th scope="col" class="px-6 py-3 font-medium">Opis</th>
                                <th scope="col" class="px-6 py-3 font-medium">Stanje</th>
                                <th scope="col" class="px-6 py-3 font-medium text-right">Akcije</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 text-gray-900">
                            @forelse ($domainExtensions as $domainExtension)
                                <tr>
                                    <td class="px-6 py-4 font-medium whitespace-nowrap">.{{ $domainExtension->name }}</td>
                                    <td class="px-6 py-4">{{ $domainExtension->description ?? '—' }}</td>
                                    <td class="px-6 py-4">@include('domainExtension._status')</td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center justify-end gap-4">
                                            <a href="{{ route('domain-extensions.show', $domainExtension) }}" class="text-indigo-600 hover:text-indigo-900">Prikaži</a>
                                            <a href="{{ route('domain-extensions.edit', $domainExtension) }}" class="text-indigo-600 hover:text-indigo-900">Izmeni</a>
                                            <form method="POST" action="{{ route('domain-extensions.destroy', $domainExtension) }}" onsubmit="return confirm(@js('Da li sigurno želite da obrišete ekstenziju „.'.$domainExtension->name.'“?'))">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:text-red-900">Obriši</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-8 text-center text-gray-500">Još nema ekstenzija.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-4 px-4 sm:px-0">
                {{ $domainExtensions->links('pagination.default') }}
            </div>
        </div>
    </div>
</x-app-layout>
