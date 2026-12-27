<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\DomainRequest;
use App\Models\RequestParty;
use App\Models\RequestSnapshot;
use Carbon\CarbonInterface;

/**
 * Keeps a copy of a registration request as it was at a given moment.
 */
class SnapshotRecorder
{
    /**
     * The request must already have its parties, roles and name servers saved.
     *
     * @param  string  $kind  "submitted" or "sent".
     */
    public function record(DomainRequest $request, string $kind, CarbonInterface $time): RequestSnapshot
    {
        return $request->requestSnapshots()->forceCreate([
            'kind' => $kind,
            'payload' => $this->payload($request),
            'created_at' => $time,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(DomainRequest $request): array
    {
        $parties = $request->requestParties()->with('requestPartyRoles')->orderBy('id')->get();

        return [
            'label' => $request->domain_label,
            'extension' => $request->domainExtension->name,
            'full_name' => $request->fullName(),
            'years' => $request->years,
            'parties' => $parties->map(fn (RequestParty $party) => [
                'roles' => $party->requestPartyRoles->sortBy('id')->pluck('role')->all(),
                'contact_id' => $party->contact_id,
                ...$party->only(Contact::PARTY_FIELDS),
            ])->all(),
            'name_servers' => $request->requestNameServers()->orderBy('position')->pluck('hostname')->all(),
        ];
    }
}
