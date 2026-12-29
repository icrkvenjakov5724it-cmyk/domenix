<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactViewsTest extends TestCase
{
    use RefreshDatabase;

    private const CUSTOMER_COLUMN = 'Naručilac</th>';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_client_sees_only_contacts_of_own_customer(): void
    {
        $this->actingAs($this->marija())
            ->get(route('contacts.index'))
            ->assertOk()
            ->assertSee('Jovan Nikolić')
            ->assertSeeInOrder(['Kafe Dunav d.o.o.', 'Nenad Savić', 'Pravno lice', 'kontakt@kafedunav.test', '063/555-0104', 'Novi Sad'])
            ->assertDontSee('Stolarska radionica Đorđević')
            ->assertDontSee(self::CUSTOMER_COLUMN, false)
            ->assertDontSee('Filtriraj');
    }

    public function test_client_cannot_use_the_customer_filter(): void
    {
        $other = Customer::where('name', 'Stolarska radionica Đorđević')->sole();

        $response = $this->actingAs($this->marija())->get(route('contacts.index', ['customer_id' => $other->id]));

        $this->assertSame([$this->marija()->customer_id], $response->viewData('contacts')->pluck('customer_id')->unique()->all());
    }

    public function test_operator_sees_customer_column_and_can_filter(): void
    {
        $customer = Customer::where('name', 'Stolarska radionica Đorđević')->sole();
        $this->actingAs($this->milica());

        $all = $this->get(route('contacts.index'))
            ->assertOk()
            ->assertSee(self::CUSTOMER_COLUMN, false)
            ->assertSee('Jovan Nikolić')
            ->assertSee('dragan.djordjevic@stolarija.test');
        $this->assertCount(5, $all->viewData('contacts'));

        $this->get(route('contacts.index', ['customer_id' => $customer->id]))
            ->assertSee('dragan.djordjevic@stolarija.test')
            ->assertDontSee('Jovan Nikolić');
    }

    public function test_pagination_keeps_the_filter(): void
    {
        $customer = Customer::factory()->create();
        Contact::factory()->count(16)->create(['customer_id' => $customer->id]);

        $response = $this->actingAs($this->milica())
            ->get(route('contacts.index', ['customer_id' => $customer->id]))
            ->assertSee('Prikazano 1–15 od 16');

        $this->assertStringContainsString("customer_id={$customer->id}", $response->viewData('contacts')->nextPageUrl());
    }

    public function test_message_after_trying_to_delete_used_contact_is_visible(): void
    {
        $contact = Contact::where('email', 'jovan.nikolic@alfapro.test')->sole();

        $this->actingAs($this->marija())
            ->from(route('contacts.index'))
            ->followingRedirects()
            ->delete(route('contacts.destroy', $contact))
            ->assertOk()
            ->assertSee('Kontakt je korišćen u zahtevu ili na domenu i ne može da se obriše.');

        $this->assertModelExists($contact);
    }

    public function test_only_operator_chooses_the_customer_in_the_form(): void
    {
        $contact = Contact::where('email', 'jovan.nikolic@alfapro.test')->sole();

        foreach ([route('contacts.create'), route('contacts.edit', $contact)] as $url) {
            $this->actingAs($this->milica())->get($url)->assertOk()->assertSee('name="customer_id"', false);
            $this->actingAs($this->marija())->get($url)->assertOk()->assertDontSee('name="customer_id"', false);
        }
    }

    public function test_company_fields_are_initially_visible_only_for_a_company(): void
    {
        $this->actingAs($this->milica());
        $hidden = '/x-show="type === \'company\'"\s+style="display: none;?"/';

        $company = $this->get(route('contacts.edit', Contact::where('email', 'office@alfapro.test')->sole()));
        $person = $this->get(route('contacts.edit', Contact::where('email', 'jovan.nikolic@alfapro.test')->sole()));

        $this->assertDoesNotMatchRegularExpression($hidden, $company->getContent());
        $this->assertMatchesRegularExpression($hidden, $person->getContent());
    }

    public function test_details_show_how_often_the_contact_is_used(): void
    {
        // Billing contact everywhere, and also the registrant for six of the nine requests.
        $contact = Contact::where('email', 'office@alfapro.test')->sole();

        $this->actingAs($this->milica())
            ->get(route('contacts.show', $contact))
            ->assertOk()
            ->assertSee(['99000001', 'Marija Petrović', '21000 Novi Sad', 'office@alfapro.test', '062/555-0103'])
            ->assertViewHas('requestsCount', 9)
            ->assertViewHas('domainsCount', 5);
    }

    public function test_changing_a_company_to_a_person_clears_company_fields(): void
    {
        $contact = Contact::where('email', 'kontakt@kafedunav.test')->sole();

        $this->actingAs($this->marija())
            ->followingRedirects()
            ->put(route('contacts.update', $contact), [...$contact->toArray(), 'type' => 'individual'])
            ->assertSee('Kontakt je sačuvan.');

        $contact->refresh();
        $this->assertSame('individual', $contact->type);
        $this->assertNull($contact->company_name);
        $this->assertNull($contact->registration_number);
    }

    public function test_success_message_after_delete(): void
    {
        $contact = Contact::factory()->create(['customer_id' => $this->marija()->customer_id]);

        $this->actingAs($this->marija())
            ->followingRedirects()
            ->delete(route('contacts.destroy', $contact))
            ->assertSee('Kontakt je obrisan.');
    }

    public function test_validation_messages_are_in_serbian(): void
    {
        $this->actingAs($this->milica())
            ->post(route('contacts.store'), ['email' => 'nije-adresa'])
            ->assertSessionHasErrors([
                'customer_id' => 'Izaberite naručioca.',
                'type' => 'Izaberite tip lica.',
                'first_name' => 'Polje „Ime“ je obavezno.',
                'street' => 'Polje „Ulica i broj“ je obavezno.',
                'email' => 'Unesite ispravnu e-mail adresu.',
            ]);
    }

    private function marija(): User
    {
        return User::where('email', 'marija.petrovic@alfapro.test')->sole();
    }

    private function milica(): User
    {
        return User::where('email', 'milica.markovic@domenix.test')->sole();
    }
}
