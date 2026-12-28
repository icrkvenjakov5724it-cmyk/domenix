<?php

namespace Tests\Feature;

use App\Models\Domain;
use App\Models\DomainRequest;
use App\Models\DomainRole;
use App\Models\RequestSnapshot;
use App\Models\User;
use App\Services\Registrar\RegistrarGateway;
use App\Services\Registrar\RegistrationOutcome;
use App\Services\Registrar\SimulatedRegistrar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class ForwardRequestTest extends TestCase
{
    use RefreshDatabase;

    private const NOT_ALLOWED = 'Ova radnja nije dozvoljena u trenutnom statusu zahteva.';

    private const SIMULATED_FAILURE = 'Registar je odbio registraciju (simulirani neuspeh).';

    private User $milica;

    private User $marija;

    /** The demo request #6, kafedunav.rs, which is ready. */
    private DomainRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->milica = User::where('email', 'milica.markovic@domenix.test')->sole();
        $this->marija = User::where('email', 'marija.petrovic@alfapro.test')->sole();
        $this->request = DomainRequest::where('status', 'ready')->sole();
        $this->actingAs($this->milica);
    }

    public function test_forwarding_sends_the_data_without_the_billing_contact(): void
    {
        $this->assertSame([6, 'kafedunav.rs'], [$this->request->id, $this->request->fullName()]);
        // What is sent comes from the request, not from the directory.
        $this->request->requestParties()->where('email', 'kontakt@kafedunav.test')->sole()->update(['email' => 'novi@kafedunav.test']);

        $sent = null;
        $this->mock(RegistrarGateway::class)
            ->shouldReceive('submitRegistration')->once()
            ->andReturnUsing(function (array $payload) use (&$sent) {
                $sent = $payload;
            });

        $this->act('forward')
            ->assertRedirect(route('review-requests.show', $this->request))
            ->assertSessionHas('success', 'Zahtev #6 je prosleđen registru.');

        $this->assertSame('forwarded', $this->request->fresh()->status);
        $this->assertLastLog('forwarded', 'ready', 'forwarded', null);

        $snapshot = $this->request->requestSnapshots()->where('kind', 'sent')->sole()->payload;
        $this->assertSame($snapshot, $sent);
        $this->assertSame(
            ['kafedunav', 'rs', 1, ['ns1.alfapro.rs', 'ns2.alfapro.rs']],
            [$sent['label'], $sent['extension'], $sent['years'], $sent['name_servers']],
        );
        $this->assertSame(
            [
                'novi@kafedunav.test' => ['registrant'],
                'marija.petrovic@alfapro.test' => ['admin'],
                'jovan.nikolic@alfapro.test' => ['tech'],
            ],
            array_column($sent['parties'], 'roles', 'email'),
        );
        $this->assertStringNotContainsString('office@alfapro.test', json_encode($sent));
        $this->assertStringNotContainsString('billing', json_encode($sent));
    }

    public function test_contact_with_another_role_is_sent_without_the_billing_role(): void
    {
        $registrant = $this->request->requestPartyRoles()->where('role', 'registrant')->sole()->request_party_id;
        $this->request->requestPartyRoles()->where('role', 'billing')->sole()->update(['request_party_id' => $registrant]);

        $this->act('forward')->assertSessionHasNoErrors();

        $parties = $this->request->requestSnapshots()->where('kind', 'sent')->sole()->payload['parties'];
        $this->assertSame(['registrant'], collect($parties)->firstWhere('email', 'kontakt@kafedunav.test')['roles']);
    }

    #[TestWith(['submitted'])]
    #[TestWith(['forwarded'])]
    #[TestWith(['registered'])]
    public function test_only_a_ready_request_may_be_forwarded(string $status): void
    {
        $this->request->update(['status' => $status]);

        $this->act('forward')
            ->assertRedirect(route('review-requests.show', $this->request))
            ->assertSessionHasErrors(['request' => self::NOT_ALLOWED]);

        $this->assertUnchanged($status);
    }

    public function test_renewal_may_not_be_forwarded_as_a_registration(): void
    {
        $this->request->update(['type' => 'renewal', 'status' => 'submitted', 'domain_id' => 1]);
        // The copies of a registration have other data than those of a renewal.
        $this->request->requestSnapshots()->delete();

        $this->get(route('review-requests.show', $this->request))->assertOk()->assertDontSee('Prosledi registru');
        $this->act('forward')->assertSessionHasErrors(['request' => self::NOT_ALLOWED]);

        $this->assertSame('submitted', $this->request->fresh()->status);
        $this->assertSame(2, $this->request->processingLogs()->count());
        $this->assertSame(0, $this->request->requestSnapshots()->count());
    }

    public function test_request_stays_ready_when_the_registrar_is_not_available(): void
    {
        $available = false;
        $this->mock(RegistrarGateway::class)
            ->shouldReceive('submitRegistration')->twice()
            ->andReturnUsing(function () use (&$available) {
                $available || throw new RuntimeException('Connection timed out');
            });

        $this->act('forward')
            ->assertRedirect(route('review-requests.show', $this->request))
            ->assertSessionHasErrors(['request' => 'Registar trenutno nije dostupan. Zahtev nije prosleđen; pokušajte ponovo.']);

        $this->assertSame('ready', $this->request->fresh()->status);
        $this->assertSame(['submitted'], $this->request->requestSnapshots()->pluck('kind')->all());
        $this->assertSame(3, $this->request->processingLogs()->count());
        $this->assertLastLog('forward_failed', 'ready', 'ready', 'Connection timed out');
        $this->assertFailureInHistory('Neuspešno prosleđivanje');

        $available = true;
        $this->act('forward')->assertSessionHasNoErrors();
        $this->assertSame('forwarded', $this->request->fresh()->status);
    }

    public function test_request_stays_forwarded_when_the_outcome_cannot_be_fetched(): void
    {
        $this->request->update(['status' => 'forwarded']);
        $available = false;
        $registrar = $this->mock(RegistrarGateway::class);
        $registrar->shouldReceive('name')->andReturn(SimulatedRegistrar::NAME);
        $registrar->shouldReceive('fetchOutcome')->twice()
            ->andReturnUsing(function () use (&$available) {
                return $available ? RegistrationOutcome::registered() : throw new RuntimeException('Connection timed out');
            });

        $this->act('fetch-outcome')
            ->assertRedirect(route('review-requests.show', $this->request))
            ->assertSessionHasErrors(['request' => 'Registar trenutno nije dostupan. Ishod nije preuzet; pokušajte ponovo.']);

        $this->assertSame('forwarded', $this->request->fresh()->status);
        $this->assertNull($this->request->fresh()->failure_reason);
        $this->assertFalse(Domain::where('registration_request_id', $this->request->id)->exists());
        $this->assertSame(3, $this->request->processingLogs()->count());
        $this->assertLastLog('outcome_failed', 'forwarded', 'forwarded', 'Connection timed out');
        $this->assertFailureInHistory('Neuspešno preuzimanje ishoda');

        $available = true;
        $this->act('fetch-outcome')->assertSessionHasNoErrors();
        $this->assertSame('registered', $this->request->fresh()->status);
    }

    public function test_our_own_error_is_not_reported_as_an_unavailable_registrar(): void
    {
        RequestSnapshot::creating(fn () => throw new RuntimeException('Simulated failure'));

        $this->act('forward')->assertServerError();

        $this->assertUnchanged('ready');
    }

    public function test_successful_outcome_creates_the_domain(): void
    {
        $this->freezeSecond();
        $this->request->update(['years' => 3]);
        $this->act('forward');

        $this->act('fetch-outcome')
            ->assertRedirect(route('review-requests.show', $this->request))
            ->assertSessionHas('success', 'Domen kafedunav.rs je registrovan.');

        $this->assertSame('registered', $this->request->fresh()->status);
        $this->assertLastLog('registered', 'forwarded', 'registered', null);

        $domain = Domain::where('registration_request_id', $this->request->id)->sole();
        $this->assertSame('kafedunav.rs', $domain->fullName());
        $this->assertSame($this->request->customer_id, $domain->customer_id);
        $this->assertSame('Simulirani registar', $domain->registrar_name);
        $this->assertTrue($domain->dns_active);
        $this->assertSame(now()->toDateTimeString(), $domain->registered_at->toDateTimeString());
        $this->assertSame(now()->addYears(3)->toDateTimeString(), $domain->expires_at->toDateTimeString());

        $roles = $domain->domainRoles()->with('contact')->get()
            ->mapWithKeys(fn (DomainRole $role) => [$role->role => $role->contact->email])->all();
        $this->assertEquals([
            'registrant' => 'kontakt@kafedunav.test',
            'admin' => 'marija.petrovic@alfapro.test',
            'tech' => 'jovan.nikolic@alfapro.test',
            'billing' => 'office@alfapro.test',
        ], $roles);

        $this->actingAs($this->marija)->get(route('registration-requests.show', $this->request))
            ->assertSee(['Registrovan', 'Registracija uspešna'])
            ->assertDontSee('Snimak „poslato“');
    }

    public function test_domain_registered_on_a_leap_day_expires_at_the_end_of_february(): void
    {
        $this->travelTo('2028-02-29 10:00:00');
        $this->request->requestNameServers()->delete();
        $this->request->update(['status' => 'forwarded']);

        $this->act('fetch-outcome')->assertSessionHasNoErrors();

        $domain = Domain::where('registration_request_id', $this->request->id)->sole();
        $this->assertSame('2029-02-28 10:00:00', $domain->expires_at->toDateTimeString());
        $this->assertFalse($domain->dns_active);
    }

    public function test_failed_outcome_keeps_the_reason_and_creates_no_domain(): void
    {
        $this->request->update(['domain_label' => 'fail-test2']);
        $domains = Domain::count();
        $this->act('forward')->assertSessionHasNoErrors();

        $this->act('fetch-outcome')
            ->assertRedirect(route('review-requests.show', $this->request))
            ->assertSessionHasErrors(['request' => 'Registracija domena fail-test2.rs nije uspela.']);

        $this->assertSame('failed', $this->request->fresh()->status);
        $this->assertSame(self::SIMULATED_FAILURE, $this->request->fresh()->failure_reason);
        $this->assertLastLog('failed', 'forwarded', 'failed', self::SIMULATED_FAILURE);
        $this->assertSame($domains, Domain::count());

        $this->actingAs($this->marija)->get(route('registration-requests.show', $this->request))
            ->assertSee(['Registracija neuspešna', 'Razlog neuspeha', self::SIMULATED_FAILURE]);
    }

    public function test_reason_given_by_another_registrar_is_kept(): void
    {
        $this->request->update(['status' => 'forwarded']);
        $this->mock(RegistrarGateway::class)
            ->shouldReceive('fetchOutcome')->once()->andReturn(RegistrationOutcome::failed('Nedostaje dokumentacija.'));

        $this->act('fetch-outcome');

        $this->assertSame('Nedostaje dokumentacija.', $this->request->fresh()->failure_reason);
    }

    public function test_simulated_outcome_depends_on_existing_domains_and_is_repeatable(): void
    {
        $registrar = new SimulatedRegistrar;
        $this->assertEquals(RegistrationOutcome::registered(), $registrar->fetchOutcome($this->request));

        $domain = Domain::where('label', 'stari-sajt')->sole();
        $domain->update(['label' => 'kafedunav', 'domain_extension_id' => $this->request->domain_extension_id]);
        $this->assertEquals(RegistrationOutcome::registered(), $registrar->fetchOutcome($this->request), 'deleted domain');

        $domain->update(['deleted_from_registry_at' => null]);
        $taken = RegistrationOutcome::failed('Domen je u međuvremenu registrovan.');
        $this->assertEquals($taken, $registrar->fetchOutcome($this->request));
        $this->assertEquals($taken, $registrar->fetchOutcome($this->request));
    }

    #[TestWith(['submitted'])]
    #[TestWith(['ready'])]
    #[TestWith(['registered'])]
    #[TestWith(['failed'])]
    public function test_outcome_may_be_fetched_only_for_a_forwarded_request(string $status): void
    {
        $this->request->update(['status' => $status]);
        $this->mock(RegistrarGateway::class)->shouldNotReceive('fetchOutcome');

        $this->act('fetch-outcome')->assertSessionHasErrors(['request' => self::NOT_ALLOWED]);

        $this->assertUnchanged($status);
    }

    public function test_outcome_may_not_be_fetched_again_for_a_registered_request(): void
    {
        $this->act('forward');
        $this->act('fetch-outcome');
        $logs = $this->request->processingLogs()->count();

        $this->act('fetch-outcome')->assertSessionHasErrors(['request' => self::NOT_ALLOWED]);

        $this->assertSame('registered', $this->request->fresh()->status);
        $this->assertSame(1, Domain::where('registration_request_id', $this->request->id)->count());
        $this->assertSame($logs, $this->request->processingLogs()->count());
    }

    public function test_status_is_not_changed_when_the_domain_cannot_be_saved(): void
    {
        $this->request->update(['status' => 'forwarded']);
        DomainRole::creating(fn () => throw new RuntimeException('Simulated failure'));

        $this->act('fetch-outcome')->assertServerError();

        $this->assertUnchanged('forwarded');
    }

    public function test_operator_sees_the_sent_snapshot(): void
    {
        $this->get(route('review-requests.show', $this->request))->assertDontSee('Snimak „poslato“');
        $this->act('forward');

        $html = $this->get(route('review-requests.show', $this->request))
            ->assertSeeInOrder(['Snimak „podneto“', 'Snimak „poslato“', 'Istorija obrade'])
            ->getContent();

        $sent = str($html)->between('Snimak „poslato“', '</details>');
        $this->assertTrue($sent->contains('kontakt@kafedunav.test'));
        $this->assertFalse($sent->contains('office@alfapro.test'));
    }

    #[TestWith(['client'])]
    #[TestWith(['admin'])]
    public function test_client_and_admin_have_no_access(string $role): void
    {
        $this->actingAs($role === 'client' ? $this->marija : User::where('role', 'admin')->firstOrFail());

        $this->act('forward')->assertForbidden();
        $this->assertUnchanged('ready');

        $this->request->update(['status' => 'forwarded']);
        $this->act('fetch-outcome')->assertForbidden();
        $this->assertUnchanged('forwarded');
    }

    private function act(string $action): TestResponse
    {
        return $this->from(route('review-requests.show', $this->request))
            ->post(route("review-requests.$action", $this->request));
    }

    private function assertLastLog(string $action, string $from, string $to, ?string $note): void
    {
        $log = $this->request->processingLogs()->latest('id')->first();

        $this->assertSame(
            [$action, $from, $to, $this->milica->id, $note],
            [$log->action, $log->from_status, $log->to_status, $log->user_id, $log->note],
        );
    }

    /**
     * The operator sees the error message, the client only that the attempt failed.
     */
    private function assertFailureInHistory(string $label): void
    {
        $this->get(route('review-requests.show', $this->request))
            ->assertSeeInOrder(['Registar trenutno nije dostupan.', 'Istorija obrade', $label, 'Connection timed out']);
        $this->actingAs($this->marija)->get(route('registration-requests.show', $this->request))
            ->assertSee($label)
            ->assertDontSee('Connection timed out');
        $this->actingAs($this->milica);
    }

    /**
     * Nothing was sent, recorded or registered.
     */
    private function assertUnchanged(string $status): void
    {
        $this->assertSame($status, $this->request->fresh()->status);
        $this->assertSame(2, $this->request->processingLogs()->count());
        $this->assertSame(['submitted'], $this->request->requestSnapshots()->pluck('kind')->all());
        $this->assertFalse(Domain::where('registration_request_id', $this->request->id)->exists());
    }
}
