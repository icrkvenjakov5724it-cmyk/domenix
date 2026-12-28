<?php

namespace Database\Seeders;

use App\Models\Contact;
use App\Models\Customer;
use App\Models\Domain;
use App\Models\DomainExtension;
use App\Models\DomainRequest;
use App\Models\User;
use App\Services\Registrar\SimulatedRegistrar;
use App\Services\SnapshotRecorder;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DomainSeeder extends Seeder
{
    private const NAME_SERVERS = ['ns1.alfapro.rs', 'ns2.alfapro.rs'];

    private Customer $customer;

    private User $client;

    private User $operator;

    /** @var Collection<int, Contact> */
    private Collection $contacts;

    /**
     * Seed the demo requests and domains of Alfapro IT. All data is fictional.
     */
    public function run(): void
    {
        if ($this->demoDomainsExist()) {
            return;
        }

        $this->customer = Customer::where('name', 'Alfapro IT d.o.o.')->firstOrFail();
        $this->client = User::where('email', 'marija.petrovic@alfapro.test')->firstOrFail();
        $this->operator = User::where('email', 'milica.markovic@domenix.test')->firstOrFail();
        $this->contacts = $this->customer->contacts()->get();

        DB::transaction(function () {
            $now = now()->startOfSecond();

            $this->seedRegisteredDomain('alfapro', 'rs', $now->copy()->addDays(200));
            $this->seedRegisteredDomain(
                'kafedunav',
                'com',
                $now->copy()->subDays(10),
                registrant: 'kontakt@kafedunav.test',
            );
            $this->seedRegisteredDomain('staraakcija', 'net', $now->copy()->subDays(40), nameServers: []);
            $this->seedRegisteredDomain(
                'stari-sajt',
                'org',
                $now->copy()->subDays(60),
                deletedAt: $now->copy()->subDays(20),
            );

            $this->seedRequest('alfaprodizajn', 'rs', [
                'submitted' => $now->copy()->subDay(),
            ]);
            $this->seedRequest('kafedunav', 'rs', [
                'submitted' => $now->copy()->subDays(3),
                'ready' => $now->copy()->subDays(2),
            ], registrant: 'kontakt@kafedunav.test');
            $this->seedRequest('alfa-pro', 'co.rs', [
                'submitted' => $now->copy()->subDays(8),
                'rejected' => $now->copy()->subDays(7),
            ], reason: 'Naziv sadrži tuđi zaštićeni znak; potrebna je saglasnost nosioca prava.');
            $this->seedRequest('fail-promo', 'net', [
                'submitted' => $now->copy()->subDays(6),
                'ready' => $now->copy()->subDays(5),
                'forwarded' => $now->copy()->subDays(5)->addHour(),
                'failed' => $now->copy()->subDays(5)->addHours(2),
            ], reason: 'Registar je odbio registraciju (simulirani neuspeh).');

            // Locked at the simulated registrar (config/domenix.php). Last, so the numbers of the others stay the same.
            $this->seedRegisteredDomain(
                'kafedunav',
                'net',
                $now->copy()->addDays(300),
                registrant: 'kontakt@kafedunav.test',
            );
        });
    }

    private function demoDomainsExist(): bool
    {
        $demoDomains = [['alfapro', 'rs'], ['kafedunav', 'com'], ['staraakcija', 'net'], ['stari-sajt', 'org'], ['kafedunav', 'net']];

        foreach ($demoDomains as [$label, $extension]) {
            $exists = Domain::where('label', $label)
                ->whereRelation('domainExtension', 'name', $extension)
                ->exists();

            if ($exists) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<string>  $nameServers
     */
    private function seedRegisteredDomain(
        string $label,
        string $extension,
        CarbonInterface $expiresAt,
        string $registrant = 'office@alfapro.test',
        array $nameServers = self::NAME_SERVERS,
        ?CarbonInterface $deletedAt = null,
    ): void {
        $registeredAt = $expiresAt->copy()->subYearNoOverflow();

        $request = $this->seedRequest($label, $extension, [
            'submitted' => $registeredAt->copy()->subDays(2),
            'ready' => $registeredAt->copy()->subDay(),
            'forwarded' => $registeredAt->copy()->subHour(),
            'registered' => $registeredAt,
        ], $registrant, $nameServers);

        $domain = Domain::forceCreate([
            'registration_request_id' => $request->id,
            'customer_id' => $request->customer_id,
            'label' => $label,
            'domain_extension_id' => $request->domain_extension_id,
            'registered_at' => $registeredAt,
            'expires_at' => $expiresAt,
            'registrar_name' => SimulatedRegistrar::NAME,
            'dns_active' => $nameServers !== [] && $deletedAt === null,
            'deleted_from_registry_at' => $deletedAt,
            'deleted_from_registry_by' => $deletedAt ? $this->operator->id : null,
            'created_at' => $registeredAt,
            'updated_at' => $deletedAt ?? $registeredAt,
        ]);

        foreach ($this->contactsByRole($registrant) as $role => $contact) {
            $domain->domainRoles()->create(['role' => $role, 'contact_id' => $contact->id]);
        }
    }

    /**
     * Create a registration request with everything that belongs to it.
     *
     * @param  array<string, CarbonInterface>  $history  Time of each status, in order; the last one is current.
     * @param  list<string>  $nameServers
     */
    private function seedRequest(
        string $label,
        string $extension,
        array $history,
        string $registrant = 'office@alfapro.test',
        array $nameServers = self::NAME_SERVERS,
        ?string $reason = null,
    ): DomainRequest {
        $status = array_key_last($history);

        $request = DomainRequest::forceCreate([
            'type' => 'registration',
            'status' => $status,
            'customer_id' => $this->customer->id,
            'submitted_by' => $this->client->id,
            'domain_label' => $label,
            'domain_extension_id' => DomainExtension::where('name', $extension)->firstOrFail()->id,
            'years' => 1,
            'rejection_reason' => $status === 'rejected' ? $reason : null,
            'failure_reason' => $status === 'failed' ? $reason : null,
            'submitted_at' => $history['submitted'],
            'created_at' => $history['submitted'],
            'updated_at' => $history[$status],
        ]);

        $this->seedParties($request, $this->contactsByRole($registrant));

        foreach ($nameServers as $index => $hostname) {
            $request->requestNameServers()->create(['hostname' => $hostname, 'position' => $index + 1]);
        }

        $this->seedSnapshots($request, $history);
        $this->seedProcessingLogs($request, $history, $reason);

        return $request;
    }

    /**
     * Each contact is copied once, even when it has more than one role.
     *
     * @param  array<string, Contact>  $contactsByRole
     */
    private function seedParties(DomainRequest $request, array $contactsByRole): void
    {
        $parties = [];

        foreach ($contactsByRole as $role => $contact) {
            $parties[$contact->id] ??= $request->requestParties()->create([
                'contact_id' => $contact->id,
                ...$contact->partyData(),
            ]);

            $request->requestPartyRoles()->create([
                'role' => $role,
                'request_party_id' => $parties[$contact->id]->id,
            ]);
        }
    }

    /**
     * @param  array<string, CarbonInterface>  $history
     */
    private function seedSnapshots(DomainRequest $request, array $history): void
    {
        $recorder = app(SnapshotRecorder::class);

        foreach (['submitted' => 'submitted', 'sent' => 'forwarded'] as $kind => $status) {
            if (isset($history[$status])) {
                $recorder->record($request, $kind, $history[$status]);
            }
        }
    }

    /**
     * @param  array<string, CarbonInterface>  $history
     */
    private function seedProcessingLogs(DomainRequest $request, array $history, ?string $reason): void
    {
        $previous = null;

        foreach ($history as $status => $time) {
            $request->processingLogs()->forceCreate([
                'user_id' => $status === 'submitted' ? $this->client->id : $this->operator->id,
                'action' => $status,
                'from_status' => $previous,
                'to_status' => $status,
                'note' => in_array($status, ['rejected', 'failed'], true) ? $reason : null,
                'created_at' => $time,
            ]);

            $previous = $status;
        }
    }

    /**
     * @return array<string, Contact>
     */
    private function contactsByRole(string $registrant): array
    {
        return array_map(fn (string $email) => $this->contacts->firstOrFail('email', $email), [
            'registrant' => $registrant,
            'admin' => 'marija.petrovic@alfapro.test',
            'tech' => 'jovan.nikolic@alfapro.test',
            'billing' => 'office@alfapro.test',
        ]);
    }
}
