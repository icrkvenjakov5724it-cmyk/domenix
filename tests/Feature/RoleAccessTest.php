<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        foreach (['customers.index', 'domain-extensions.index', 'contacts.index'] as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
    }

    public function test_client_cannot_access_customers(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('customers.index'))
            ->assertForbidden();
    }

    public function test_client_cannot_access_domain_extensions(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('domain-extensions.index'))
            ->assertForbidden();
    }

    public function test_operator_cannot_access_customers(): void
    {
        $this->actingAs(User::factory()->operator()->create())
            ->get(route('customers.index'))
            ->assertForbidden();
    }

    public function test_admin_can_access_customers(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('customers.index'))
            ->assertOk();
    }
}
