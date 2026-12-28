<?php

namespace App\Services;

use App\Models\DomainRequest;
use App\Models\User;
use App\Services\Registrar\RegistrarGateway;
use App\Services\Registrar\RegistrarUnavailable;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * What registrations and renewals have in common when they are sent to the registrar.
 */
abstract class RequestProcessor
{
    public const NOT_FORWARDED = 'Registar trenutno nije dostupan. Zahtev nije prosleđen; pokušajte ponovo.';

    public const OUTCOME_NOT_FETCHED = 'Registar trenutno nije dostupan. Ishod nije preuzet; pokušajte ponovo.';

    public function __construct(
        protected readonly RequestTransitioner $transitioner,
        protected readonly SnapshotRecorder $snapshots,
        protected readonly RegistrarGateway $registrar,
    ) {}

    /**
     * Move the request to "forwarded" together with sending it.
     *
     * @param  Closure(DomainRequest, CarbonInterface): void  $send  Must call the registrar last, so that everything is
     *                                                               rolled back when it is not available.
     *
     * @throws ValidationException When the request may not be forwarded, or the registrar is not available.
     */
    protected function forwardWith(DomainRequest $domainRequest, User $operator, Closure $send): void
    {
        try {
            $this->transitioner->transition($domainRequest, $operator, 'forwarded', 'forwarded', alongside: $send);
        } catch (RegistrarUnavailable $error) {
            throw $this->attemptFailed($domainRequest, $operator, 'forward_failed', $error, self::NOT_FORWARDED);
        }
    }

    /**
     * @template TOutcome
     *
     * @param  Closure(): TOutcome  $fetch
     * @return TOutcome
     *
     * @throws ValidationException When the registrar is not available.
     */
    protected function outcomeFrom(DomainRequest $domainRequest, User $operator, Closure $fetch): mixed
    {
        try {
            return $this->ask($fetch);
        } catch (RegistrarUnavailable $error) {
            throw $this->attemptFailed($domainRequest, $operator, 'outcome_failed', $error, self::OUTCOME_NOT_FETCHED);
        }
    }

    /**
     * Tells errors of the registrar apart from our own, e.g. of the database.
     *
     * @throws RegistrarUnavailable
     */
    protected function ask(Closure $call): mixed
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
}
