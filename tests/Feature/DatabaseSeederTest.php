<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Domain;
use App\Models\DomainExtension;
use App\Models\DomainRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_demo_data_is_seeded(): void
    {
        $this->assertDatabaseCount('domain_extensions', 6);
        $this->assertSame(['info'], DomainExtension::where('is_active', false)->pluck('name')->all());

        $this->assertDatabaseCount('customers', 2);
        $this->assertDatabaseCount('users', 5);
        $this->assertSame(0, User::whereNull('email_verified_at')->count());

        $this->assertDatabaseCount('contacts', 5);
        $admin = User::where('role', 'admin')->sole();
        $this->assertSame(5, Contact::where('updated_by', $admin->id)->where('country', 'RS')->count());
    }

    public function test_seeding_twice_does_not_duplicate_data(): void
    {
        $this->seed();

        $this->assertDatabaseCount('domain_extensions', 6);
        $this->assertDatabaseCount('customers', 2);
        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseCount('contacts', 5);
        $this->assertDatabaseCount('domain_requests', 9);
        $this->assertDatabaseCount('domains', 5);
    }

    public function test_demo_requests_and_domains_are_seeded(): void
    {
        $this->assertDatabaseCount('domain_requests', 9);
        $this->assertDatabaseCount('domains', 5);

        foreach (Domain::with('domainRoles')->get() as $domain) {
            $this->assertEqualsCanonicalizing(
                ['registrant', 'admin', 'tech', 'billing'],
                $domain->domainRoles->pluck('role')->all(),
            );
        }
    }

    public function test_one_party_is_registrant_and_billing_contact_for_alfapro_rs(): void
    {
        $request = $this->demoRequest('alfapro', 'rs');
        $partyIds = $request->requestPartyRoles()->pluck('request_party_id', 'role');

        $this->assertCount(4, $partyIds);
        $this->assertSame($partyIds['registrant'], $partyIds['billing']);
        $this->assertSame(3, $request->requestParties()->count());
    }

    public function test_kafe_dunav_is_registrant_for_kafedunav_rs(): void
    {
        $registrant = $this->demoRequest('kafedunav', 'rs')
            ->requestPartyRoles()
            ->where('role', 'registrant')
            ->sole()
            ->requestParty;

        $this->assertSame('Kafe Dunav d.o.o.', $registrant->company_name);
    }

    public function test_kafedunav_net_is_active_and_locked_at_the_registrar(): void
    {
        $domain = $this->demoRequest('kafedunav', 'net')->hasOne(Domain::class, 'registration_request_id')->sole();

        $this->assertSame('Alfapro IT d.o.o.', $domain->customer->name);
        $this->assertSame('active', $domain->status());
        $this->assertEqualsWithDelta(now()->addDays(300)->timestamp, $domain->expires_at->timestamp, 60);
        $this->assertEquals(
            [
                'registrant' => 'kontakt@kafedunav.test',
                'admin' => 'marija.petrovic@alfapro.test',
                'tech' => 'jovan.nikolic@alfapro.test',
                'billing' => 'office@alfapro.test',
            ],
            $domain->domainRoles->mapWithKeys(fn ($role) => [$role->role => $role->contact->email])->all(),
        );
        $this->assertSame([$domain->fullName()], config('domenix.locked_domains'));
    }

    public function test_dns_is_active_only_for_domains_with_name_servers_that_are_not_deleted(): void
    {
        $this->assertEqualsCanonicalizing(
            ['alfapro', 'kafedunav', 'kafedunav'],
            Domain::where('dns_active', true)->pluck('label')->all(),
        );
        $this->assertFalse(Domain::where('label', 'stari-sajt')->sole()->dns_active);
    }

    public function test_deleted_domain_records_when_and_by_whom(): void
    {
        $domain = Domain::where('label', 'stari-sajt')->sole();

        $this->assertNotNull($domain->deleted_from_registry_at);
        $this->assertSame('milica.markovic@domenix.test', $domain->deletedFromRegistryBy->email);
        $this->assertSame(1, Domain::whereNotNull('deleted_from_registry_at')->count());
    }

    public function test_rejected_and_failed_requests_have_a_reason(): void
    {
        $this->assertSame(
            'Naziv sadrži tuđi zaštićeni znak; potrebna je saglasnost nosioca prava.',
            DomainRequest::where('status', 'rejected')->sole()->rejection_reason,
        );
        $this->assertSame(
            'Registar je odbio registraciju (simulirani neuspeh).',
            DomainRequest::where('status', 'failed')->sole()->failure_reason,
        );
    }

    public function test_request_history_and_snapshots_match_the_status(): void
    {
        $expected = [
            'alfapro.rs' => [['submitted', 'ready', 'forwarded', 'registered'], ['submitted', 'sent']],
            'kafedunav.net' => [['submitted', 'ready', 'forwarded', 'registered'], ['submitted', 'sent']],
            'alfaprodizajn.rs' => [['submitted'], ['submitted']],
            'kafedunav.rs' => [['submitted', 'ready'], ['submitted']],
            'alfa-pro.co.rs' => [['submitted', 'rejected'], ['submitted']],
            'fail-promo.net' => [['submitted', 'ready', 'forwarded', 'failed'], ['submitted', 'sent']],
        ];

        foreach ($expected as $name => [$statuses, $snapshots]) {
            $request = $this->demoRequest(...explode('.', $name, 2));
            $logs = $request->processingLogs()->orderBy('id')->get();

            $this->assertSame($statuses, $logs->pluck('to_status')->all(), $name);
            $this->assertSame([null, ...array_slice($statuses, 0, -1)], $logs->pluck('from_status')->all(), $name);
            $this->assertSame(end($statuses), $request->status, $name);
            $this->assertSame($snapshots, $request->requestSnapshots()->orderBy('id')->pluck('kind')->all(), $name);
        }
    }

    private function demoRequest(string $label, string $extension): DomainRequest
    {
        return DomainRequest::where('domain_label', $label)
            ->whereRelation('domainExtension', 'name', $extension)
            ->sole();
    }

    public function test_marija_can_log_in(): void
    {
        $this->post('/login', ['email' => 'marija.petrovic@alfapro.test', 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs(User::where('email', 'marija.petrovic@alfapro.test')->sole());
    }

    public function test_inactive_petar_cannot_log_in(): void
    {
        $this->post('/login', ['email' => 'petar.ilic@domenix.test', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Nalog je deaktiviran. Obratite se administratoru.']);

        $this->assertGuest();
    }
}
