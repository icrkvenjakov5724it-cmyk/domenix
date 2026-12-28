@php
    $details = [
        'Ime i prezime' => $user->name,
        'E-adresa' => $user->email,
        'Uloga' => $user->roleLabel(),
        'Naručilac' => $user->customer?->name ?? '—',
        'Stanje' => $user->stateLabel(),
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $user->name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <dl class="grid max-w-xl grid-cols-1 gap-6 sm:grid-cols-2">
                    @foreach ($details as $label => $value)
                        <div>
                            <dt class="text-sm text-gray-500">{{ $label }}</dt>
                            <dd class="mt-1 break-words text-gray-900">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>

                <div class="mt-8 flex items-center gap-4 text-sm">
                    <a href="{{ route('users.edit', $user) }}" class="text-indigo-600 hover:text-indigo-900">Izmeni</a>
                    <a href="{{ route('users.index') }}" class="text-gray-600 underline hover:text-gray-900">Nazad na listu</a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
