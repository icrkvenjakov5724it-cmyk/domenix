<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Nova ekstenzija
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">
                    <form method="POST" action="{{ route('domain-extensions.store') }}" class="space-y-6">
                        @include('domainExtension._form', ['domainExtension' => null])
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
