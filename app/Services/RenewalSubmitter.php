<?php

namespace App\Services;

use App\Models\Domain;
use App\Models\DomainRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Saves a client's request to renew a domain.
 */
class RenewalSubmitter
{
    public function __construct(
        private readonly RenewalCalculator $calculator,
        private readonly SnapshotRecorder $snapshots,
    ) {}

    /**
     * @throws ValidationException When the domain cannot be renewed, or not for the given period.
     */
    public function submit(Domain $domain, User $client, int $years): DomainRequest
    {
        return DB::transaction(function () use ($domain, $client, $years) {
            // Two renewals of the same domain, or a renewal and a recorded deletion, wait here for each other.
            $locked = Domain::lockForUpdate()->findOrFail($domain->id);

            if ($problem = $this->calculator->problemWithDomain($locked)) {
                // The page of the domain shows the reason; the form is no longer available.
                throw ValidationException::withMessages(['domain' => $problem])
                    ->redirectTo(route('domains.show', $locked));
            }

            if ($problem = $this->calculator->problemWithYears($locked->expires_at, $years)) {
                throw ValidationException::withMessages(['years' => $problem])
                    ->redirectTo(route('domains.renew', $locked));
            }

            $now = now()->startOfSecond();

            $request = DomainRequest::create([
                'type' => 'renewal',
                'status' => 'submitted',
                'customer_id' => $locked->customer_id,
                'submitted_by' => $client->id,
                'domain_id' => $locked->id,
                'years' => $years,
                'submitted_at' => $now,
            ]);

            $this->snapshots->recordSubmittedRenewal(
                $request,
                $locked,
                $this->calculator->newExpiry($locked->expires_at, $years),
                $now,
            );

            $request->processingLogs()->forceCreate([
                'user_id' => $client->id,
                'action' => 'submitted',
                'to_status' => 'submitted',
                'created_at' => $now,
            ]);

            return $request;
        });
    }
}
