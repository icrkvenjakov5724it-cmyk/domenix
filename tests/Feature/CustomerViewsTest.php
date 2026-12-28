<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerViewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_seeded_customer_with_type_and_counts(): void
    {
        $this->seed();

        $this->actingAs(User::where('role', 'admin')->sole())
            ->get(route('customers.index'))
            ->assertOk()
            ->assertSeeInOrder(['Alfapro IT d.o.o.', 'Pravno lice', '1', '4', 'Prikaži', 'Izmeni', 'Obriši']);
    }

    public function test_admin_sees_message_after_failed_delete(): void
    {
        $this->seed();
        $customer = Customer::where('name', 'Alfapro IT d.o.o.')->sole();

        $this->actingAs(User::where('role', 'admin')->sole())
            ->from(route('customers.index'))
            ->followingRedirects()
            ->delete(route('customers.destroy', $customer))
            ->assertOk()
            ->assertSee('Naručilac ima naloge, kontakte, zahteve ili domene i ne može da se obriše.')
            ->assertSee('Alfapro IT d.o.o.');
    }

    public function test_success_messages_are_shown_on_the_list(): void
    {
        $this->actingAs(User::factory()->admin()->create())->followingRedirects();

        $this->post(route('customers.store'), ['type' => 'individual', 'name' => 'Pera Perić'])
            ->assertSee('Naručilac je sačuvan.')
            ->assertSee('Fizičko lice');

        $customer = Customer::sole();
        $this->followingRedirects()
            ->put(route('customers.update', $customer), ['type' => 'company', 'name' => 'Perić d.o.o.'])
            ->assertSee('Naručilac je sačuvan.')
            ->assertSee('Pravno lice');

        $this->followingRedirects()
            ->delete(route('customers.destroy', $customer))
            ->assertSee('Naručilac je obrisan.')
            ->assertSee('Još nema naručilaca.');
    }

    public function test_list_is_paginated_by_fifteen(): void
    {
        Customer::factory()->count(16)->create();
        $this->actingAs(User::factory()->admin()->create());

        $first = $this->get(route('customers.index'))->assertSee('Prikazano 1–15 od 16');
        $second = $this->get(route('customers.index', ['page' => 2]))->assertSee('Strana 2 od 2');

        $this->assertCount(15, $first->viewData('customers'));
        $this->assertCount(1, $second->viewData('customers'));
    }

    public function test_forms_and_details_show_customer_data(): void
    {
        $customer = Customer::factory()->create(['type' => 'company', 'name' => 'Primer & sin']);
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('customers.create'))->assertOk()->assertSee('Novi naručilac')->assertSee('Izaberite tip');
        $this->get(route('customers.show', $customer))->assertOk()->assertSee('Primer & sin')->assertSee('Pravno lice');
        $this->get(route('customers.edit', $customer))
            ->assertOk()
            ->assertSee('value="Primer &amp; sin"', false)
            ->assertSee('<option value="company" selected>Pravno lice</option>', false);
    }

    public function test_validation_messages_are_in_serbian(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->from(route('customers.create'))
            ->followingRedirects()
            ->post(route('customers.store'), ['type' => '', 'name' => ''])
            ->assertSee('Unesite naziv naručioca.')
            ->assertSee('Izaberite tip naručioca.');
    }

    public function test_navigation_depends_on_the_role(): void
    {
        $urls = [
            'customers' => route('customers.index'),
            'users' => route('users.index'),
            'extensions' => route('domain-extensions.index'),
            'contacts' => route('contacts.index'),
            'client requests' => route('registration-requests.index'),
            'all requests' => route('review-requests.index'),
            'client domains' => route('domains.index'),
            'all domains' => route('review-domains.index'),
        ];
        $visible = [
            'admin' => ['customers' => 'Naručioci', 'users' => 'Korisnici'],
            'operator' => ['all requests' => 'Zahtevi', 'all domains' => 'Domeni', 'extensions' => 'Ekstenzije', 'contacts' => 'Kontakti'],
            'client' => ['client requests' => 'Zahtevi', 'client domains' => 'Domeni', 'contacts' => 'Kontakti'],
        ];
        $labels = ['Naručioci', 'Korisnici', 'Ekstenzije', 'Kontakti', 'Zahtevi'];

        foreach ($visible as $role => $expected) {
            $response = $this->actingAs(User::factory()->create(['role' => $role]))->get(route('dashboard'));

            foreach ($urls as $page => $url) {
                // Once in the main menu and once in the mobile menu.
                $count = isset($expected[$page]) ? 2 : 0;
                $this->assertSame($count, substr_count($response->getContent(), 'href="'.$url.'"'), "$role: $page");
            }

            $response->assertSee(array_values($expected));
            foreach (array_diff($labels, $expected) as $label) {
                $response->assertDontSee($label);
            }
        }
    }
}
