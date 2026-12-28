<?php

namespace App\Services;

use App\Models\Domain;
use App\Models\DomainRequest;
use App\Models\User;
use App\Services\Registrar\RegistrationOutcome;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

/**
 * Sends a reviewed registration to the registrar and records how it ended.
 */
class RegistrationProcessor extends RequestProcessor
{
    /**
     * @throws ValidationException When the request may not be forwarded, or the registrar is not available.
     */
    public function forward(DomainRequest $domainRequest, User $operator): void
    {
        $this->forwardWith($domainRequest, $operator, function (DomainRequest $locked, CarbonInterface $now) {
            $snapshot = $this->snapshots->record($locked, 'sent', $now);
            $this->ask(fn () => $this->registrar->submitRegistration($snapshot->payload));
        });
    }

    /**
     * @throws ValidationException When the request does not wait for an outcome, or the registrar is not available.
     */
    public function fetchOutcome(DomainRequest $domainRequest, User $operator): RegistrationOutcome
    {
        if (! $domainRequest->canTransitionTo('registered')) {
            throw RequestTransitioner::notAllowed();
        }

        $outcome = $this->outcomeFrom(
            $domainRequest,
            $operator,
            fn () => $this->registrar->fetchOutcome($domainRequest),
        );

        if ($outcome->registered) {
            $this->transitioner->transition(
                $domainRequest,
                $operator,
                'registered',
                'registered',
                alongside: $this->createDomain(...),
            );
        } else {
            $this->transitioner->transition(
                $domainRequest,
                $operator,
                'failed',
                'failed',
                ['failure_reason' => $outcome->failureReason],
                $outcome->failureReason,
            );
        }

        return $outcome;
    }

    private function createDomain(DomainRequest $domainRequest, CarbonInterface $now): void
    {
        $domain = Domain::create([
            'registration_request_id' => $domainRequest->id,
            'customer_id' => $domainRequest->customer_id,
            'label' => $domainRequest->domain_label,
            'domain_extension_id' => $domainRequest->domain_extension_id,
            'registered_at' => $now,
            'expires_at' => $now->copy()->addYearsNoOverflow($domainRequest->years),
            'registrar_name' => $this->registrar->name(),
            'dns_active' => $domainRequest->requestNameServers()->exists(),
        ]);

        foreach ($domainRequest->requestPartyRoles()->with('requestParty')->orderBy('id')->get() as $partyRole) {
            $domain->domainRoles()->create([
                'role' => $partyRole->role,
                'contact_id' => $partyRole->requestParty->contact_id,
            ]);
        }
    }
}
