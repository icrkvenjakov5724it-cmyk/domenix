<?php

namespace Tests\Feature\Http\Controllers;

use App\Http\Controllers\ContactController;
use App\Http\Requests\ContactStoreRequest;
use App\Http\Requests\ContactUpdateRequest;
use App\Models\Contact;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use JMac\Testing\Traits\AdditionalAssertions;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * @see ContactController
 */
final class ContactControllerTest extends TestCase
{
    use AdditionalAssertions, RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->operator()->create());
    }

    #[Test]
    public function index_displays_view(): void
    {
        $contacts = Contact::factory()->count(3)->create();

        $response = $this->get(route('contacts.index'));

        $response->assertOk();
        $response->assertViewIs('contact.index');
        $this->assertEqualsCanonicalizing(
            $contacts->modelKeys(),
            $response->viewData('contacts')->modelKeys(),
        );
    }

    #[Test]
    public function create_displays_view(): void
    {
        $response = $this->get(route('contacts.create'));

        $response->assertOk();
        $response->assertViewIs('contact.create');
    }

    #[Test]
    public function store_uses_form_request_validation(): void
    {
        $this->assertActionUsesFormRequest(
            ContactController::class,
            'store',
            ContactStoreRequest::class
        );
    }

    #[Test]
    public function store_saves_and_redirects(): void
    {
        $customer = Customer::factory()->create();
        $type = fake()->randomElement(['individual', 'company']);
        $first_name = fake()->firstName();
        $last_name = fake()->lastName();
        $street = fake()->streetName();
        $city = fake()->city();
        $postal_code = fake()->postcode();
        $country = fake()->countryCode();
        $email = fake()->safeEmail();
        $phone = fake()->phoneNumber();

        $response = $this->post(route('contacts.store'), [
            'customer_id' => $customer->id,
            'type' => $type,
            'first_name' => $first_name,
            'last_name' => $last_name,
            'company_name' => 'Primer d.o.o.',
            'registration_number' => '99000009',
            'street' => $street,
            'city' => $city,
            'postal_code' => $postal_code,
            'country' => $country,
            'email' => $email,
            'phone' => $phone,
        ]);

        $contacts = Contact::query()
            ->where('customer_id', $customer->id)
            ->where('type', $type)
            ->where('first_name', $first_name)
            ->where('last_name', $last_name)
            ->where('street', $street)
            ->where('city', $city)
            ->where('postal_code', $postal_code)
            ->where('country', $country)
            ->where('email', $email)
            ->where('phone', $phone)
            ->get();
        $this->assertCount(1, $contacts);
        $contact = $contacts->first();

        $response->assertRedirect(route('contacts.index'));
        $response->assertSessionHas('contact.id', $contact->id);
    }

    #[Test]
    public function show_displays_view(): void
    {
        $contact = Contact::factory()->create();

        $response = $this->get(route('contacts.show', $contact));

        $response->assertOk();
        $response->assertViewIs('contact.show');
        $response->assertViewHas('contact', $contact);
    }

    #[Test]
    public function edit_displays_view(): void
    {
        $contact = Contact::factory()->create();

        $response = $this->get(route('contacts.edit', $contact));

        $response->assertOk();
        $response->assertViewIs('contact.edit');
        $response->assertViewHas('contact', $contact);
    }

    #[Test]
    public function update_uses_form_request_validation(): void
    {
        $this->assertActionUsesFormRequest(
            ContactController::class,
            'update',
            ContactUpdateRequest::class
        );
    }

    #[Test]
    public function update_redirects(): void
    {
        $contact = Contact::factory()->create();
        $customer = Customer::factory()->create();
        $type = fake()->randomElement(['individual', 'company']);
        $first_name = fake()->firstName();
        $last_name = fake()->lastName();
        $street = fake()->streetName();
        $city = fake()->city();
        $postal_code = fake()->postcode();
        $country = fake()->countryCode();
        $email = fake()->safeEmail();
        $phone = fake()->phoneNumber();

        $response = $this->put(route('contacts.update', $contact), [
            'customer_id' => $customer->id,
            'type' => $type,
            'first_name' => $first_name,
            'last_name' => $last_name,
            'company_name' => 'Primer d.o.o.',
            'registration_number' => '99000009',
            'street' => $street,
            'city' => $city,
            'postal_code' => $postal_code,
            'country' => $country,
            'email' => $email,
            'phone' => $phone,
        ]);

        $contact->refresh();

        $response->assertRedirect(route('contacts.index'));
        $response->assertSessionHas('contact.id', $contact->id);

        $this->assertEquals($customer->id, $contact->customer_id);
        $this->assertEquals($type, $contact->type);
        $this->assertEquals($first_name, $contact->first_name);
        $this->assertEquals($last_name, $contact->last_name);
        $this->assertEquals($street, $contact->street);
        $this->assertEquals($city, $contact->city);
        $this->assertEquals($postal_code, $contact->postal_code);
        $this->assertEquals($country, $contact->country);
        $this->assertEquals($email, $contact->email);
        $this->assertEquals($phone, $contact->phone);
    }

    #[Test]
    public function destroy_deletes_and_redirects(): void
    {
        $contact = Contact::factory()->create();

        $response = $this->delete(route('contacts.destroy', $contact));

        $response->assertRedirect(route('contacts.index'));

        $this->assertModelMissing($contact);
    }
}
