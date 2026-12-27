<?php

namespace App\Services\Registrar;

use App\Models\Domain;
use App\Models\DomainExtension;

/**
 * Stands in for a real registrar: it only knows the reserved names and the domains in our database.
 */
class SimulatedRegistrar implements RegistrarGateway
{
    public function checkAvailability(string $label, DomainExtension $extension): AvailabilityResult
    {
        if (in_array($label, config('domenix.reserved_names'), true)) {
            return AvailabilityResult::unavailable(UnavailabilityReason::Reserved);
        }

        $isRegistered = Domain::where('label', $label)
            ->where('domain_extension_id', $extension->id)
            ->whereNull('deleted_from_registry_at')
            ->exists();

        return $isRegistered
            ? AvailabilityResult::unavailable(UnavailabilityReason::Registered)
            : AvailabilityResult::available();
    }
}
