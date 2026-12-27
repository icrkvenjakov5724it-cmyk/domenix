<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\DomainExtension;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class RegistrationFormTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_CONTACT = [
        'type' => 'individual',
        'first_name' => 'Ana',
        'last_name' => 'Jović',
        'street' => 'Probna 5',
        'city' => 'Novi Sad',
        'postal_code' => '21000',
        'country' => 'RS',
        'email' => 'ana.jovic@alfapro.test',
        'phone' => '065/555-0106',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->actingAs($this->user('marija.petrovic@alfapro.test'));
    }

    public function test_client_sees_own_contacts_and_active_extensions(): void
    {
        $response = $this->get(route('registration-requests.create'))
            ->assertOk()
            ->assertSee(['Jovan Nikolić (jovan.nikolic@alfapro.test)', 'Alfapro IT d.o.o. (office@alfapro.test)'])
            ->assertDontSee('dragan.djordjevic@stolarija.test')
            ->assertSee(['>.rs</option>', '>.co.rs</option>', '>.com</option>'], false)
            ->assertDontSee('.info')
            ->assertSee(['Registrant', 'Administrativni kontakt', 'Tehnički kontakt', 'Finansijski kontakt']);

        $form = $response->viewData('form');
        $this->assertCount(4, $form['contacts']);
        $this->assertSame([1, '1', null, false], [$form['step'], $form['years'], $form['check'], $form['noNameServers']]);
    }

    public function test_browser_messages_match_the_server_messages(): void
    {
        $messages = $this->get(route('registration-requests.create'))->viewData('form')['contactMessages'];

        foreach (['', 'company'] as $type) {
            $this->post(route('contacts.store'), ['type' => $type, 'email' => ''])->assertSessionHasErrors(
                $type === '' ? ['type' => $messages['required']['type']] : array_diff_key($messages['required'], ['type' => '']),
            );
        }

        $this->post(route('contacts.store'), ['email' => 'ana'])->assertSessionHasErrors(['email' => $messages['email']]);
    }

    public function test_only_clients_with_a_customer_may_open_the_form(): void
    {
        $users = [
            $this->user('milica.markovic@domenix.test'),
            $this->user('admin@domenix.test'),
            User::factory()->create(['customer_id' => null]),
        ];

        foreach ($users as $user) {
            $this->actingAs($user)->get(route('registration-requests.create'))->assertForbidden();
        }

        auth()->logout();
        $this->get(route('registration-requests.create'))->assertRedirect(route('login'));
    }

    public function test_only_clients_have_the_navigation_item(): void
    {
        $url = route('registration-requests.create');

        $this->get(route('dashboard'))->assertSee('Novi zahtev')->assertSee($url);

        foreach (['milica.markovic@domenix.test', 'admin@domenix.test'] as $email) {
            $this->actingAs($this->user($email))->get(route('dashboard'))->assertDontSee('Novi zahtev');
        }
    }

    public function test_rejected_form_keeps_the_entered_data(): void
    {
        $response = $this->submit(['name_servers' => ['ns1.alfapro.rs', '', '', '']])
            ->assertSee('value="alfaprodizajn2"', false)
            ->assertSee('value="ns1.alfapro.rs"', false)
            ->assertSee('Unesite od 2 do 4 DNS servera ili nijedan.');

        $form = $response->viewData('form');
        $this->assertSame(3, $form['step']);
        $this->assertSame('alfaprodizajn2', $form['label']);
        $this->assertSame((string) $this->extensionId(), $form['extensionId']);
        $this->assertSame('3', $form['years']);
        $this->assertTrue($form['check']['available']);
        $this->assertSame(['ns1.alfapro.rs', '', '', ''], $form['nameServers']);
        $this->assertFalse($form['noNameServers']);
        $this->assertEquals($this->form()['parties'], $form['parties']);
    }

    public function test_rejected_form_opens_on_the_first_step_with_an_error(): void
    {
        $form = $this->submit(['label' => 'alfapro'])->viewData('form');
        $this->assertSame(1, $form['step']);
        $this->assertSame([
            'available' => false,
            'message' => "Domen alfapro.rs nije dostupan za registraciju.\nDomen je već registrovan.",
        ], $form['check']);

        $this->assertSame(1, $this->submit(['years' => 11, 'parties' => []])->viewData('form')['step']);

        $parties = $this->form()['parties'];
        $parties[1]['new']['first_name'] = '';
        $form = $this->submit(['parties' => $parties, 'name_servers' => ['ns1.alfapro.rs']])->viewData('form');
        $this->assertSame(2, $form['step']);
        $this->assertSame(['Polje „Ime“ je obavezno.'], $form['errors']['parties.1.new.first_name']);

        $response = $this->submit(['parties' => [$parties[0]]])->assertSee('Uloga „Finansijski kontakt“ nije dodeljena');
        $this->assertSame(2, $response->viewData('form')['step']);
    }

    public function test_choice_of_no_name_servers_is_kept(): void
    {
        $form = $this->submit(['label' => 'alfapro', 'name_servers' => null])->viewData('form');

        $this->assertTrue($form['noNameServers']);
    }

    /**
     * Send the form with the given changes and return the page the user ends up on.
     *
     * @param  array<string, mixed>  $changes
     */
    private function submit(array $changes): TestResponse
    {
        return $this->from(route('registration-requests.create'))
            ->followingRedirects()
            ->post(route('registration-requests.store'), [...$this->form(), ...$changes])
            ->assertOk()
            ->assertViewIs('registrationRequest.create');
    }

    /**
     * @return array<string, mixed>
     */
    private function form(): array
    {
        return [
            'label' => 'alfaprodizajn2',
            'domain_extension_id' => $this->extensionId(),
            'years' => '3',
            'name_servers' => ['ns1.alfapro.rs', 'ns2.alfapro.rs', '', ''],
            'parties' => [
                [
                    'contact_id' => (string) Contact::where('email', 'office@alfapro.test')->sole()->id,
                    'roles' => ['registrant', 'tech'],
                ],
                ['new' => self::NEW_CONTACT, 'roles' => ['admin', 'billing']],
            ],
        ];
    }

    private function extensionId(): int
    {
        return DomainExtension::where('name', 'rs')->sole()->id;
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->sole();
    }
}
