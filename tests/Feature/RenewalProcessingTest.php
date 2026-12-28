<?php

namespace Tests\Feature;

use App\Models\Domain;
use App\Models\DomainRequest;
use App\Models\ProcessingLog;
use App\Models\User;
use App\Services\Registrar\RegistrarGateway;
use App\Services\Registrar\RenewalOutcome;
use App\Services\Registrar\SimulatedRegistrar;
use App\Services\RenewalSubmitter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class RenewalProcessingTest extends TestCase
{
    use RefreshDatabase;

    private const NOT_ALLOWED = 'Ova radnja nije dozvoljena u trenutnom statusu zahteva.';

    private const TOO_LATE = 'Domen je prešao u status Čeka brisanje i ne može da se produži. Zahtev treba odbiti.';

    private const LOCKED = 'Domen je zaključan kod registra; produženje nije moguće.';

    private const REASON = 'Domen više ne može da se produži.';

    private User $milica;

    private User $marija;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->milica = User::where('email', 'milica.markovic@domenix.test')->sole();
        $this->marija = User::where('email', 'marija.petrovic@alfapro.test')->sole();
        $this->actingAs($this->milica);
    }

    public function test_alfapro_rs_is_renewed_for_exactly_a_year_and_only_once(): void
    {
        $domain = $this->domain('alfapro.rs');
        $request = $this->submit($domain, 1);
        $newExpiry = $domain->expires_at->copy()->addYearNoOverflow();

        $this->act('forward', $request)
            ->assertRedirect(route('review-requests.show', $request))
            ->assertSessionHas('success', "Zahtev #{$request->id} je prosleđen registru.");
        $this->assertSame('forwarded', $request->fresh()->status);
        $this->assertLastLog($request, 'Prosleđen registru', 'submitted', 'forwarded', null);
        $this->assertEquals($domain->expires_at, $domain->fresh()->expires_at);

        $this->act('fetch-outcome', $request)
            ->assertRedirect(route('review-requests.show', $request))
            ->assertSessionHas('success', "Domen alfapro.rs je produžen do {$newExpiry->format('d.m.Y.')}");
        $this->assertSame('renewed', $request->fresh()->status);
        $this->assertLastLog($request, 'Produženje uspešno', 'forwarded', 'renewed', null);
        $this->assertSame($newExpiry->toDateTimeString(), $domain->fresh()->expires_at->toDateTimeString());

        $logs = $request->processingLogs()->count();
        $this->act('fetch-outcome', $request)->assertSessionHasErrors(['request' => self::NOT_ALLOWED]);
        $this->assertSame($newExpiry->toDateTimeString(), $domain->fresh()->expires_at->toDateTimeString());
        $this->assertSame($logs, $request->processingLogs()->count());

        $this->actingAs($this->marija);
        $this->get(route('domains.show', $domain))->assertSee(['Datum isteka', $newExpiry->format('d.m.Y.'), 'Produži registraciju']);
        $this->get(route('registration-requests.index'))->assertSeeInOrder(["#{$request->id}", 'alfapro.rs', 'Produženje', 'Produžen']);
    }

    public function test_only_the_name_the_expiry_and_the_period_are_sent(): void
    {
        $domain = $this->domain('alfapro.rs');
        $request = $this->submit($domain, 2);
        $sent = null;
        $this->mock(RegistrarGateway::class)
            ->shouldReceive('submitRenewal')->once()
            ->andReturnUsing(function (array $payload) use (&$sent) {
                $sent = $payload;
            });

        $this->act('forward', $request)->assertSessionHasNoErrors();

        $this->assertEquals([
            'full_name' => 'alfapro.rs',
            'expires_at' => $domain->expires_at->toDateTimeString(),
            'years' => 2,
        ], $sent);
        $this->assertEquals($sent, $request->requestSnapshots()->where('kind', 'sent')->sole()->payload);

        $html = $this->get(route('review-requests.show', $request))->assertOk()->getContent();
        $shown = str($html)->between('Snimak „poslato“', '</details>');
        $this->assertTrue($shown->contains(['Postojeći istek']));
        $this->assertFalse($shown->contains(['novi istek', 'Platilac']));
    }

    public function test_page_of_the_domain_keeps_the_data_sent_with_the_registration(): void
    {
        $domain = $this->domain('alfapro.rs');
        $this->act('forward', $this->submit($domain, 1));

        $this->get(route('review-domains.show', $domain))
            ->assertOk()
            ->assertSeeInOrder(['Podaci poslati registru', 'jovan.nikolic@alfapro.test', 'ns1.alfapro.rs'])
            ->assertDontSee('Podaci u imeniku se razlikuju');
        $this->actingAs($this->marija)->get(route('domains.show', $domain))->assertOk()->assertSee('ns1.alfapro.rs');
    }

    public function test_domain_in_the_grace_period_is_renewed_from_the_old_expiry(): void
    {
        $domain = $this->domain('kafedunav.com');
        $this->assertSame('grace', $domain->status());
        $request = $this->submit($domain, 1);

        $this->act('forward', $request);
        $this->act('fetch-outcome', $request)->assertSessionHasNoErrors();

        $this->assertSame(
            $domain->expires_at->copy()->addYearNoOverflow()->toDateTimeString(),
            $domain->fresh()->expires_at->toDateTimeString(),
        );
        $this->assertSame('active', $domain->fresh()->status());
    }

    public function test_locked_domain_is_not_renewed(): void
    {
        $domain = $this->domain('kafedunav.net');
        $request = $this->submit($domain, 1);
        $this->act('forward', $request)->assertSessionHasNoErrors();

        $this->act('fetch-outcome', $request)
            ->assertRedirect(route('review-requests.show', $request))
            ->assertSessionHasErrors(['request' => 'Produženje domena kafedunav.net nije uspelo.']);

        $this->assertSame(['failed', self::LOCKED], [$request->fresh()->status, $request->fresh()->failure_reason]);
        $this->assertLastLog($request, 'Produženje neuspešno', 'forwarded', 'failed', self::LOCKED);
        $this->assertSame('renewal_failed', $request->processingLogs()->latest('id')->first()->action);
        $this->assertSame($domain->expires_at->toDateTimeString(), $domain->fresh()->expires_at->toDateTimeString());
        $this->assertEquals($domain->getAttributes(), $domain->fresh()->getAttributes());

        $this->actingAs($this->marija)->get(route('registration-requests.show', $request))
            ->assertSee(['Produženje neuspešno', 'Razlog neuspeha', self::LOCKED, 'Domen nije produžen']);
    }

    #[TestWith(['submitted', 'Traženi novi istek', false])]
    #[TestWith(['forwarded', 'Traženi novi istek', false])]
    #[TestWith(['rejected', 'Traženi novi istek', true])]
    #[TestWith(['failed', 'Traženi novi istek', true])]
    #[TestWith(['renewed', 'Novi istek', false])]
    public function test_request_page_says_whether_the_domain_was_renewed(string $status, string $label, bool $notRenewed): void
    {
        $domain = $this->domain('alfapro.rs');
        $request = $this->submit($domain, 1);
        $request->update(['status' => $status]);
        $note = "Domen nije produžen; istek je ostao {$domain->expires_at->format('d.m.Y.')}";
        $other = $label === 'Novi istek' ? 'Traženi novi istek' : '>Novi istek<';

        foreach ([[$this->milica, 'review-requests.show'], [$this->marija, 'registration-requests.show']] as [$user, $route]) {
            $page = $this->actingAs($user)->get(route($route, $request))
                ->assertOk()
                ->assertSee(">{$label}<", false)
                ->assertDontSee($other, false);
            $notRenewed ? $page->assertSee($note) : $page->assertDontSee('Domen nije produžen');
        }
    }

    public function test_domain_that_waits_for_deletion_cannot_be_forwarded_but_can_be_rejected(): void
    {
        $domain = $this->domain('kafedunav.com');
        $request = $this->submit($domain, 1);
        $this->travelTo($domain->expires_at->copy()->addDays(30));
        $this->assertSame('pending_deletion', $domain->fresh()->status());

        $this->act('forward', $request)
            ->assertRedirect(route('review-requests.show', $request))
            ->assertSessionHasErrors(['request' => self::TOO_LATE]);
        $this->assertUnchanged($request, 'submitted');

        $this->act('reject', $request, ['rejection_reason' => self::REASON])->assertSessionHasNoErrors();
        $this->assertSame(['rejected', self::REASON], [$request->fresh()->status, $request->fresh()->rejection_reason]);
        $this->assertLastLog($request, 'Zahtev odbijen', 'submitted', 'rejected', self::REASON);
        $this->assertEquals($domain->expires_at, $domain->fresh()->expires_at);

        // Nothing prevents the deletion any more.
        $this->post(route('review-domains.record-deletion', $domain))->assertSessionHasNoErrors();
    }

    public function test_deleted_domain_cannot_be_forwarded(): void
    {
        $domain = $this->domain('alfapro.rs');
        $request = $this->submit($domain, 1);
        $domain->update(['deleted_from_registry_at' => now()]);

        $this->act('forward', $request)
            ->assertSessionHasErrors(['request' => 'Domen je obrisan i ne može da se produži. Zahtev treba odbiti.']);

        $this->assertUnchanged($request, 'submitted');
    }

    public function test_renewal_forwarded_in_the_grace_period_gets_its_outcome_after_it(): void
    {
        $domain = $this->domain('kafedunav.com');
        $request = $this->submit($domain, 1);
        $this->act('forward', $request)->assertSessionHasNoErrors();
        $this->travelTo($domain->expires_at->copy()->addDays(31));
        $this->assertSame('pending_deletion', $domain->fresh()->status());
        $this->post(route('review-domains.record-deletion', $domain))->assertSessionHasErrors('domain');

        $this->act('fetch-outcome', $request)->assertSessionHasNoErrors();

        $this->assertSame('renewed', $request->fresh()->status);
        $this->assertSame(
            $domain->expires_at->copy()->addYearNoOverflow()->toDateTimeString(),
            $domain->fresh()->expires_at->toDateTimeString(),
        );
        $this->assertSame('active', $domain->fresh()->status());
    }

    public function test_simulated_registrar_refuses_a_deleted_domain(): void
    {
        $domain = $this->domain('alfapro.rs');
        $request = $this->submit($domain, 1);
        $this->assertEquals(RenewalOutcome::renewed(), (new SimulatedRegistrar)->fetchRenewalOutcome($request->fresh()));

        $domain->update(['deleted_from_registry_at' => now()]);

        $this->assertEquals(
            RenewalOutcome::failed('Domen je u međuvremenu obrisan.'),
            (new SimulatedRegistrar)->fetchRenewalOutcome($request->fresh()),
        );
    }

    public function test_nothing_changes_while_the_registrar_is_not_available(): void
    {
        $domain = $this->domain('alfapro.rs');
        $request = $this->submit($domain, 1);
        $available = false;
        $answer = function () use (&$available) {
            return $available ? RenewalOutcome::renewed() : throw new RuntimeException('Connection timed out');
        };
        $registrar = $this->mock(RegistrarGateway::class);
        $registrar->shouldReceive('submitRenewal')->twice()->andReturnUsing(function () use ($answer) {
            $answer();
        });
        $registrar->shouldReceive('fetchRenewalOutcome')->twice()->andReturnUsing($answer);

        $this->act('forward', $request)
            ->assertSessionHasErrors(['request' => 'Registar trenutno nije dostupan. Zahtev nije prosleđen; pokušajte ponovo.']);
        $this->assertSame('submitted', $request->fresh()->status);
        $this->assertSame(['submitted'], $request->requestSnapshots()->pluck('kind')->all());
        $this->assertLastLog($request, 'Neuspešno prosleđivanje', 'submitted', 'submitted', 'Connection timed out');

        $available = true;
        $this->act('forward', $request)->assertSessionHasNoErrors();

        $available = false;
        $this->act('fetch-outcome', $request)
            ->assertSessionHasErrors(['request' => 'Registar trenutno nije dostupan. Ishod nije preuzet; pokušajte ponovo.']);
        $this->assertSame('forwarded', $request->fresh()->status);
        $this->assertEquals($domain->expires_at, $domain->fresh()->expires_at);
        $this->assertLastLog($request, 'Neuspešno preuzimanje ishoda', 'forwarded', 'forwarded', 'Connection timed out');

        $available = true;
        $this->act('fetch-outcome', $request)->assertSessionHasNoErrors();
        $this->assertSame('renewed', $request->fresh()->status);
    }

    public function test_status_is_not_changed_when_the_domain_cannot_be_saved(): void
    {
        $domain = $this->domain('alfapro.rs');
        $request = $this->submit($domain, 1);
        $request->update(['status' => 'forwarded']);
        Domain::updating(fn () => throw new RuntimeException('Simulated failure'));

        $this->act('fetch-outcome', $request)->assertServerError();

        $this->assertUnchanged($request, 'forwarded');
        $this->assertEquals($domain->expires_at, $domain->fresh()->expires_at);
    }

    #[TestWith([null])]
    #[TestWith(['Kratko'])]
    public function test_rejection_needs_a_reason(?string $reason): void
    {
        $request = $this->submit($this->domain('alfapro.rs'), 1);

        $this->act('reject', $request, ['rejection_reason' => $reason])->assertSessionHasErrors('rejection_reason');

        $this->assertUnchanged($request, 'submitted');
    }

    #[TestWith(['submitted', ['forward', 'reject']])]
    #[TestWith(['forwarded', ['fetch-outcome']])]
    #[TestWith(['renewed', []])]
    #[TestWith(['failed', []])]
    #[TestWith(['rejected', []])]
    public function test_only_the_actions_of_the_status_are_offered_and_allowed(string $status, array $offered): void
    {
        $request = $this->submit($this->domain('alfapro.rs'), 1);
        $request->update(['status' => $status]);

        $page = $this->get(route('review-requests.show', $request))
            ->assertOk()
            ->assertDontSee(['Spreman za prosleđivanje', 'Ispravi podatke']);

        foreach (['mark-ready', 'return-to-review', 'forward', 'fetch-outcome', 'reject'] as $action) {
            $form = 'action="'.route("review-requests.$action", $request).'"';

            if (in_array($action, $offered, true)) {
                $page->assertSee($form, false);

                continue;
            }

            $page->assertDontSee($form, false);
            $this->act($action, $request, ['rejection_reason' => self::REASON])->assertSessionHasErrors(['request' => self::NOT_ALLOWED]);
        }

        $this->assertUnchanged($request, $status);
    }

    #[TestWith(['client'])]
    #[TestWith(['admin'])]
    public function test_client_and_admin_have_no_access(string $role): void
    {
        $request = $this->submit($this->domain('alfapro.rs'), 1);
        $this->actingAs($role === 'client' ? $this->marija : User::where('role', 'admin')->firstOrFail());

        $this->act('forward', $request)->assertForbidden();
        $this->act('reject', $request, ['rejection_reason' => self::REASON])->assertForbidden();
        $this->assertUnchanged($request, 'submitted');

        $request->update(['status' => 'forwarded']);
        $this->act('fetch-outcome', $request)->assertForbidden();
        $this->assertUnchanged($request, 'forwarded');
    }

    private function submit(Domain $domain, int $years): DomainRequest
    {
        return app(RenewalSubmitter::class)->submit($domain, $this->marija, $years);
    }

    private function act(string $action, DomainRequest $request, array $data = []): TestResponse
    {
        return $this->from(route('review-requests.show', $request))
            ->post(route("review-requests.$action", $request), $data);
    }

    private function assertLastLog(DomainRequest $request, string $label, string $from, string $to, ?string $note): void
    {
        /** @var ProcessingLog $log */
        $log = $request->processingLogs()->latest('id')->first();

        $this->assertSame(
            [$label, $from, $to, $this->milica->id, $note],
            [$log->actionLabel(), $log->from_status, $log->to_status, $log->user_id, $log->note],
        );
    }

    /**
     * Only the submission is recorded.
     */
    private function assertUnchanged(DomainRequest $request, string $status): void
    {
        $this->assertSame($status, $request->fresh()->status);
        $this->assertSame(1, $request->processingLogs()->count());
        $this->assertSame(['submitted'], $request->requestSnapshots()->pluck('kind')->all());
    }

    private function domain(string $name): Domain
    {
        [$label, $extension] = explode('.', $name, 2);

        return Domain::where('label', $label)->whereRelation('domainExtension', 'name', $extension)->sole();
    }
}
