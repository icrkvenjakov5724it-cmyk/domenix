<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Domain;
use App\Models\DomainExtension;
use App\Models\DomainRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationRequestViewsTest extends TestCase
{
    use RefreshDatabase;

    private const NO_NAME_SERVERS = 'Domen neće biti funkcionalan dok ne unesete najmanje 2 DNS servera.';

    private User $marija;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->marija = $this->user('marija.petrovic@alfapro.test');
        $this->actingAs($this->marija);
    }

    public function test_client_sees_requests_of_their_customer(): void
    {
        $request = $this->demoRequest('fail-promo', 'net');

        $response = $this->get(route('registration-requests.index'))
            ->assertOk()
            ->assertSee('+ Novi zahtev za registraciju')
            ->assertSeeInOrder([
                "#{$request->id}",
                'fail-promo.net',
                'Registracija',
                'bg-red-100',
                'Registracija neuspešna',
                $request->submitted_at->format('d.m.Y.'),
                route('registration-requests.show', $request),
                'Prikaži',
            ], false);

        $requests = $response->viewData('domainRequests');
        $this->assertCount(8, $requests);
        $this->assertSame('alfaprodizajn.rs', $requests->first()->fullName());
        $times = $requests->map(fn (DomainRequest $request) => $request->submitted_at->timestamp)->all();
        $this->assertSame(collect($times)->sortDesc()->values()->all(), $times);
    }

    public function test_client_without_requests_sees_a_message(): void
    {
        $this->actingAs($this->user('dragan.djordjevic@stolarija.test'))
            ->get(route('registration-requests.index'))
            ->assertOk()
            ->assertSee('Nemate podnetih zahteva.')
            ->assertDontSee('alfapro.rs');
    }

    public function test_list_is_paginated(): void
    {
        DomainRequest::factory()->count(8)->create(['customer_id' => $this->marija->customer_id]);

        $this->assertCount(15, $this->get(route('registration-requests.index'))->viewData('domainRequests'));
        $this->assertCount(1, $this->get(route('registration-requests.index', ['page' => 2]))->viewData('domainRequests'));
    }

    public function test_operator_may_not_open_the_list(): void
    {
        $this->actingAs($this->user('milica.markovic@domenix.test'))
            ->get(route('registration-requests.index'))
            ->assertForbidden();
    }

    public function test_rejected_request_shows_the_reason(): void
    {
        $this->get(route('registration-requests.show', $this->demoRequest('alfa-pro', 'co.rs')))
            ->assertOk()
            ->assertSee(['alfa-pro.co.rs', 'Odbijen', 'Obrazloženje odbijanja'])
            ->assertSee('Naziv sadrži tuđi zaštićeni znak; potrebna je saglasnost nosioca prava.');
    }

    public function test_failed_request_shows_the_reason(): void
    {
        $this->get(route('registration-requests.show', $this->demoRequest('fail-promo', 'net')))
            ->assertSee(['Registracija neuspešna', 'Razlog neuspeha', 'Registar je odbio registraciju (simulirani neuspeh).']);
    }

    public function test_request_shows_its_data_and_history(): void
    {
        $request = $this->demoRequest('alfapro', 'rs');
        $firstLog = $request->processingLogs()->orderBy('id')->first();

        $this->get(route('registration-requests.show', $request))
            ->assertOk()
            ->assertSee(["Zahtev #{$request->id}", 'alfapro.rs', '1 godina', $request->submitted_at->format('d.m.Y.')])
            ->assertDontSee('Obrazloženje odbijanja')
            ->assertDontSee(self::NO_NAME_SERVERS)
            ->assertSeeInOrder(['DNS serveri', 'ns1.alfapro.rs', 'ns2.alfapro.rs'])
            ->assertSeeInOrder([
                'Istorija obrade',
                $firstLog->created_at->format('d.m.Y. H:i'), 'Zahtev podnet', 'Podnet', 'Marija Petrović',
                'Podnet → Spreman za prosleđivanje', 'Milica Marković',
                'Spreman za prosleđivanje → Prosleđen',
                'Prosleđen → Registrovan',
            ]);
    }

    public function test_party_with_two_roles_is_one_row_with_data_from_the_request(): void
    {
        // The directory may change later; the request keeps its own copy.
        Contact::where('email', 'office@alfapro.test')->sole()->update(['company_name' => 'Novi naziv d.o.o.']);

        $html = $this->get(route('registration-requests.show', $this->demoRequest('alfapro', 'rs')))
            ->assertDontSee('Novi naziv d.o.o.')
            ->getContent();

        $rows = array_values(array_filter(
            explode('<tr>', $html),
            fn (string $row) => str_contains($row, 'office@alfapro.test'),
        ));
        $this->assertCount(1, $rows);
        $this->assertStringContainsString('Alfapro IT d.o.o.', $rows[0]);
        preg_match_all('/aria-label="([^"]+)"/', $rows[0], $roles);
        $this->assertSame(['Registrant', 'Finansijski kontakt'], $roles[1]);
    }

    public function test_request_without_name_servers_shows_a_warning(): void
    {
        $this->get(route('registration-requests.show', $this->demoRequest('staraakcija', 'net')))
            ->assertSee(self::NO_NAME_SERVERS);
    }

    public function test_renewal_is_shown_with_the_name_of_its_domain(): void
    {
        $renewal = DomainRequest::factory()->renewal()->create([
            'customer_id' => $this->marija->customer_id,
            'domain_id' => Domain::where('label', 'alfapro')->sole()->id,
            'domain_label' => null,
            'domain_extension_id' => null,
            'status' => 'failed',
            'years' => 2,
            'submitted_at' => now(),
        ]);

        $this->get(route('registration-requests.index'))
            ->assertSeeInOrder(["#{$renewal->id}", 'alfapro.rs', 'Produženje', 'Produženje neuspešno']);
        $this->get(route('registration-requests.show', $renewal))
            ->assertOk()
            ->assertSee(['alfapro.rs', 'Produženje neuspešno', '2 godine'])
            ->assertDontSee(self::NO_NAME_SERVERS);
    }

    public function test_client_may_not_see_a_request_of_another_customer(): void
    {
        $this->actingAs($this->user('dragan.djordjevic@stolarija.test'))
            ->get(route('registration-requests.show', $this->demoRequest('alfapro', 'rs')))
            ->assertForbidden();
    }

    public function test_client_sees_a_message_and_status_after_submitting(): void
    {
        $contactId = Contact::where('email', 'office@alfapro.test')->sole()->id;

        $response = $this->followingRedirects()->post(route('registration-requests.store'), [
            'label' => 'alfaprodizajn2',
            'domain_extension_id' => DomainExtension::where('name', 'rs')->sole()->id,
            'parties' => [['contact_id' => $contactId, 'roles' => ['registrant', 'admin', 'tech', 'billing']]],
        ]);

        $request = $this->demoRequest('alfaprodizajn2', 'rs');
        $response->assertOk()
            ->assertViewIs('registrationRequest.show')
            ->assertSee(["Zahtev #{$request->id} je podnet.", 'bg-blue-100', 'Podnet']);
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->sole();
    }

    private function demoRequest(string $label, string $extension): DomainRequest
    {
        return DomainRequest::where('domain_label', $label)
            ->whereRelation('domainExtension', 'name', $extension)
            ->sole();
    }
}
