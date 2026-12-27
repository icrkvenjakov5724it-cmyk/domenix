<?php

namespace App\Http\Requests\Concerns;

/**
 * Shared by the web and API form requests for domain extensions.
 */
trait NormalizesExtensionName
{
    /**
     * Parts made of a-z, 0-9 and inner hyphens, separated by dots.
     */
    protected const NAME_FORMAT = 'regex:/^[a-z0-9]+(-+[a-z0-9]+)*(\.[a-z0-9]+(-+[a-z0-9]+)*)*$/D';

    protected const NAME_FORMAT_MESSAGE = 'Naziv ekstenzije sme da sadrži samo mala slova, cifre i crticu, a delovi se odvajaju tačkom (npr. rs ili co.rs).';

    /**
     * Extensions are stored in lowercase, without the leading dot.
     */
    protected function prepareForValidation(): void
    {
        $name = $this->input('name');

        if (is_string($name)) {
            $this->merge(['name' => strtolower(trim(preg_replace('/^\./', '', trim($name))))]);
        }
    }
}
