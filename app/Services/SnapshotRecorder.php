<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\Domain;
use App\Models\DomainRequest;
use App\Models\RequestParty;
use App\Models\RequestPartyRole;
use App\Models\RequestSnapshot;
use Carbon\CarbonInterface;

/**
 * Keeps a copy of a request as it was at a given moment.
 */
class SnapshotRecorder
{
    /**
     * Roles whose contacts the registrar gets; billing stays between us and the customer.
     */
    public const SENT_ROLES = ['registrant', 'admin', 'tech'];

    /**
     * A copy of a registration, which must already have its parties, roles and name servers saved.
     *
     * @param  string  $kind  "submitted" or "sent".
     */
    public function record(DomainRequest $request, string $kind, CarbonInterface $time): RequestSnapshot
    {
        return $request->requestSnapshots()->forceCreate([
            'kind' => $kind,
            'payload' => $this->payload($request, $kind === 'sent' ? self::SENT_ROLES : array_keys(RequestPartyRole::ROLE_LABELS)),
            'created_at' => $time,
        ]);
    }

    /**
     * A renewal copies only the billing contact, straight from the domain.
     */
    public function recordSubmittedRenewal(
        DomainRequest $request,
        Domain $domain,
        CarbonInterface $newExpiry,
        CarbonInterface $time,
    ): RequestSnapshot {
        $payer = $domain->payer();

        return $request->requestSnapshots()->forceCreate([
            'kind' => 'submitted',
            'payload' => [
                'full_name' => $domain->fullName(),
                'expires_at' => $domain->expires_at->toDateTimeString(),
                'years' => $request->years,
                'new_expires_at' => $newExpiry->toDateTimeString(),
                'parties' => [['roles' => ['billing'], 'contact_id' => $payer->id, ...$payer->partyData()]],
            ],
            'created_at' => $time,
        ]);
    }

    /**
     * What the registrar gets for a renewal; the payer stays between us and the customer.
     */
    public function recordSentRenewal(DomainRequest $request, Domain $domain, CarbonInterface $time): RequestSnapshot
    {
        return $request->requestSnapshots()->forceCreate([
            'kind' => 'sent',
            'payload' => [
                'full_name' => $domain->fullName(),
                'expires_at' => $domain->expires_at->toDateTimeString(),
                'years' => $request->years,
            ],
            'created_at' => $time,
        ]);
    }

    /**
     * @param  list<string>  $roles  Contacts with none of these roles are left out.
     * @return array<string, mixed>
     */
    private function payload(DomainRequest $request, array $roles): array
    {
        $parties = $request->requestParties()->with(['requestPartyRoles' => fn ($query) => $query->whereIn('role', $roles)->orderBy('id')])
            ->whereHas('requestPartyRoles', fn ($query) => $query->whereIn('role', $roles))
            ->orderBy('id')
            ->get();

        return [
            'label' => $request->domain_label,
            'extension' => $request->domainExtension->name,
            'full_name' => $request->fullName(),
            'years' => $request->years,
            'parties' => $parties->map(fn (RequestParty $party) => [
                'roles' => $party->requestPartyRoles->pluck('role')->all(),
                'contact_id' => $party->contact_id,
                ...$party->only(Contact::PARTY_FIELDS),
            ])->all(),
            'name_servers' => $request->requestNameServers()->orderBy('position')->pluck('hostname')->all(),
        ];
    }
}
