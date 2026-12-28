<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DomainExtensionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeRedirectTest extends TestCase
{
    use RefreshDatabase;

    private const FAVICON = '<link rel="icon" type="image/svg+xml" href="/images/domenix-mark.svg">';

    public function test_guest_sees_the_home_page_with_active_extensions(): void
    {
        $this->seed(DomainExtensionSeeder::class);

        $this->get('/')
            ->assertOk()
            ->assertViewIs('welcome')
            ->assertSee([self::FAVICON, 'images/domenix-logo.svg', 'href="'.route('login').'"'], false)
            ->assertSee(['Prijava', 'Sistem za podnošenje i obradu zahteva za registraciju internet domena'])
            ->assertSeeInOrder(['1. Podnesite zahtev', '2. Provera operatera', '3. Registracija'])
            ->assertSeeInOrder(['.rs', '.co.rs', '.com', '.net', '.org'])
            ->assertDontSee('.info');
    }

    public function test_home_page_without_active_extensions_has_no_list(): void
    {
        $this->get('/')->assertOk()->assertDontSee('Dostupne ekstenzije');
    }

    public function test_login_page_has_the_full_logo_and_navigation_has_the_mark(): void
    {
        $this->get(route('login'))
            ->assertSee([self::FAVICON, 'src="'.asset('images/domenix-logo.svg').'" alt="Domenix"'], false);

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertSee([self::FAVICON, 'src="'.asset('images/domenix-mark.svg').'" alt="Domenix"'], false);
    }

    public function test_authenticated_user_is_redirected_to_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertRedirect(route('dashboard'));
    }
}
