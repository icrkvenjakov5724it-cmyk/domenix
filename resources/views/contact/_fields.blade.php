{{-- $group: where the fields are nested in the form, e.g. "parties.5"; not set when the form is a single contact. --}}
@php
    $group ??= null;
    $key = fn (string $name) => $group ? "{$group}.{$name}" : $name;
    $id = fn (string $name) => str_replace('.', '_', $key($name));
    $inputName = fn (string $name) => $group ? preg_replace('/\.([^.]+)/', '[$1]', $key($name)) : $name;
    $type = old($key('type'), $contact?->type);
    $text = fn (string $name, string $label, int $maxlength, string $requiredWhen = 'true', string $inputType = 'text', ?string $default = null) => [
        'name' => $name,
        'key' => $key($name),
        'id' => $id($name),
        'inputName' => $inputName($name),
        'label' => $label,
        'maxlength' => $maxlength,
        // Alpine expression; the server renders the attribute only when it always applies.
        'requiredWhen' => $requiredWhen,
        'required' => $requiredWhen === 'true',
        'inputType' => $inputType,
        'value' => old($key($name), $contact ? $contact->$name : $default),
    ];
@endphp

<div class="space-y-6" x-data="{ type: @js($type ?? '') }">
    <div>
        <x-input-label :for="$id('type')" value="Tip lica" />
        <select
            id="{{ $id('type') }}"
            name="{{ $inputName('type') }}"
            x-model="type"
            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
            required
            @isset($browserErrors) aria-describedby="type_error" @endisset
        >
            <option value="">Izaberite tip lica</option>
            @foreach (\App\Models\Contact::TYPE_LABELS as $value => $label)
                <option value="{{ $value }}" @selected($type === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get($key('type'))" class="mt-2" />
        @include('contact._browser_error', ['name' => 'type'])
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
</div>
