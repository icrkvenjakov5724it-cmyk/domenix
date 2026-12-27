<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\DomainExtension;
use App\Models\DomainRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Saves a client's registration request with everything that belongs to it.
 */
class RegistrationSubmitter
{
    public function __construct(
        private readonly NameAvailability $availability,
        private readonly SnapshotRecorder $snapshots,
    ) {}

    /**
     * @param  array<string, mixed>  $data  Validated data of StoreRegistrationRequest.
     *
     * @throws ValidationException When the name is not available.
     */
    public function submit(User $client, array $data): DomainRequest
    {
        $label = $data['label'];
        $extension = DomainExtension::findOrFail($data['domain_extension_id']);

        // The registrar is asked before the transaction, so that no lock waits for its answer.
        $this->rejectIf($this->availability->problemWith($label, $extension));

        return DB::transaction(function () use ($client, $data, $label, $extension) {
            // Requests for the same extension wait here, so two clients cannot submit the same name at once.
            DomainExtension::whereKey($extension->id)->lockForUpdate()->first();
            $this->rejectIf($this->availability->requestInProgress($label, $extension));

            $now = now()->startOfSecond();

            $request = DomainRequest::create([
                'type' => 'registration',
                'status' => 'submitted',
                'customer_id' => $client->customer_id,
                'submitted_by' => $client->id,
                'domain_label' => $label,
                'domain_extension_id' => $extension->id,
                'years' => $data['years'],
                'submitted_at' => $now,
            ]);

            foreach ($data['parties'] as $party) {
                $this->saveParty($request, $client, $party);
            }

            foreach ($data['name_servers'] ?? [] as $index => $hostname) {
                $request->requestNameServers()->create(['hostname' => $hostname, 'position' => $index + 1]);
            }

            $this->snapshots->record($request, 'submitted', $now);

            $request->processingLogs()->forceCreate([
                'user_id' => $client->id,
                'action' => 'submitted',
                'to_status' => 'submitted',
                'created_at' => $now,
            ]);

            return $request;
        });
    }

    /**
     * Copy the contact into the request, first adding it to the directory when it is new.
     *
     * @param  array<string, mixed>  $party
     */
    private function saveParty(DomainRequest $request, User $client, array $party): void
    {
        $contact = isset($party['contact_id'])
            ? Contact::where('customer_id', $client->customer_id)->findOrFail($party['contact_id'])
            : Contact::create([
                ...$party['new'],
                'customer_id' => $client->customer_id,
                'updated_by' => $client->id,
            ]);

        $requestParty = $request->requestParties()->create([
            'contact_id' => $contact->id,
            ...$contact->partyData(),
        ]);

        foreach ($party['roles'] as $role) {
            $request->requestPartyRoles()->create(['role' => $role, 'request_party_id' => $requestParty->id]);
        }
    }

    private function rejectIf(?string $problem): void
    {
        if ($problem !== null) {
            throw ValidationException::withMessages(['label' => $problem]);
        }
    }
}
