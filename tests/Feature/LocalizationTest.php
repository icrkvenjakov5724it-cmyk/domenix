<?php

namespace Tests\Feature;

use App\Models\DomainExtension;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_greets_the_user_and_shows_the_role(): void
    {
        foreach (['client' => 'Klijent', 'operator' => 'Operater', 'admin' => 'Administrator'] as $role => $label) {
            $this->actingAs(User::factory()->create(['name' => 'Ana Anić', 'role' => $role]))
                ->get(route('dashboard'))
                ->assertOk()
                ->assertSee('Dobro došli, Ana Anić.')
                ->assertSee("Uloga: {$label}")
                ->assertSee(['Početna', 'Profil', 'Odjava'])
                ->assertDontSee(['Dashboard', 'Log Out']);
        }
    }

    public function test_login_page_and_failed_login_are_in_serbian(): void
    {
        $this->get(route('login'))->assertSee(['E-mail', 'Lozinka', 'Zapamti me', 'Zaboravili ste lozinku?', 'Prijava']);

        $this->post('/login', ['email' => 'nepoznat@example.com', 'password' => 'pogresna'])
            ->assertSessionHasErrors(['email' => 'E-mail adresa ili lozinka nije ispravna.']);
    }

    public function test_profile_validation_is_in_serbian(): void
    {
        $this->actingAs(User::factory()->create())
            ->patch('/profile', ['name' => '', 'email' => 'nije-adresa'])
            ->assertSessionHasErrors([
                'name' => 'Polje „Ime i prezime“ je obavezno.',
                'email' => 'Polje „E-mail“ mora da bude ispravna e-mail adresa.',
            ]);
    }

    public function test_api_validation_errors_are_in_serbian(): void
    {
        Sanctum::actingAs(User::factory()->operator()->create());

        $this->post(route('api.domain-extensions.store'), ['description' => str_repeat('a', 256)])
            ->assertUnprocessable()
            ->assertExactJson([
                'message' => 'Polje „Naziv“ je obavezno. (i još 2 greške)',
                'errors' => [
                    'name' => ['Polje „Naziv“ je obavezno.'],
                    'description' => ['Polje „Opis“ može da ima najviše 255 znakova.'],
                    'is_active' => ['Polje „Aktivna“ je obavezno.'],
                ],
            ]);
    }

    public function test_api_error_messages_are_in_serbian(): void
    {
        $this->post(route('api.domain-extensions.store'))
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Niste prijavljeni.');

        // A missing record and a missing route.
        foreach ([route('api.domain-extensions.show', 999), '/api/ne-postoji'] as $url) {
            $this->get($url)->assertNotFound()->assertJsonPath('message', 'Traženi podatak ne postoji.');
        }

        $extension = DomainExtension::factory()->create();
        $this->post(route('api.domain-extensions.show', $extension))
            ->assertMethodNotAllowed()
            ->assertJsonPath('message', 'Ova metoda nije dozvoljena za traženu adresu.');

        Sanctum::actingAs(User::factory()->create());
        $this->post(route('api.domain-extensions.store'))
            ->assertForbidden()
            ->assertJsonPath('message', 'Nemate pravo na ovu radnju.');
    }

    public function test_every_translatable_text_in_the_views_has_a_translation(): void
    {
        $translations = File::json(lang_path('sr.json'));

        foreach (File::allFiles(resource_path('views')) as $file) {
            preg_match_all('/__\((?:"([^"]*)"|\'((?:[^\'\\\\]|\\\\.)*)\')/', $file->getContents(), $matches, PREG_SET_ORDER);

            foreach ($matches as $match) {
                $text = $match[1] !== '' ? $match[1] : stripslashes($match[2]);
                $this->assertArrayHasKey($text, $translations, $file->getRelativePathname());
            }
        }
    }
}
