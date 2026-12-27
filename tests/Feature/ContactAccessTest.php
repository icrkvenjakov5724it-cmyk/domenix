<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Customer;
use App\Models\DomainRole;
use App\Models\RequestParty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ContactAccessTest extends TestCase
{
    use RefreshDatabase;

    private const IN_USE_MESSAGE = 'Kontakt je korišćen u zahtevu ili na domenu i ne može da se obriše.';

    public function test_client_sees_only_own_contacts_in_list(): void
    {
        $client = User::factory()->create();
        $own = Contact::factory()->create(['customer_id' => $client->customer_id]);
        Contact::factory()->create();

        $response = $this->actingAs($client)->get(route('contacts.index'));

        $response->assertOk();
        $this->assertSame([$own->id], $response->viewData('contacts')->modelKeys());
    }

    public function test_operator_sees_all_contacts_in_list(): void
    {
        Contact::factory()->count(2)->create();

        $response = $this->actingAs(User::factory()->operator()->create())->get(route('contacts.index'));

        $this->assertCount(2, $response->viewData('contacts'));
    }

    public function test_client_cannot_update_another_customers_contact(): void
    {
        $contact = Contact::factory()->create(['first_name' => 'Original']);

        $this->actingAs(User::factory()->create())
            ->put(route('contacts.update', $contact), $this->contactData())
            ->assertForbidden();

        $this->assertSame('Original', $contact->refresh()->first_name);
    }

    public function test_client_gets_forbidden_even_when_update_data_is_invalid(): void
    {
        $this->actingAs(User::factory()->create())
            ->put(route('contacts.update', Contact::factory()->create()), [])
            ->assertForbidden();
    }

    public function test_client_cannot_view_edit_or_delete_another_customers_contact(): void
    {
        $contact = Contact::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->get(route('contacts.show', $contact))->assertForbidden();
        $this->get(route('contacts.edit', $contact))->assertForbidden();
        $this->delete(route('contacts.destroy', $contact))->assertForbidden();

        $this->assertModelExists($contact);
    }

    public function test_client_store_uses_own_customer_and_ignores_submitted_one(): void
    {
        $client = User::factory()->create();
        $other = Customer::factory()->create();

        $this->actingAs($client)
            ->post(route('contacts.store'), $this->contactData(['customer_id' => $other->id]))
            ->assertRedirect(route('contacts.index'));

        $this->assertSame([$client->customer_id], Contact::pluck('customer_id')->all());
    }

    public function test_client_cannot_move_own_contact_to_another_customer(): void
    {
        $client = User::factory()->create();
        $contact = Contact::factory()->create(['customer_id' => $client->customer_id]);
        $other = Customer::factory()->create();

        $this->actingAs($client)
            ->put(route('contacts.update', $contact), $this->contactData(['customer_id' => $other->id]))
            ->assertRedirect(route('contacts.index'));

        $contact->refresh();
        $this->assertSame('Petar', $contact->first_name);
        $this->assertSame($client->customer_id, $contact->customer_id);
    }

    public function test_client_without_customer_cannot_create_contact(): void
    {
        $this->actingAs(User::factory()->create(['customer_id' => null]))
            ->post(route('contacts.store'), $this->contactData())
            ->assertForbidden();
    }

    public function test_operator_must_submit_existing_customer_on_store(): void
    {
        $this->actingAs(User::factory()->operator()->create());

        $this->post(route('contacts.store'), $this->contactData())
            ->assertSessionHasErrors('customer_id');
        $this->post(route('contacts.store'), $this->contactData(['customer_id' => 999]))
            ->assertSessionHasErrors('customer_id');

        $this->assertDatabaseCount('contacts', 0);
    }

    public function test_updated_by_is_the_operator_who_updates_the_contact(): void
    {
        $operator = User::factory()->operator()->create();
        $other = User::factory()->operator()->create();
        $contact = Contact::factory()->create();

        $this->actingAs($operator)
            ->put(route('contacts.update', $contact), $this->contactData([
                'customer_id' => $contact->customer_id,
                'updated_by' => $other->id,
            ]))
            ->assertRedirect(route('contacts.index'));

        $contact->refresh();
        $this->assertSame($operator->id, $contact->updated_by);
        $this->assertTrue($contact->updatedBy->is($operator));
    }

    public function test_updated_by_is_the_user_who_creates_the_contact(): void
    {
        $client = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($client)
            ->post(route('contacts.store'), $this->contactData(['updated_by' => $other->id]))
            ->assertRedirect(route('contacts.index'));

        $this->assertSame([$client->id], Contact::pluck('updated_by')->all());
    }

    /**
     * Column lengths from the contacts migration.
     *
     * @return array<string, array{string, string, int}>
     */
    public static function columnLengths(): array
    {
        return [
            'first_name' => ['first_name', 'Ime', 100],
            'last_name' => ['last_name', 'Prezime', 100],
            'company_name' => ['company_name', 'Naziv firme', 255],
            'registration_number' => ['registration_number', 'Matični ili drugi identifikacioni broj', 20],
            'street' => ['street', 'Ulica i broj', 255],
            'city' => ['city', 'Grad', 100],
            'postal_code' => ['postal_code', 'Poštanski broj', 20],
            'country' => ['country', 'Država', 2],
            'email' => ['email', 'E-adresa', 255],
            'phone' => ['phone', 'Telefon', 30],
        ];
    }

    #[DataProvider('columnLengths')]
    public function test_values_longer_than_the_column_are_rejected(string $field, string $label, int $length): void
    {
        $contact = Contact::factory()->create();
        $value = str_repeat('a', $length + 1);
        $data = $this->contactData(['customer_id' => $contact->customer_id, 'type' => 'company', $field => $value]);
        $error = [$field => "Polje „{$label}“ može da ima najviše {$length} znakova."];
        $this->actingAs(User::factory()->operator()->create());

        $this->post(route('contacts.store'), $data)->assertSessionHasErrors($error);
        $this->put(route('contacts.update', $contact), $data)->assertSessionHasErrors($error);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function companyFields(): array
    {
        return [
            'company_name' => ['company_name', 'Za pravno lice naziv firme je obavezan.'],
            'registration_number' => [
                'registration_number',
                'Za pravno lice matični ili drugi identifikacioni broj je obavezan.',
            ],
        ];
    }

    #[DataProvider('companyFields')]
    public function test_company_without_required_field_is_rejected(string $field, string $message): void
    {
        $contact = Contact::factory()->create();
        $data = $this->contactData([
            'customer_id' => $contact->customer_id,
            'type' => 'company',
            'company_name' => 'Primer d.o.o.',
            'registration_number' => '99000009',
        ]);
        $this->actingAs(User::factory()->operator()->create());

        foreach ([[...$data, $field => ''], array_diff_key($data, [$field => true])] as $invalid) {
            foreach ([['post', route('contacts.store')], ['put', route('contacts.update', $contact)]] as [$method, $url]) {
                $this->$method($url, $invalid)->assertSessionHasErrors([$field => $message]);
                $this->assertSame([$field], session('errors')->keys());
            }
        }

        $this->assertDatabaseCount('contacts', 1);
    }

    public function test_person_without_company_fields_is_accepted(): void
    {
        $contact = Contact::factory()->create();
        $data = $this->contactData(['customer_id' => $contact->customer_id]);
        $this->actingAs(User::factory()->operator()->create());

        $this->post(route('contacts.store'), $data)->assertSessionHasNoErrors();
        $this->put(route('contacts.update', $contact), $data)->assertSessionHasNoErrors();

        $this->assertSame(2, Contact::where('first_name', 'Petar')->whereNull('company_name')->count());
    }

    public function test_the_same_basic_fields_are_required_for_both_types(): void
    {
        $basic = ['first_name', 'last_name', 'street', 'city', 'postal_code', 'country', 'email', 'phone'];
        $this->actingAs(User::factory()->create());

        $this->post(route('contacts.store'), ['type' => 'individual']);
        $this->assertEqualsCanonicalizing($basic, session('errors')->keys());

        $this->post(route('contacts.store'), ['type' => 'company']);
        $this->assertEqualsCanonicalizing([...$basic, 'company_name', 'registration_number'], session('errors')->keys());
    }

    public function test_client_can_delete_own_unused_contact(): void
    {
        $client = User::factory()->create();
        $contact = Contact::factory()->create(['customer_id' => $client->customer_id]);

        $this->actingAs($client)
            ->delete(route('contacts.destroy', $contact))
            ->assertRedirect(route('contacts.index'));

        $this->assertModelMissing($contact);
    }

    public function test_contact_used_in_request_cannot_be_deleted(): void
    {
        $contact = Contact::factory()->create();
        RequestParty::factory()->create(['contact_id' => $contact->id]);

        $this->assertDeleteIsRejected($contact);
    }

    public function test_contact_used_on_domain_cannot_be_deleted(): void
    {
        $contact = Contact::factory()->create();
        DomainRole::factory()->create(['contact_id' => $contact->id]);

        $this->assertDeleteIsRejected($contact);
    }

    private function assertDeleteIsRejected(Contact $contact): void
    {
        $this->actingAs(User::factory()->operator()->create())
            ->from(route('contacts.show', $contact))
            ->delete(route('contacts.destroy', $contact))
            ->assertRedirect(route('contacts.show', $contact))
            ->assertSessionHasErrors(['contact' => self::IN_USE_MESSAGE]);

        $this->assertModelExists($contact);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function contactData(array $overrides = []): array
    {
        return [
            'type' => 'individual',
            'first_name' => 'Petar',
            'last_name' => 'Petrović',
            'street' => 'Glavna 1',
            'city' => 'Beograd',
            'postal_code' => '11000',
            'country' => 'RS',
            'email' => 'petar@example.com',
            'phone' => '+381601234567',
            ...$overrides,
        ];
    }
}
