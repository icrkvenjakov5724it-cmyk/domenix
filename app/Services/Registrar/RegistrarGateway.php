<?php

namespace App\Services\Registrar;

use App\Models\DomainExtension;
use App\Models\DomainRequest;

/**
 * Any exception from the submit and fetch methods means that the registrar is not available.
 */
interface RegistrarGateway
{
    /**
     * The name kept with the domains it registers.
     */
    public function name(): string;

    /**
     * Ask the registrar whether a domain can be registered.
     *
     * @param  string  $label  Normalized label, without the extension.
     */
    public function checkAvailability(string $label, DomainExtension $extension): AvailabilityResult;

    /**
     * Send a registration; whether it succeeded is learned later, from fetchOutcome().
     *
     * @param  array<string, mixed>  $payload  The payload of the "sent" snapshot.
     */
    public function submitRegistration(array $payload): void;

    /**
     * Ask how a registration that was sent has ended.
     */
    public function fetchOutcome(DomainRequest $request): RegistrationOutcome;

    /**
     * Send a renewal; whether it succeeded is learned later, from fetchRenewalOutcome().
     *
     * @param  array<string, mixed>  $payload  The payload of the "sent" snapshot.
     */
    public function submitRenewal(array $payload): void;

    /**
     * Ask how a renewal that was sent has ended.
     */
    public function fetchRenewalOutcome(DomainRequest $request): RenewalOutcome;
}
