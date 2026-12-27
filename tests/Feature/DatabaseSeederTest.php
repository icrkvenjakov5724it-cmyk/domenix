<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\DomainExtension;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_demo_data_is_seeded(): void
    {
        $this->assertDatabaseCount('domain_extensions', 6);
        $this->assertSame(['info'], DomainExtension::where('is_active', false)->pluck('name')->all());

        $this->assertDatabaseCount('customers', 2);
        $this->assertDatabaseCount('users', 5);
        $this->assertSame(0, User::whereNull('email_verified_at')->count());

        $this->assertDatabaseCount('contacts', 5);
        $admin = User::where('role', 'admin')->sole();
        $this->assertSame(5, Contact::where('updated_by', $admin->id)->where('country', 'RS')->count());
    }

    public function test_seeding_twice_does_not_duplicate_data(): void
    {
        $this->seed();

        $this->assertDatabaseCount('domain_extensions', 6);
        $this->assertDatabaseCount('customers', 2);
        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseCount('contacts', 5);
    }

    public function test_marija_can_log_in(): void
    {
        $this->post('/login', ['email' => 'marija.petrovic@alfapro.test', 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs(User::where('email', 'marija.petrovic@alfapro.test')->sole());
    }

    public function test_inactive_petar_cannot_log_in(): void
    {
        $this->post('/login', ['email' => 'petar.ilic@domenix.test', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Nalog je deaktiviran. Obratite se administratoru.']);

        $this->assertGuest();
    }
}
