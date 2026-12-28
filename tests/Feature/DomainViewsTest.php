<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Domain;
use App\Models\DomainRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class DomainViewsTest extends TestCase
{
    use RefreshDatabase;

    private const DIFFERS = 'Podaci u imeniku se razlikuju od podataka poslatih registru.';

    private const NOT_ALLOWED = 'Ova radnja nije dozvoljena u trenutnom statusu domena.';

    private const STATUSES = [
        'alfapro.rs' => 'active',
        'kafedunav.com' => 'grace',
        'kafedunav.net' => 'active',
        'staraakcija.net' => 'pending_deletion',
        'stari-sajt.org' => 'deleted',
    ];

    private User $marija;

    private User $dragan;

    private User $milica;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->marija = User::where('email', 'marija.petrovic@alfapro.test')->sole();
        $this->dragan = User::where('email', 'dragan.djordjevic@stolarija.test')->sole();
        $this->milica = User::where('email', 'milica.markovic@domenix.test')->sole();
    }

    public function test_marija_sees_the_demo_domains_with_their_statuses(): void
    {
        $alfapro = $this->domain('alfapro.rs');

        $response = $this->actingAs($this->marija)->get(route('domains.index'))
            ->assertOk()
            ->assertSeeInOrder([
                'alfapro.rs', 'bg-green-100', 'Aktivan',
                $alfapro->registered_at->format('d.m.Y.'), $alfapro->expires_at->format('d.m.Y.'), 'Da',
                'kafedunav.com', 'bg-yellow-100', 'Istekao, grace period',
                'staraakcija.net', 'bg-orange-100', 'Čeka brisanje', 'Ne',
                'stari-sajt.org', 'bg-gray-200', 'Obrisan',
            ], false)
            ->assertDontSee('Naručilac');

        $this->assertSame(self::STATUSES, $response->viewData('domains')
            ->mapWithKeys(fn (Domain $domain) => [$domain->fullName() => $domain->status()])->all());
    }

    public function test_dragan_sees_no_domains_and_may_not_open_one_of_marija(): void
    {
        $this->actingAs($this->dragan)->get(route('domains.index'))
            ->assertOk()
            ->assertSee('Nemate registrovanih domena.')
            ->assertDontSee('alfapro.rs');

        $this->get(route('domains.show', $this->domain('alfapro.rs')))->assertForbidden();
    }

    public function test_domain_shows_the_directory_and_the_sent_data(): void
    {
        $domain = $this->domain('alfapro.rs');

        $html = $this->actingAs($this->marija)->get(route('domains.show', $domain))
            ->assertOk()
            ->assertSeeInOrder([
                'alfapro.rs', 'Aktivan', 'Simulirani registar',
                'Podaci iz imenika', 'Alfapro IT d.o.o.', 'jovan.nikolic@alfapro.test',
                'Podaci poslati registru', 'Alfapro IT d.o.o.', 'jovan.nikolic@alfapro.test', 'ns1.alfapro.rs',
                'Zahtevi za ovaj domen', route('registration-requests.show', $domain->registration_request_id), 'Registracija', 'Registrovan',
            ])
            ->assertDontSee([self::DIFFERS, 'Evidentiraj brisanje'])
            ->getContent();

        [$directory, $sent] = explode('Podaci poslati registru', $html);
        $this->assertStringContainsString('Finansijski kontakt</th>', $directory);
        $this->assertStringNotContainsString('Finansijski kontakt</th>', $sent);
    }

    public function test_note_is_shown_when_the_directory_differs_from_the_sent_data(): void
    {
        $this->actingAs($this->marija);
        $url = route('domains.show', $this->domain('kafedunav.com'));

        // This contact is only for billing, which is not sent.
        Contact::where('email', 'office@alfapro.test')->sole()->update(['phone' => '011/111']);
        $this->get($url)->assertDontSee(self::DIFFERS);

        Contact::where('email', 'kontakt@kafedunav.test')->sole()->update(['street' => 'Nova ulica 7']);
        $html = $this->get($url)->assertSee(self::DIFFERS)->getContent();

        [$directory, $sent] = explode('Podaci poslati registru', $html);
        $this->assertStringContainsString('Nova ulica 7', $directory);
        $this->assertStringNotContainsString('Nova ulica 7', $sent);
    }

    public function test_renewals_are_listed_with_the_registration(): void
    {
        $domain = $this->domain('alfapro.rs');
        $renewal = $this->renewal($domain, 'submitted');

        $this->actingAs($this->marija)->get(route('domains.show', $domain))->assertSeeInOrder([
            'Zahtevi za ovaj domen', "#{$renewal->id}", 'Produženje', 'Podnet', "#{$domain->registration_request_id}", 'Registracija',
        ]);
    }

    public function test_operator_sees_domains_of_all_customers(): void
    {
        $other = Domain::factory()->create(['deleted_from_registry_at' => null, 'deleted_from_registry_by' => null, 'expires_at' => now()->addYear()]);

        $response = $this->actingAs($this->milica)->get(route('review-domains.index'))
            ->assertOk()
            ->assertSee(['Naručilac', 'Alfapro IT d.o.o.', $other->customer->name]);

        $this->assertCount(6, $response->viewData('domains'));
        $this->get(route('review-domains.show', $this->domain('alfapro.rs')))
            ->assertOk()
            ->assertSee(['Naručilac', 'Podaci iz imenika', 'Podaci poslati registru'])
            ->assertSee(route('review-requests.show', $this->domain('alfapro.rs')->registration_request_id));
    }

    #[TestWith(['active', 'alfapro.rs, kafedunav.net'])]
    #[TestWith(['grace', 'kafedunav.com'])]
    #[TestWith(['pending_deletion', 'staraakcija.net'])]
    #[TestWith(['deleted', 'stari-sajt.org'])]
    public function test_operator_filters_by_status(string $status, string $expected): void
    {
        $domains = $this->actingAs($this->milica)
            ->get(route('review-domains.index', ['status' => $status]))
            ->assertOk()
            ->viewData('domains');

        $this->assertSame($expected, $domains->map(fn (Domain $domain) => $domain->fullName())->implode(', '));
    }

    public function test_unknown_status_is_ignored(): void
    {
        $this->actingAs($this->milica);

        $this->assertCount(5, $this->get(route('review-domains.index', ['status' => 'x']))->viewData('domains'));
        $this->assertCount(5, $this->get(route('review-domains.index', ['status' => ['active']]))->viewData('domains'));
    }

    public function test_filter_has_the_same_limits_as_the_status(): void
    {
        $domain = $this->domain('alfapro.rs');
        $expiresAt = $domain->expires_at;
        $moments = [$expiresAt->copy()->subSecond(), $expiresAt, $expiresAt->copy()->addDays(30)->subSecond(), $expiresAt->copy()->addDays(30)];

        foreach ($moments as $moment) {
            $this->travelTo($moment);
            $found = array_filter(
                array_keys(Domain::STATUS_LABELS),
                fn (string $status) => Domain::withStatus($status)->whereKey($domain->id)->exists(),
            );
            $this->assertSame([$domain->status()], array_values($found), $moment->toDateTimeString());
        }
    }

    public function test_operator_records_a_deletion(): void
    {
        $domain = $this->domain('staraakcija.net');
        $domain->update(['dns_active' => true]);
        $show = route('review-domains.show', $domain);
        $this->actingAs($this->milica)->get($show)->assertSee(['Evidentiraj brisanje', 'return confirm(']);

        $this->post(route('review-domains.record-deletion', $domain))
            ->assertRedirect($show)
            ->assertSessionHas('success', 'Brisanje domena staraakcija.net je evidentirano.');

        $domain->refresh();
        $this->assertSame('deleted', $domain->status());
        $this->assertFalse($domain->dns_active);
        $this->assertSame($this->milica->id, $domain->deleted_from_registry_by);
        $this->assertEqualsWithDelta(now()->timestamp, $domain->deleted_from_registry_at->timestamp, 5);
        $this->get($show)->assertSee(['Obrisan', 'Milica Marković'])->assertDontSee('Evidentiraj brisanje');
    }

    public function test_warning_about_name_servers_is_not_shown_for_a_deleted_domain(): void
    {
        $warning = 'DNS servere možete naknadno podesiti.';
        $domain = $this->domain('staraakcija.net');
        $this->assertSame([], $domain->lastSentSnapshot()->payload['name_servers']);

        $this->actingAs($this->marija)->get(route('domains.show', $domain))->assertSee($warning);
        $this->actingAs($this->milica)->get(route('review-domains.show', $domain))->assertSee($warning);

        $this->post(route('review-domains.record-deletion', $domain))->assertSessionHasNoErrors();

        $this->get(route('review-domains.show', $domain))->assertSee('Nema DNS servera.')->assertDontSee($warning);
        $this->actingAs($this->marija)->get(route('domains.show', $domain))->assertSee('Nema DNS servera.')->assertDontSee($warning);
    }

    #[TestWith(['alfapro.rs'])]
    #[TestWith(['kafedunav.com'])]
    #[TestWith(['stari-sajt.org'])]
    public function test_deletion_is_allowed_only_for_a_domain_that_waits_for_it(string $name): void
    {
        $domain = $this->domain($name);
        $show = route('review-domains.show', $domain);
        $this->actingAs($this->milica)->get($show)->assertDontSee('Evidentiraj brisanje');

        $this->from($show)->post(route('review-domains.record-deletion', $domain))
            ->assertRedirect($show)
            ->assertSessionHasErrors(['domain' => self::NOT_ALLOWED]);

        $this->assertEquals($domain->getAttributes(), $domain->fresh()->getAttributes());
        $this->get($show)->assertSee(self::NOT_ALLOWED);
    }

    #[TestWith(['submitted', false])]
    #[TestWith(['forwarded', false])]
    #[TestWith(['rejected', true])]
    #[TestWith(['failed', true])]
    public function test_open_renewal_prevents_the_deletion(string $status, bool $allowed): void
    {
        $domain = $this->domain('staraakcija.net');
        $this->renewal($domain, $status);
        $page = $this->actingAs($this->milica)->get(route('review-domains.show', $domain));
        $allowed ? $page->assertSee('Evidentiraj brisanje') : $page->assertDontSee('Evidentiraj brisanje');

        $response = $this->post(route('review-domains.record-deletion', $domain));

        $allowed ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('domain');
        $this->assertSame($allowed ? 'deleted' : 'pending_deletion', $domain->fresh()->status());
    }

    public function test_pages_are_only_for_their_roles(): void
    {
        $domain = $this->domain('staraakcija.net');
        $admin = User::where('role', 'admin')->firstOrFail();

        foreach ([$this->marija, $admin] as $user) {
            $this->actingAs($user);
            $this->get(route('review-domains.index'))->assertForbidden();
            $this->get(route('review-domains.show', $domain))->assertForbidden();
            $this->post(route('review-domains.record-deletion', $domain))->assertForbidden();
        }

        foreach ([$this->milica, $admin] as $user) {
            $this->actingAs($user);
            $this->get(route('domains.index'))->assertForbidden();
            $this->get(route('domains.show', $domain))->assertForbidden();
        }

        $this->assertSame('pending_deletion', $domain->fresh()->status());
    }

    private function domain(string $name): Domain
    {
        [$label, $extension] = explode('.', $name, 2);

        return Domain::where('label', $label)->whereRelation('domainExtension', 'name', $extension)->sole();
    }

    private function renewal(Domain $domain, string $status): DomainRequest
    {
        return DomainRequest::factory()->renewal()->create([
            'customer_id' => $domain->customer_id,
            'domain_id' => $domain->id,
            'domain_label' => null,
            'domain_extension_id' => null,
            'status' => $status,
            'submitted_at' => now(),
        ]);
    }
}
