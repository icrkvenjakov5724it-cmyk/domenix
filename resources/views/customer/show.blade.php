<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $customer->name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <x-flash-messages error-key="customer" />

            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <dl class="grid max-w-xl grid-cols-1 gap-6 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm text-gray-500">Naziv</dt>
                        <dd class="mt-1 text-gray-900">{{ $customer->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-gray-500">Tip</dt>
                        <dd class="mt-1 text-gray-900">{{ $customer->typeLabel() }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-gray-500">Broj naloga</dt>
                        <dd class="mt-1 text-gray-900">{{ $customer->users_count }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-gray-500">Broj kontakata</dt>
                        <dd class="mt-1 text-gray-900">{{ $customer->contacts_count }}</dd>
                    </div>
                </dl>

                <div class="mt-8 flex items-center gap-4 text-sm">
                    <a href="{{ route('customers.edit', $customer) }}" class="text-indigo-600 hover:text-indigo-900">Izmeni</a>
                    <a href="{{ route('customers.index') }}" class="text-gray-600 underline hover:text-gray-900">Nazad na listu</a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
