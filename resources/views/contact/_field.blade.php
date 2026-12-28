<div>
    <x-input-label :for="$id" :value="$label" />
    <x-text-input
        :id="$id"
        :name="$inputName"
        :type="$inputType"
        class="mt-1 block w-full"
        :value="$value"
        :maxlength="$maxlength"
        :required="$required"
        x-bind:required="{{ $requiredWhen }}"
        :aria-describedby="isset($browserErrors) ? $name.'_error' : null"
    />
    <x-input-error :messages="$errors->get($key)" class="mt-2" />
    @include('contact._browser_error')
</div>
