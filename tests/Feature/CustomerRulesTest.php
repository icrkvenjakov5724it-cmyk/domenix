<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Customer;
use App\Models\Domain;
use App\Models\DomainRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CustomerRulesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{class-string}>
     */
    public static function usedBy(): array
    {
        return [
            'user' => [User::class],
            'contact' => [Contact::class],
            'domain request' => [DomainRequest::class],
            'domain' => [Domain::class],
        ];
    }

    #[DataProvider('usedBy')]
    public function test_customer_in_use_cannot_be_deleted(string $model): void
    {
        $customer = Customer::factory()->create();
        $model::factory()->create(['customer_id' => $customer->id]);

        $this->actingAs(User::factory()->admin()->create())
            ->from(route('customers.show', $customer))
            ->delete(route('customers.destroy', $customer))
            ->assertRedirect(route('customers.show', $customer))
            ->assertSessionHasErrors([
                'customer' => 'Naručilac ima naloge, kontakte, zahteve ili domene i ne može da se obriše.',
            ]);

        $this->assertModelExists($customer);
    }

    public function test_name_longer_than_the_column_is_rejected(): void
    {
        $customer = Customer::factory()->create();
        $data = ['type' => 'company', 'name' => str_repeat('a', 256)];
        $this->actingAs(User::factory()->admin()->create());

        $this->post(route('customers.store'), $data)->assertSessionHasErrors('name');
        $this->put(route('customers.update', $customer), $data)->assertSessionHasErrors('name');

        $this->assertDatabaseMissing('customers', ['name' => $data['name']]);
    }
}
