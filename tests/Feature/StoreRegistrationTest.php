<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Customer;
use App\Models\DomainExtension;
use App\Models\DomainRequest;
use App\Models\ProcessingLog;
use App\Models\RequestSnapshot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class StoreRegistrationTest extends TestCase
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

    private User $marija;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->marija = $this->user('marija.petrovic@alfapro.test');
        $this->actingAs($this->marija);
    }

    public function test_client_submits_a_request(): void
    {
        $this->freezeSecond();

        $response = $this->submit();

        $request = DomainRequest::where('domain_label', 'alfaprodizajn2')->sole();
        $response->assertSessionHasNoErrors()
            ->assertRedirect(route('registration-requests.show', $request))
            ->assertSessionHas('success', "Zahtev #{$request->id} je podnet.");

        $this->assertDatabaseHas('domain_requests', [
            'id' => $request->id,
            'type' => 'registration',
            'status' => 'submitted',
            'customer_id' => $this->marija->customer_id,
            'submitted_by' => $this->marija->id,
            'domain_extension_id' => $this->extensionId('rs'),
            'years' => 1,
            'submitted_at' => now(),
        ]);

        $ana = Contact::where('email', 'ana.jovic@alfapro.test')->sole();
        $this->assertSame($this->marija->customer_id, $ana->customer_id);
        $this->assertSame($this->marija->id, $ana->updated_by);

        $jovan = $this->contact('jovan.nikolic@alfapro.test');
        $office = $this->contact('office@alfapro.test');
        $parties = $request->requestParties()->get()->keyBy('contact_id');
        $this->assertCount(3, $parties);

        foreach ([$jovan, $office, $ana] as $contact) {
            $this->assertSame($contact->partyData(), $parties[$contact->id]->only(array_keys($contact->partyData())));
        }

        $this->assertEquals([
            'registrant' => $parties[$office->id]->id,
            'admin' => $parties[$ana->id]->id,
            'tech' => $parties[$jovan->id]->id,
            'billing' => $parties[$office->id]->id,
        ], $request->requestPartyRoles()->pluck('request_party_id', 'role')->all());

        $this->assertSame(
            [1 => 'ns1.alfapro.rs', 2 => 'ns2.alfapro.rs'],
            $request->requestNameServers()->orderBy('position')->pluck('hostname', 'position')->all(),
        );

        $snapshot = $request->requestSnapshots()->sole();
        $this->assertSame('submitted', $snapshot->kind);
        $this->assertEquals([
            'label' => 'alfaprodizajn2',
            'extension' => 'rs',
            'full_name' => 'alfaprodizajn2.rs',
            'years' => 1,
            'parties' => [
                ['roles' => ['tech'], 'contact_id' => $jovan->id, ...$jovan->partyData()],
                ['roles' => ['registrant', 'billing'], 'contact_id' => $office->id, ...$office->partyData()],
                ['roles' => ['admin'], 'contact_id' => $ana->id, ...$ana->partyData()],
            ],
            'name_servers' => ['ns1.alfapro.rs', 'ns2.alfapro.rs'],
        ], $snapshot->payload);

        $log = $request->processingLogs()->sole();
        $this->assertSame('submitted', $log->action);
        $this->assertNull($log->from_status);
        $this->assertSame('submitted', $log->to_status);
        $this->assertSame($this->marija->id, $log->user_id);
    }

    public function test_demo_snapshots_have_the_same_shape_as_a_new_one(): void
    {
        $demoSnapshots = RequestSnapshot::with('domainRequest')->get();
        $this->assertCount(13, $demoSnapshots);

        $this->submit()->assertSessionHasNoErrors();
        $new = DomainRequest::where('domain_label', 'alfaprodizajn2')->sole()->requestSnapshots()->sole()->payload;

        foreach ($demoSnapshots as $snapshot) {
            $demo = $snapshot->payload;

            $this->assertSame(array_keys($new), array_keys($demo));
            $this->assertSame(array_map(get_debug_type(...), $new), array_map(get_debug_type(...), $demo));
            $this->assertSame($snapshot->domainRequest->fullName(), $demo['full_name']);
            $this->assertTrue(array_is_list($demo['parties']) && array_is_list($demo['name_servers']));
            $this->assertEqualsCanonicalizing(
                ['registrant', 'admin', 'tech', 'billing'],
                array_merge(...array_column($demo['parties'], 'roles')),
            );

            foreach ($demo['parties'] as $party) {
                $this->assertSame(array_keys($new['parties'][0]), array_keys($party));
            }
        }
    }

    public function test_years_and_name_servers_are_taken_from_the_form(): void
    {
        $this->submit(['years' => '3', 'name_servers' => ['', null]])->assertSessionHasNoErrors();

        $request = DomainRequest::where('domain_label', 'alfaprodizajn2')->sole();
        $this->assertSame(3, $request->years);
        $this->assertSame(3, $request->requestSnapshots()->sole()->payload['years']);
        $this->assertSame(0, $request->requestNameServers()->count());
    }

    /**
     * Changes to the valid form, given as dotted keys, and the expected error.
     *
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function invalidForms(): array
    {
        return [
            'role without a party' => [
                ['parties.1.roles' => ['registrant']],
                'parties', 'Uloga „Finansijski kontakt“ nije dodeljena nijednom učesniku.',
            ],
            'role assigned twice' => [
                ['parties.0.roles' => ['tech', 'admin']],
                'parties', 'Uloga „Administrativni kontakt“ je dodeljena više puta.',
            ],
            'party without a role' => [
                ['parties.0.roles' => []],
                'parties.0.roles', 'Svaki učesnik mora da ima bar jednu ulogu.',
            ],
            'unknown role' => [
                ['parties.0.roles' => ['tech', 'owner']],
                'parties.0.roles.1', 'Izabrana uloga ne postoji.',
            ],
            'no parties' => [['parties' => []], 'parties', 'Navedite učesnike zahteva.'],
            'party that is not a list' => [['parties.0' => 'x'], 'parties.0', 'Podaci o učesniku nisu ispravni.'],
            'neither existing nor new contact' => [
                ['parties.0.contact_id' => null],
                'parties.0.contact_id', 'Izaberite postojeći kontakt ili unesite novi.',
            ],
            'both existing and new contact' => [
                ['parties.0.new' => self::NEW_CONTACT],
                'parties.0.contact_id', 'Učesnik može da bude ili postojeći ili novi kontakt, ne oba.',
            ],
            'new contact without a name' => [
                ['parties.2.new.first_name' => ''],
                'parties.2.new.first_name', 'Polje „Ime“ je obavezno.',
            ],
            'new company without its name' => [
                ['parties.2.new.type' => 'company'],
                'parties.2.new.company_name', 'Za pravno lice naziv firme je obavezan.',
            ],
            'one name server' => [
                ['name_servers' => ['ns1.alfapro.rs']],
                'name_servers', 'Unesite od 2 do 4 DNS servera ili nijedan.',
            ],
            'too many years' => [
                ['years' => 11],
                'years', 'Period registracije mora da bude ceo broj od 1 do 10 godina.',
            ],
            'registered name' => [
                ['label' => 'alfapro'],
                'label', "Domen alfapro.rs nije dostupan za registraciju.\nDomen je već registrovan.",
            ],
            'name in progress' => [
                ['label' => 'alfaprodizajn'],
                'label', 'Za ovaj naziv već postoji zahtev u obradi.',
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    #[DataProvider('invalidForms')]
    public function test_invalid_form_is_rejected_and_nothing_is_saved(array $changes, string $field, string $message): void
    {
        $this->assertNothingIsSaved(
            fn () => $this->submit($changes)->assertRedirect()->assertSessionHasErrors([$field => $message]),
        );
    }

    public function test_contact_of_another_customer_is_rejected(): void
    {
        $contactId = $this->contact('dragan.djordjevic@stolarija.test')->id;

        $this->assertNothingIsSaved(
            fn () => $this->submit(['parties.0.contact_id' => $contactId])
                ->assertSessionHasErrors(['parties.0.contact_id' => 'Izabrani kontakt ne postoji u vašem imeniku.']),
        );
    }

    public function test_same_contact_may_not_appear_twice(): void
    {
        $contactId = $this->contact('office@alfapro.test')->id;

        $this->assertNothingIsSaved(
            fn () => $this->submit(['parties.0.contact_id' => $contactId])->assertSessionHasErrors([
                'parties.0.contact_id' => 'Isti kontakt je naveden više puta; dodelite mu sve uloge odjednom.',
            ]),
        );
    }

    public function test_inactive_extension_is_rejected(): void
    {
        $this->assertNothingIsSaved(
            fn () => $this->submit(['domain_extension_id' => $this->extensionId('info')])
                ->assertSessionHasErrors('domain_extension_id'),
        );
    }

    public function test_nothing_is_saved_when_the_last_step_fails(): void
    {
        ProcessingLog::creating(fn () => throw new RuntimeException('Simulated failure'));

        $this->assertNothingIsSaved(fn () => $this->submit()->assertServerError());
    }

    public function test_operator_and_client_without_a_customer_may_not_submit(): void
    {
        $users = [$this->user('milica.markovic@domenix.test'), User::factory()->create(['customer_id' => null])];

        foreach ($users as $user) {
            $this->actingAs($user);
            $this->assertNothingIsSaved(fn () => $this->submit()->assertForbidden());
        }
    }

    public function test_client_sees_the_request_of_their_customer(): void
    {
        // Already the next day in Serbia.
        $this->travelTo(Carbon::parse('2026-12-27 23:30:00', 'UTC'));
        $this->submit();
        $request = DomainRequest::where('domain_label', 'alfaprodizajn2')->sole();

        $this->get(route('registration-requests.show', $request))
            ->assertOk()
            ->assertSee(["#{$request->id}", 'alfaprodizajn2.rs', 'Podnet', '28.12.2026.', 'je podnet.']);
    }

    public function test_request_is_hidden_from_other_users(): void
    {
        $request = DomainRequest::where('domain_label', 'alfaprodizajn')->sole();

        foreach (['dragan.djordjevic@stolarija.test', 'milica.markovic@domenix.test'] as $email) {
            $this->actingAs($this->user($email))
                ->get(route('registration-requests.show', $request))
                ->assertForbidden();
        }
    }

    public function test_renewal_is_not_shown_as_a_registration(): void
    {
        $renewal = DomainRequest::factory()->renewal()->create([
            'customer_id' => Customer::findOrFail($this->marija->customer_id)->id,
        ]);

        $this->get(route('registration-requests.show', $renewal))->assertNotFound();
    }

    /**
     * Submit a valid form with the given changes, keyed in dot notation.
     *
     * @param  array<string, mixed>  $changes
     */
    private function submit(array $changes = []): TestResponse
    {
        $form = [
            'label' => 'alfaprodizajn2',
            'domain_extension_id' => $this->extensionId('rs'),
            'name_servers' => ['ns1.alfapro.rs', 'ns2.alfapro.rs'],
            'parties' => [
                ['contact_id' => $this->contact('jovan.nikolic@alfapro.test')->id, 'roles' => ['tech']],
                ['contact_id' => $this->contact('office@alfapro.test')->id, 'roles' => ['registrant', 'billing']],
                ['new' => self::NEW_CONTACT, 'roles' => ['admin']],
            ],
        ];

        foreach ($changes as $key => $value) {
            Arr::set($form, $key, $value);
        }

        return $this->post(route('registration-requests.store'), $form);
    }

    private function assertNothingIsSaved(callable $action): void
    {
        $tables = [
            'contacts', 'domain_requests', 'request_parties', 'request_party_roles',
            'request_name_servers', 'request_snapshots', 'processing_logs',
        ];
        $counts = fn () => array_map(fn (string $table) => $this->app['db']->table($table)->count(), array_combine($tables, $tables));

        $before = $counts();
        $action();
        $this->assertSame($before, $counts());
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->sole();
    }

    private function contact(string $email): Contact
    {
        return Contact::where('email', $email)->sole();
    }

    private function extensionId(string $name): int
    {
        return DomainExtension::where('name', $name)->sole()->id;
    }
}
