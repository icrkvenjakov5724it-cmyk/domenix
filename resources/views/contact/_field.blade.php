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
        :aria-describedby="isset($browserErrors) ? $name.'_error' : null"
    />
    <x-input-error :messages="$errors->get($name)" class="mt-2" />
    @include('contact._browser_error')
</div>
