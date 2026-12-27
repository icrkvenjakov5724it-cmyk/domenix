@csrf

<div>
    <x-input-label for="name" value="Naziv" />
    <x-text-input
        id="name"
        name="name"
        type="text"
        class="mt-1 block w-full"
        :value="old('name', $domainExtension?->name)"
        maxlength="63"
        aria-describedby="name-hint"
        required
        autofocus
    />
    <p id="name-hint" class="mt-1 text-sm text-gray-500">Bez početne tačke, npr. rs ili co.rs.</p>
    <x-input-error :messages="$errors->get('name')" class="mt-2" />
</div>

<div>
    <x-input-label for="description" value="Opis" />
    <x-text-input
        id="description"
        name="description"
        type="text"
        class="mt-1 block w-full"
        :value="old('description', $domainExtension?->description)"
        maxlength="255"
    />
    <x-input-error :messages="$errors->get('description')" class="mt-2" />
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
            @checked(old('is_active', $domainExtension?->is_active ?? true))
        >
        <span class="ms-2 text-sm text-gray-700">Aktivna</span>
    </label>
    <x-input-error :messages="$errors->get('is_active')" class="mt-2" />
</div>

<div class="flex items-center gap-4">
    <x-primary-button>Sačuvaj</x-primary-button>
    <a href="{{ route('domain-extensions.index') }}" class="text-sm text-gray-600 underline hover:text-gray-900">Odustani</a>
</div>
