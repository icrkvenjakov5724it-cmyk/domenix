<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            .{{ $domainExtension->name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <x-flash-messages error-key="extension" />

            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <dl class="grid max-w-xl grid-cols-1 gap-6 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm text-gray-500">Naziv</dt>
                        <dd class="mt-1 text-gray-900">.{{ $domainExtension->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-gray-500">Stanje</dt>
                        <dd class="mt-1">@include('domainExtension._status')</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-sm text-gray-500">Opis</dt>
                        <dd class="mt-1 text-gray-900">{{ $domainExtension->description ?? '—' }}</dd>
                    </div>
                </dl>

                <div class="mt-8 flex items-center gap-4 text-sm">
                    <a href="{{ route('domain-extensions.edit', $domainExtension) }}" class="text-indigo-600 hover:text-indigo-900">Izmeni</a>
                    <a href="{{ route('domain-extensions.index') }}" class="text-gray-600 underline hover:text-gray-900">Nazad na listu</a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
