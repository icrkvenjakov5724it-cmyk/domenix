@csrf

<div class="space-y-6">
    @isset($customers)
        <div>
            <x-input-label for="customer_id" value="Naručilac" />
            <select
                id="customer_id"
                name="customer_id"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                required
            >
                <option value="">Izaberite naručioca</option>
                @foreach ($customers as $customer)
                    <option value="{{ $customer->id }}" @selected(old('customer_id', $contact?->customer_id) == $customer->id)>{{ $customer->name }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('customer_id')" class="mt-2" />
        </div>
    @endisset

    @include('contact._fields')

    <div class="flex items-center gap-4">
        <x-primary-button>Sačuvaj</x-primary-button>
        <a href="{{ route('contacts.index') }}" class="text-sm text-gray-600 underline hover:text-gray-900">Odustani</a>
    </div>
</div>
