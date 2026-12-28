<?php

namespace App\Services;

use App\Models\DomainRequest;
use App\Models\User;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Moves a request to another status and records who did it.
 */
class RequestTransitioner
{
    public const NOT_ALLOWED = 'Ova radnja nije dozvoljena u trenutnom statusu zahteva.';

    public static function notAllowed(): ValidationException
    {
        return ValidationException::withMessages(['request' => self::NOT_ALLOWED]);
    }

    /**
     * @param  string  $action  A key of ProcessingLog::ACTION_LABELS.
     * @param  array<string, mixed>  $attributes  Other fields of the request to save with the status.
     * @param  (Closure(DomainRequest, CarbonInterface): void)|null  $alongside  Other work of the same transaction; it runs last.
     *
     * @throws ValidationException When the request may not move to the status.
     */
    public function transition(
        DomainRequest $domainRequest,
        User $operator,
        string $status,
        string $action,
        array $attributes = [],
        ?string $note = null,
        ?Closure $alongside = null,
    ): void {
        DB::transaction(function () use ($domainRequest, $operator, $status, $action, $attributes, $note, $alongside) {
            // Read again under a lock: another operator may have changed the status in the meantime.
            $locked = DomainRequest::lockForUpdate()->findOrFail($domainRequest->id);

            if (! $locked->canTransitionTo($status)) {
                throw self::notAllowed();
            }

            $now = now()->startOfSecond();
            $previous = $locked->status;
            $locked->update([...$attributes, 'status' => $status]);

            $locked->processingLogs()->forceCreate([
                'user_id' => $operator->id,
                'action' => $action,
                'from_status' => $previous,
                'to_status' => $status,
                'note' => $note,
                'created_at' => $now,
            ]);

            if ($alongside) {
                $alongside($locked, $now);
            }
        });
    }
}
