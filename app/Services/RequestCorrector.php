<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\DomainRequest;
use App\Models\RequestParty;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Corrects the contacts and name servers of a submitted request, and records what was changed.
 *
 * Only the request's own copy is corrected; the directory and the snapshot stay as they are.
 */
class RequestCorrector
{
    /**
     * @throws ValidationException When the request may not be corrected.
     */
    public function ensureAllowed(DomainRequest $domainRequest): void
    {
        if (! $domainRequest->canBeCorrected()) {
            // Not simply back: the previous page may be the form, which would redirect again.
            throw ValidationException::withMessages(['request' => RequestTransitioner::NOT_ALLOWED])
                ->redirectTo(route('review-requests.show', $domainRequest));
        }
    }

    /**
     * @param  array<string, mixed>  $data  Validated data of CorrectRequestRequest.
     * @return bool False when there was nothing to change.
     *
     * @throws ValidationException When the request may not be corrected.
     */
    public function correct(DomainRequest $domainRequest, User $operator, array $data): bool
    {
        return DB::transaction(function () use ($domainRequest, $operator, $data) {
            // Read again under a lock: another operator may have changed the request in the meantime.
            $locked = DomainRequest::lockForUpdate()->findOrFail($domainRequest->id);
            $this->ensureAllowed($locked);

            $changes = array_filter([
                'parties' => $this->correctParties($locked, $data['parties']),
                'name_servers' => $this->correctNameServers($locked, $data['name_servers']),
            ]);

            if ($changes === []) {
                return false;
            }

            $locked->processingLogs()->forceCreate([
                'user_id' => $operator->id,
                'action' => 'corrected',
                'from_status' => $locked->status,
                'to_status' => $locked->status,
                'note' => $data['note'] ?? null,
                'changes' => $changes,
                'created_at' => now(),
            ]);

            return true;
        });
    }

    /**
     * @param  array<int, array<string, string|null>>  $parties  Contact fields by the id of the party.
     * @return list<array{party_id: int, roles: list<string>, fields: array<string, array{old: string|null, new: string|null}>}>
     */
    private function correctParties(DomainRequest $domainRequest, array $parties): array
    {
        $changes = [];

        foreach ($domainRequest->requestParties()->with('requestPartyRoles')->orderBy('id')->get() as $party) {
            $fields = $this->changedFields($party, $parties[$party->id]);

            if ($fields === []) {
                continue;
            }

            $party->update(array_map(fn (array $change) => $change['new'], $fields));

            $changes[] = [
                'party_id' => $party->id,
                'roles' => $party->requestPartyRoles->sortBy('id')->pluck('role')->all(),
                'fields' => $fields,
            ];
        }

        return $changes;
    }

    /**
     * @param  array<string, string|null>  $data
     * @return array<string, array{old: string|null, new: string|null}>
     */
    private function changedFields(RequestParty $party, array $data): array
    {
        $changed = [];

        foreach (Contact::PARTY_FIELDS as $field) {
            $new = $data[$field] ?? null;

            if ($new !== $party->$field) {
                $changed[$field] = ['old' => $party->$field, 'new' => $new];
            }
        }

        return $changed;
    }

    /**
     * @param  list<string>  $new
     * @return array{old: list<string>, new: list<string>}|null
     */
    private function correctNameServers(DomainRequest $domainRequest, array $new): ?array
    {
        $old = $domainRequest->requestNameServers()->orderBy('position')->pluck('hostname')->all();

        if ($old === $new) {
            return null;
        }

        $domainRequest->requestNameServers()->delete();

        foreach ($new as $index => $hostname) {
            $domainRequest->requestNameServers()->create(['hostname' => $hostname, 'position' => $index + 1]);
        }

        return ['old' => $old, 'new' => $new];
    }
}
