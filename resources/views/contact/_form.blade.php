@php
    $type = old('type', $contact?->type);
    $text = fn (string $name, string $label, int $maxlength, string $requiredWhen = 'true', string $inputType = 'text', ?string $default = null) => [
        'name' => $name,
        'label' => $label,
        'maxlength' => $maxlength,
        // Alpine expression; the server renders the attribute only when it always applies.
        'requiredWhen' => $requiredWhen,
        'required' => $requiredWhen === 'true',
        'inputType' => $inputType,
        'value' => old($name, $contact ? $contact->$name : $default),
    ];
@endphp

@csrf

<div class="space-y-6" x-data="{ type: @js($type ?? '') }">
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

    <div>
        <x-input-label for="type" value="Tip lica" />
        <select
            id="type"
            name="type"
            x-model="type"
            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
            required
        >
            <option value="">Izaberite tip lica</option>
            @foreach (\App\Models\Contact::TYPE_LABELS as $value => $label)
                <option value="{{ $value }}" @selected($type === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('type')" class="mt-2" />
    </div>

    <div class="space-y-6" x-show="type === 'company'" @style(['display: none' => $type !== 'company'])>
        @include('contact._field', $text('company_name', 'Naziv firme', 255, requiredWhen: "type === 'company'"))
        @include('contact._field', $text('registration_number', 'Matični ili drugi identifikacioni broj', 20, requiredWhen: "type === 'company'"))
        <p class="text-sm text-gray-500">Ispod unesite podatke osobe za kontakt i adresu firme.</p>
    </div>

    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
        @include('contact._field', $text('first_name', 'Ime', 100))
        @include('contact._field', $text('last_name', 'Prezime', 100))
    </div>

    @include('contact._field', $text('street', 'Ulica i broj', 255))

    <div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
        @include('contact._field', $text('postal_code', 'Poštanski broj', 20))
        @include('contact._field', $text('city', 'Grad', 100))
        @include('contact._field', $text('country', 'Država (npr. RS)', 2, default: 'RS'))
    </div>

    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
        @include('contact._field', $text('email', 'E-adresa', 255, inputType: 'email'))
        @include('contact._field', $text('phone', 'Telefon', 30, inputType: 'tel'))
    </div>

    <div class="flex items-center gap-4">
        <x-primary-button>Sačuvaj</x-primary-button>
        <a href="{{ route('contacts.index') }}" class="text-sm text-gray-600 underline hover:text-gray-900">Odustani</a>
    </div>
</div>
