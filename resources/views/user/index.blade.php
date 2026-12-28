<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Korisnici
            </h2>
            <a href="{{ route('users.create') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                Novi korisnik
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <x-flash-messages error-key="user" />

            <form method="GET" action="{{ route('users.index') }}" class="mb-4 flex flex-wrap items-end gap-4 px-4 sm:px-0">
                <div>
                    <x-input-label for="role" value="Uloga" />
                    <select
                        id="role"
                        name="role"
                        class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                        <option value="">Sve uloge</option>
                        @foreach (\App\Models\User::ROLE_LABELS as $value => $label)
                            <option value="{{ $value }}" @selected($selectedRole === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <x-secondary-button type="submit">Filtriraj</x-secondary-button>
                @if ($selectedRole)
                    <a href="{{ route('users.index') }}" class="py-2 text-sm text-gray-600 underline hover:text-gray-900">Poništi filter</a>
                @endif
            </form>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-gray-500">
                            <tr>
                                <th scope="col" class="px-6 py-3 font-medium">Ime</th>
                                <th scope="col" class="px-6 py-3 font-medium">E-adresa</th>
                                <th scope="col" class="px-6 py-3 font-medium">Uloga</th>
                                <th scope="col" class="px-6 py-3 font-medium">Naručilac</th>
                                <th scope="col" class="px-6 py-3 font-medium">Stanje</th>
                                <th scope="col" class="px-6 py-3 font-medium text-right">Akcije</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 text-gray-900">
                            @forelse ($users as $user)
                                <tr>
                                    <td class="px-6 py-4 font-medium">{{ $user->name }}</td>
                                    <td class="px-6 py-4">{{ $user->email }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap">{{ $user->roleLabel() }}</td>
                                    <td class="px-6 py-4">{{ $user->customer?->name ?? '—' }}</td>
                                    <td @class(['px-6 py-4 whitespace-nowrap', 'text-gray-500' => ! $user->is_active])>{{ $user->stateLabel() }}</td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center justify-end gap-4">
                                            <a href="{{ route('users.show', $user) }}" class="text-indigo-600 hover:text-indigo-900">Prikaži</a>
                                            <a href="{{ route('users.edit', $user) }}" class="text-indigo-600 hover:text-indigo-900">Izmeni</a>
                                            <form method="POST" action="{{ route('users.destroy', $user) }}" onsubmit="return confirm(@js('Da li sigurno želite da obrišete korisnika „'.$user->name.'“?'))">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:text-red-900">Obriši</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-8 text-center text-gray-500">Nema korisnika sa izabranom ulogom.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-4 px-4 sm:px-0">
                {{ $users->links('pagination.default') }}
            </div>
        </div>
    </div>
</x-app-layout>
