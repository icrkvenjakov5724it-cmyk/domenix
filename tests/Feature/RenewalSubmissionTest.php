<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Domain;
use App\Models\DomainRequest;
use App\Models\User;
use App\Services\RenewalCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class RenewalSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private const PENDING_DELETION = 'Domen čeka brisanje i ne može da se produži.';

    private const ALREADY_OPEN = 'Za domen već postoji otvoren zahtev za produženje.';

    private User $marija;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->marija = $this->user('marija.petrovic@alfapro.test');
        $this->actingAs($this->marija);
    }

    public function test_marija_renews_alfapro_rs_for_a_year(): void
    {
        $domain = $this->domain('alfapro.rs');
        $expiresAt = $domain->expires_at;

        $response = $this->renew($domain, 1);

        $request = $this->renewals()->sole();
        $response->assertRedirect(route('registration-requests.show', $request))
            ->assertSessionHas('success', "Zahtev #{$request->id} za produženje je podnet.");

        $this->assertSame(
            ['submitted', $domain->id, $domain->customer_id, $this->marija->id, 1, null, null],
            array_values($request->only(['status', 'domain_id', 'customer_id', 'submitted_by', 'years', 'domain_label', 'domain_extension_id'])),
        );
        $this->assertEqualsWithDelta(now()->timestamp, $request->submitted_at->timestamp, 5);

        $snapshot = $request->requestSnapshots()->sole();
        $payer = Contact::where('email', 'office@alfapro.test')->sole();
        $this->assertSame('submitted', $snapshot->kind);
        $this->assertEquals([
            'full_name' => 'alfapro.rs',
            'expires_at' => $expiresAt->toDateTimeString(),
            'years' => 1,
            'new_expires_at' => $expiresAt->copy()->addYearNoOverflow()->toDateTimeString(),
            'parties' => [['roles' => ['billing'], 'contact_id' => $payer->id, ...$payer->partyData()]],
        ], $snapshot->payload);

        $log = $request->processingLogs()->sole();
        $this->assertSame(['Zahtev podnet', null, 'submitted', $this->marija->id], [$log->actionLabel(), $log->from_status, $log->to_status, $log->user_id]);

        // The domain changes only when the registrar renews it.
        $this->assertEquals($domain->getAttributes(), $domain->fresh()->getAttributes());
    }

    public function test_domain_in_the_grace_period_is_renewed_from_the_old_expiry(): void
    {
        $domain = $this->domain('kafedunav.com');
        $this->assertSame('grace', $domain->status());

        $this->renew($domain, 2)->assertSessionHasNoErrors();

        $this->assertSame(
            $domain->expires_at->copy()->addYearsNoOverflow(2)->toDateTimeString(),
            $this->renewals()->sole()->requestSnapshots()->sole()->payload['new_expires_at'],
        );
    }

    #[TestWith(['staraakcija.net', self::PENDING_DELETION])]
    #[TestWith(['stari-sajt.org', 'Domen je obrisan i ne može da se produži.'])]
    public function test_domain_that_is_no_longer_renewable_is_refused(string $name, string $reason): void
    {
        $domain = $this->domain($name);

        $this->assertRefused($domain, $reason);
        $this->assertSame(0, $this->renewals()->count());
    }

    #[TestWith(['submitted'])]
    #[TestWith(['forwarded'])]
    public function test_second_open_renewal_is_refused(string $status): void
    {
        $domain = $this->domain('alfapro.rs');
        $this->renew($domain, 1)->assertSessionHasNoErrors();
        $this->renewals()->sole()->update(['status' => $status]);

        $this->assertRefused($domain, self::ALREADY_OPEN);
        $this->assertSame(1, $this->renewals()->count());
        // Another domain is not affected.
        $this->renew($this->domain('kafedunav.net'), 1)->assertSessionHasNoErrors();
    }

    #[TestWith(['rejected'])]
    #[TestWith(['failed'])]
    #[TestWith(['renewed'])]
    public function test_finished_renewal_does_not_prevent_a_new_one(string $status): void
    {
        $domain = $this->domain('alfapro.rs');
        $this->renew($domain, 1);
        $this->renewals()->sole()->update(['status' => $status]);

        $this->get(route('domains.show', $domain))->assertSee('Produži registraciju');
        $this->renew($domain, 1)->assertSessionHasNoErrors();
        $this->assertSame(2, $this->renewals()->count());
    }

    public function test_period_over_the_limit_is_refused(): void
    {
        $domain = $this->domain('alfapro.rs');
        $latest = now()->addYearsNoOverflow(10)->format('d.m.Y.');
        $message = "Novi datum isteka ne sme biti više od 10 godina od danas (najkasnije {$latest}).";

        $this->renew($domain, 10)
            ->assertRedirect(route('domains.renew', $domain))
            ->assertSessionHasErrors(['years' => $message]);

        $this->assertSame(0, $this->renewals()->count());
        $html = $this->get(route('domains.renew', $domain))
            ->assertOk()
            ->assertSee('<option value="10" selected>', false)
            ->getContent();
        // Once in the text and once in the data for Alpine, but not as another error.
        $this->assertSame(1, substr_count($html, ">{$message}<"));

        $this->renew($domain, 9)->assertSessionHasNoErrors();
    }

    public function test_domain_that_no_period_fits_cannot_be_renewed(): void
    {
        $domain = $this->domain('alfapro.rs');
        $domain->update(['expires_at' => now()->addYearsNoOverflow(10)]);

        $this->assertRefused($domain, (new RenewalCalculator)->problemWithYears($domain->expires_at, 1));
    }

    #[TestWith([null, 'Izaberite period produženja.'])]
    #[TestWith([0, RenewalCalculator::INVALID_YEARS])]
    #[TestWith([11, RenewalCalculator::INVALID_YEARS])]
    #[TestWith(['1.5', RenewalCalculator::INVALID_YEARS])]
    #[TestWith([['1'], RenewalCalculator::INVALID_YEARS])]
    public function test_invalid_period_is_refused(mixed $years, string $message): void
    {
        $domain = $this->domain('alfapro.rs');

        $this->renew($domain, $years)->assertSessionHasErrors(['years' => $message]);

        $this->get(route('domains.renew', $domain))->assertOk()->assertSee($message);
        $this->assertSame(0, $this->renewals()->count());
    }

    public function test_form_shows_the_domain_the_periods_and_the_payer(): void
    {
        $domain = $this->domain('kafedunav.com');

        $response = $this->get(route('domains.renew', $domain))
            ->assertOk()
            ->assertSeeInOrder([
                'kafedunav.com', 'Istekao, grace period',
                $domain->expires_at->format('d.m.Y.'),
                '1 godina', '2 godine', '10 godina',
                $domain->expires_at->copy()->addYearNoOverflow()->format('d.m.Y.'),
                'Platilac', 'Alfapro IT d.o.o.', 'office@alfapro.test',
            ])
            ->assertDontSee('Kafe Dunav');

        $periods = $response->viewData('periods');
        $this->assertSame(range(1, 10), array_keys($periods));
        $this->assertSame($domain->expires_at->copy()->addYearsNoOverflow(3)->format('d.m.Y.'), $periods[3]['expiry']);
    }

    public function test_domain_page_offers_the_renewal_or_says_why_not(): void
    {
        $domain = $this->domain('alfapro.rs');
        $this->get(route('domains.show', $domain))->assertSee(['Produži registraciju', route('domains.renew', $domain)]);

        $this->get(route('domains.show', $this->domain('staraakcija.net')))
            ->assertSee(self::PENDING_DELETION)
            ->assertDontSee('Produži registraciju');

        $this->renew($domain, 1);
        $this->get(route('domains.show', $domain))
            ->assertSee(self::ALREADY_OPEN)
            ->assertDontSee('Produži registraciju');
    }

    public function test_request_page_keeps_the_submitted_dates_and_payer(): void
    {
        $domain = $this->domain('alfapro.rs');
        $old = $domain->expires_at->format('d.m.Y.');
        $new = $domain->expires_at->copy()->addYearsNoOverflow(2)->format('d.m.Y.');
        $this->renew($domain, 2);
        $request = $this->renewals()->sole();

        $domain->update(['expires_at' => now()->addYears(5)]);
        Contact::where('email', 'office@alfapro.test')->sole()->update(['company_name' => 'Drugi naziv']);

        $expected = ['alfapro.rs', 'Produženje', '2 godine', 'Postojeći istek', $old, 'Traženi novi istek', $new, 'Platilac', 'Alfapro IT d.o.o.'];
        $this->get(route('registration-requests.show', $request))
            ->assertOk()
            ->assertSeeInOrder([...$expected, 'Zahtev podnet'])
            ->assertDontSee('Drugi naziv');

        $this->actingAs($this->user('milica.markovic@domenix.test'))
            ->get(route('review-requests.show', $request))
            ->assertOk()
            ->assertSeeInOrder([...$expected, 'Snimak „podneto“', 'Postojeći istek', $old, 'Traženi novi istek', $new, 'Platilac', 'Alfapro IT d.o.o.']);
    }

    #[TestWith(['dragan.djordjevic@stolarija.test'])]
    #[TestWith(['milica.markovic@domenix.test'])]
    public function test_others_may_not_renew_a_domain_of_marija(string $email): void
    {
        $domain = $this->domain('alfapro.rs');
        $this->actingAs($this->user($email));

        $this->get(route('domains.renew', $domain))->assertForbidden();
        $this->renew($domain, 1)->assertForbidden();
        $this->assertSame(0, $this->renewals()->count());
    }

    public function test_guest_must_log_in(): void
    {
        auth()->logout();

        $this->get(route('domains.renew', $this->domain('alfapro.rs')))->assertRedirect(route('login'));
    }

    /**
     * Both the form and the submission lead to the page of the domain, which shows the reason.
     */
    private function assertRefused(Domain $domain, string $reason): void
    {
        $show = route('domains.show', $domain);

        $this->get(route('domains.renew', $domain))->assertRedirect($show);
        $this->renew($domain, 1)->assertRedirect($show)->assertSessionHasErrors(['domain' => $reason]);
        $this->get($show)->assertSee($reason)->assertDontSee('Produži registraciju');
    }

    private function renew(Domain $domain, mixed $years)
    {
        return $this->from(route('domains.renew', $domain))->post(route('domains.renew.store', $domain), ['years' => $years]);
    }

    private function renewals()
    {
        return DomainRequest::where('type', 'renewal');
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->sole();
    }

    private function domain(string $name): Domain
    {
        [$label, $extension] = explode('.', $name, 2);

        return Domain::where('label', $label)->whereRelation('domainExtension', 'name', $extension)->sole();
    }
}
