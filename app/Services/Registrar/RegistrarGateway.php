<?php

namespace App\Services\Registrar;

use App\Models\DomainExtension;

interface RegistrarGateway
{
    /**
     * Ask the registrar whether a domain can be registered.
     *
     * @param  string  $label  Normalized label, without the extension.
     */
    public function checkAvailability(string $label, DomainExtension $extension): AvailabilityResult;
}
