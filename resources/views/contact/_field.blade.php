<div>
    <x-input-label :for="$name" :value="$label" />
    <x-text-input
        :id="$name"
        :name="$name"
        :type="$inputType"
        class="mt-1 block w-full"
        :value="$value"
        :maxlength="$maxlength"
        :required="$required"
        x-bind:required="{{ $requiredWhen }}"
    />
    <x-input-error :messages="$errors->get($name)" class="mt-2" />
</div>
