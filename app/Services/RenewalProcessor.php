<?php

namespace App\Services;

use App\Models\Domain;
use App\Models\DomainRequest;
use App\Models\User;
use App\Services\Registrar\RegistrarGateway;
use App\Services\Registrar\RenewalOutcome;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

/**
 * Sends a renewal to the registrar and records how it ended.
 */
class RenewalProcessor extends RequestProcessor
{
    public const TOO_LATE = 'Domen je prešao u status Čeka brisanje i ne može da se produži. Zahtev treba odbiti.';

    public const DELETED = 'Domen je obrisan i ne može da se produži. Zahtev treba odbiti.';

    public function __construct(
        RequestTransitioner $transitioner,
        SnapshotRecorder $snapshots,
        RegistrarGateway $registrar,
        private readonly RenewalCalculator $calculator,
    ) {
        parent::__construct($transitioner, $snapshots, $registrar);
    }

    /**
     * @throws ValidationException When the renewal may not be forwarded, or the registrar is not available.
     */
    public function forward(DomainRequest $domainRequest, User $operator): void
    {
        $this->forwardWith($domainRequest, $operator, function (DomainRequest $locked, CarbonInterface $now) {
            $domain = $this->lockDomain($locked);

            $problem = match ($domain->status()) {
                'active', 'grace' => null,
                'pending_deletion' => self::TOO_LATE,
                'deleted' => self::DELETED,
            };

            if ($problem !== null) {
                throw ValidationException::withMessages(['request' => $problem]);
            }

            $snapshot = $this->snapshots->recordSentRenewal($locked, $domain, $now);
            $this->ask(fn () => $this->registrar->submitRenewal($snapshot->payload));
        });
    }

    /**
     * The status of the domain does not matter here: the renewal was sent in time.
     *
     * @throws ValidationException When the request does not wait for an outcome, or the registrar is not available.
     */
    public function fetchOutcome(DomainRequest $domainRequest, User $operator): RenewalOutcome
    {
        if (! $domainRequest->canTransitionTo('renewed')) {
            throw RequestTransitioner::notAllowed();
        }

        $outcome = $this->outcomeFrom(
            $domainRequest,
            $operator,
            fn () => $this->registrar->fetchRenewalOutcome($domainRequest),
        );

        if ($outcome->renewed) {
            // The transition is allowed only once, and so is the change of the expiry.
            $this->transitioner->transition(
                $domainRequest,
                $operator,
                'renewed',
                'renewed',
                alongside: function (DomainRequest $locked) {
                    $domain = $this->lockDomain($locked);
                    $domain->update(['expires_at' => $this->calculator->newExpiry($domain->expires_at, $locked->years)]);
                },
            );
        } else {
            $this->transitioner->transition(
                $domainRequest,
                $operator,
                'failed',
                'renewal_failed',
                ['failure_reason' => $outcome->failureReason],
                $outcome->failureReason,
            );
        }

        return $outcome;
    }

    private function lockDomain(DomainRequest $domainRequest): Domain
    {
        return Domain::lockForUpdate()->findOrFail($domainRequest->domain_id);
    }
}
