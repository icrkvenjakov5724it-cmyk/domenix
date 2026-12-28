<?php

namespace App\Services\Registrar;

use App\Models\Domain;
use App\Models\DomainExtension;
use App\Models\DomainRequest;

/**
 * Stands in for a real registrar: it only knows the reserved names and the domains in our database.
 */
class SimulatedRegistrar implements RegistrarGateway
{
    public const NAME = 'Simulirani registar';

    /**
     * Registrations of names that start like this fail.
     */
    private const FAILING_PREFIX = 'fail-';

    public function name(): string
    {
        return self::NAME;
    }

    public function checkAvailability(string $label, DomainExtension $extension): AvailabilityResult
    {
        if (in_array($label, config('domenix.reserved_names'), true)) {
            return AvailabilityResult::unavailable(UnavailabilityReason::Reserved);
        }

        return $this->isRegistered($label, $extension->id)
            ? AvailabilityResult::unavailable(UnavailabilityReason::Registered)
            : AvailabilityResult::available();
    }

    /**
     * Nothing is kept: the outcome depends only on the request and on our domains, so it can be repeated.
     */
    public function submitRegistration(array $payload): void {}

    public function fetchOutcome(DomainRequest $request): RegistrationOutcome
    {
        return match (true) {
            str_starts_with($request->domain_label, self::FAILING_PREFIX) => RegistrationOutcome::failed('Registar je odbio registraciju (simulirani neuspeh).'),
            $this->isRegistered($request->domain_label, $request->domain_extension_id) => RegistrationOutcome::failed('Domen je u međuvremenu registrovan.'),
            default => RegistrationOutcome::registered(),
        };
    }

    /**
     * Nothing is kept, as with registrations.
     */
    public function submitRenewal(array $payload): void {}

    public function fetchRenewalOutcome(DomainRequest $request): RenewalOutcome
    {
        return match (true) {
            in_array($request->domain->fullName(), config('domenix.locked_domains'), true) => RenewalOutcome::failed('Domen je zaključan kod registra; produženje nije moguće.'),
            $request->domain->status() === 'deleted' => RenewalOutcome::failed('Domen je u međuvremenu obrisan.'),
            default => RenewalOutcome::renewed(),
        };
    }

    private function isRegistered(string $label, int $extensionId): bool
    {
        return Domain::where('label', $label)
            ->where('domain_extension_id', $extensionId)
            ->whereNull('deleted_from_registry_at')
            ->exists();
    }
}
