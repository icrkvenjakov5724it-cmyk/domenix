<?php

namespace App\Services;

use App\Models\DomainExtension;
use App\Models\DomainRequest;
use App\Services\Registrar\RegistrarGateway;
use App\Services\Registrar\UnavailabilityReason;

/**
 * Decides whether a domain name can be requested, and explains why when it cannot.
 */
class NameAvailability
{
    public function __construct(private readonly RegistrarGateway $registrar) {}

    /**
     * The message for the user, or null when the name is available.
     *
     * The reason the registrar gave is in the second line.
     */
    public function problemWith(string $label, DomainExtension $extension): ?string
    {
        $unavailable = "Domen {$label}.{$extension->name} nije dostupan za registraciju.";

        return $this->requestInProgress($label, $extension)
            ?? match ($this->registrar->checkAvailability($label, $extension)->reason) {
                null => null,
                UnavailabilityReason::Reserved => "{$unavailable}\nNaziv je rezervisan.",
                UnavailabilityReason::Registered => "{$unavailable}\nDomen je već registrovan.",
            };
    }

    /**
     * Only the part of the check that does not ask the registrar.
     */
    public function requestInProgress(string $label, DomainExtension $extension): ?string
    {
        return DomainRequest::inProgressFor($label, $extension)->exists()
            ? 'Za ovaj naziv već postoji zahtev u obradi.'
            : null;
    }
}
