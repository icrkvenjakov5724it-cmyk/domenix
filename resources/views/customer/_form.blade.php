@csrf

<div>
    <x-input-label for="name" value="Naziv" />
    <x-text-input
        id="name"
        name="name"
        type="text"
        class="mt-1 block w-full"
        :value="old('name', $customer?->name)"
        maxlength="255"
        required
        autofocus
    />
    <x-input-error :messages="$errors->get('name')" class="mt-2" />
</div>

<div>
    <x-input-label for="type" value="Tip" />
    <select
        id="type"
        name="type"
        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
        required
    >
        <option value="">Izaberite tip</option>
        @foreach (\App\Models\Customer::TYPE_LABELS as $value => $label)
            <option value="{{ $value }}" @selected(old('type', $customer?->type) === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <x-input-error :messages="$errors->get('type')" class="mt-2" />
</div>

<div class="flex items-center gap-4">
    <x-primary-button>Sačuvaj</x-primary-button>
    <a href="{{ route('customers.index') }}" class="text-sm text-gray-600 underline hover:text-gray-900">Odustani</a>
</div>
