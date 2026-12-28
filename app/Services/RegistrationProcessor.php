<?php

namespace App\Services;

use App\Models\Domain;
use App\Models\DomainRequest;
use App\Models\User;
use App\Services\Registrar\RegistrarGateway;
use App\Services\Registrar\RegistrarUnavailable;
use App\Services\Registrar\RegistrationOutcome;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Sends a reviewed registration to the registrar and records how it ended.
 */
class RegistrationProcessor
{
    public const NOT_FORWARDED = 'Registar trenutno nije dostupan. Zahtev nije prosleđen; pokušajte ponovo.';

    public const OUTCOME_NOT_FETCHED = 'Registar trenutno nije dostupan. Ishod nije preuzet; pokušajte ponovo.';

    public function __construct(
        private readonly RequestTransitioner $transitioner,
        private readonly SnapshotRecorder $snapshots,
        private readonly RegistrarGateway $registrar,
    ) {}

    /**
     * @throws ValidationException When the request may not be forwarded, or the registrar is not available.
     */
    public function forward(DomainRequest $domainRequest, User $operator): void
    {
        if (! $domainRequest->canBeForwarded()) {
            throw RequestTransitioner::notAllowed();
        }

        try {
            $this->transitioner->transition(
                $domainRequest,
                $operator,
                'forwarded',
                'forwarded',
                // The registrar is called last, so when it is not available everything is rolled back.
                alongside: function (DomainRequest $locked, CarbonInterface $now) {
                    $snapshot = $this->snapshots->record($locked, 'sent', $now);
                    $this->ask(fn () => $this->registrar->submitRegistration($snapshot->payload));
                },
            );
        } catch (RegistrarUnavailable $error) {
            throw $this->attemptFailed($domainRequest, $operator, 'forward_failed', $error, self::NOT_FORWARDED);
        }
    }

    /**
     * @throws ValidationException When the request does not wait for an outcome, or the registrar is not available.
     */
    public function fetchOutcome(DomainRequest $domainRequest, User $operator): RegistrationOutcome
    {
        if (! $domainRequest->canTransitionTo('registered')) {
            throw RequestTransitioner::notAllowed();
        }

        try {
            $outcome = $this->ask(fn () => $this->registrar->fetchOutcome($domainRequest));
        } catch (RegistrarUnavailable $error) {
            throw $this->attemptFailed($domainRequest, $operator, 'outcome_failed', $error, self::OUTCOME_NOT_FETCHED);
        }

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

    /**
     * Tells errors of the registrar apart from our own, e.g. of the database.
     *
     * @throws RegistrarUnavailable
     */
    private function ask(Closure $call): mixed
    {
        try {
            return $call();
        } catch (Throwable $error) {
            throw RegistrarUnavailable::because($error);
        }
    }

    /**
     * Record the attempt, which leaves the status as it was, and return the exception with the user's message.
     */
    private function attemptFailed(
        DomainRequest $domainRequest,
        User $operator,
        string $action,
        RegistrarUnavailable $error,
        string $message,
    ): ValidationException {
        report($error);

        $domainRequest->processingLogs()->forceCreate([
            'user_id' => $operator->id,
            'action' => $action,
            'from_status' => $domainRequest->status,
            'to_status' => $domainRequest->status,
            'note' => Str::limit($error->getMessage(), 1000),
            'created_at' => now()->startOfSecond(),
        ]);

        return ValidationException::withMessages(['request' => $message])
            ->redirectTo(route('review-requests.show', $domainRequest));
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
