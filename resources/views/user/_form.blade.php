@php
    $role = old('role', $user?->role);
@endphp

@csrf

<div>
    <x-input-label for="name" value="Ime i prezime" />
    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user?->name)" maxlength="255" autocomplete="off" required autofocus />
    <x-input-error :messages="$errors->get('name')" class="mt-2" />
</div>

<div>
    <x-input-label for="email" value="E-adresa" />
    <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user?->email)" maxlength="255" autocomplete="off" required />
    <x-input-error :messages="$errors->get('email')" class="mt-2" />
</div>

<div class="space-y-6" x-data="{ role: @js($role ?? '') }">
    <div>
        <x-input-label for="role" value="Uloga" />
        <select
            id="role"
            name="role"
            x-model="role"
            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
            required
        >
            <option value="">Izaberite ulogu</option>
            @foreach (\App\Models\User::ROLE_LABELS as $value => $label)
                <option value="{{ $value }}" @selected($role === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('role')" class="mt-2" />
    </div>

    <div x-show="role === 'client'" @style(['display: none' => $role !== 'client'])>
        <x-input-label for="customer_id" value="Naručilac" />
        <select
            id="customer_id"
            name="customer_id"
            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
            x-bind:required="role === 'client'"
        >
            <option value="">Izaberite naručioca</option>
            @foreach ($customers as $customer)
                <option value="{{ $customer->id }}" @selected(old('customer_id', $user?->customer_id) == $customer->id)>{{ $customer->name }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('customer_id')" class="mt-2" />
    </div>
</div>

<div>
    <input type="hidden" name="is_active" value="0">
    <label for="is_active" class="inline-flex items-center">
        <input
            id="is_active"
            name="is_active"
            type="checkbox"
            value="1"
            class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
            @checked(old('is_active', $user?->is_active ?? true))
        >
        <span class="ms-2 text-sm text-gray-700">Aktivan</span>
    </label>
    <x-input-error :messages="$errors->get('is_active')" class="mt-2" />
</div>

<div>
    <x-input-label for="password" :value="$user ? 'Nova lozinka' : 'Lozinka'" />
    <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" minlength="8" autocomplete="new-password" aria-describedby="password-hint" :required="$user === null" />
    <p id="password-hint" class="mt-1 text-sm text-gray-500">Najmanje 8 znakova.{{ $user ? ' Ostavite prazno ako se lozinka ne menja.' : '' }}</p>
    <x-input-error :messages="$errors->get('password')" class="mt-2" />
</div>

<div>
    <x-input-label for="password_confirmation" value="Potvrda lozinke" />
    <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" autocomplete="new-password" :required="$user === null" />
</div>

<div class="flex items-center gap-4">
    <x-primary-button>Sačuvaj</x-primary-button>
    <a href="{{ route('users.index') }}" class="text-sm text-gray-600 underline hover:text-gray-900">Odustani</a>
</div>
