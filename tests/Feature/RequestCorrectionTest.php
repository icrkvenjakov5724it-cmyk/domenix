<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\DomainRequest;
use App\Models\ProcessingLog;
use App\Models\RequestParty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class RequestCorrectionTest extends TestCase
{
    use RefreshDatabase;

    private const NOT_ALLOWED = 'Ova radnja nije dozvoljena u trenutnom statusu zahteva.';

    private const OLD_EMAIL = 'office@alfapro.test';

    private const NEW_EMAIL = 'domeni@alfapro.test';

    private User $milica;

    private User $marija;

    /** The demo request #5, alfaprodizajn.rs. */
    private DomainRequest $request;

    private RequestParty $registrant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->milica = User::where('email', 'milica.markovic@domenix.test')->sole();
        $this->marija = User::where('email', 'marija.petrovic@alfapro.test')->sole();
        $this->request = DomainRequest::where('status', 'submitted')->sole();
        $this->registrant = $this->request->requestPartyRoles()->where('role', 'registrant')->sole()->requestParty;
        $this->actingAs($this->milica);
    }

    public function test_operator_corrects_the_email_of_the_registrant(): void
    {
        $this->assertSame(5, $this->request->id);
        $snapshot = $this->request->requestSnapshots()->sole()->payload;
        $data = $this->withRegistrant(['email' => self::NEW_EMAIL]);
        $data['note'] = 'Po dogovoru telefonom.';

        $this->save($data)
            ->assertRedirect(route('review-requests.show', $this->request))
            ->assertSessionHas('success', 'Podaci su ispravljeni.');

        $this->assertSame(self::NEW_EMAIL, $this->registrant->fresh()->email);
        $this->assertSame(self::OLD_EMAIL, Contact::findOrFail($this->registrant->contact_id)->email);
        $this->assertSame($snapshot, $this->request->requestSnapshots()->sole()->payload);
        $this->assertSame('submitted', $this->request->fresh()->status);

        $log = $this->request->processingLogs()->latest('id')->first();
        $this->assertSame(
            ['corrected', 'submitted', 'submitted', $this->milica->id, 'Po dogovoru telefonom.'],
            [$log->action, $log->from_status, $log->to_status, $log->user_id, $log->note],
        );
        $this->assertSame(['parties' => [[
            'party_id' => $this->registrant->id,
            'roles' => ['registrant', 'billing'],
            'fields' => ['email' => ['old' => self::OLD_EMAIL, 'new' => self::NEW_EMAIL]],
        ]]], $log->changes);
    }

    public function test_history_shows_the_changes_to_both_and_the_note_only_to_the_operator(): void
    {
        $data = $this->withRegistrant(['email' => self::NEW_EMAIL]);
        $data['name_servers'] = [];
        $data['note'] = 'Interna napomena.';
        $this->save($data)->assertSessionHasNoErrors();

        $expected = [
            'Istorija obrade', 'Podaci ispravljeni',
            'Registrant, Finansijski kontakt', 'E-mail: '.self::OLD_EMAIL.' → '.self::NEW_EMAIL,
            'DNS serveri: ns1.alfapro.rs, ns2.alfapro.rs → —',
        ];

        $this->get(route('review-requests.show', $this->request))
            ->assertSeeInOrder([...$expected, 'Interna napomena.'])
            ->assertDontSee('Podnet → Podnet');
        $this->actingAs($this->marija)->get(route('registration-requests.show', $this->request))
            ->assertSeeInOrder($expected)
            ->assertDontSee('Interna napomena.');
    }

    public function test_company_changed_to_an_individual_loses_the_company_fields(): void
    {
        $this->save($this->withRegistrant(['type' => 'individual']))->assertSessionHasNoErrors();

        $this->assertNull($this->registrant->fresh()->company_name);
        $this->get(route('review-requests.show', $this->request))->assertSee([
            'Tip lica: Pravno lice → Fizičko lice',
            'Naziv firme: Alfapro IT d.o.o. → —',
        ]);
    }

    public function test_name_servers_are_corrected_and_normalized(): void
    {
        $data = $this->formData();
        $data['name_servers'] = ['NS2.alfapro.rs ', 'ns1.alfapro.rs', '', 'ns3.alfapro.rs'];

        $this->save($data)->assertSessionHasNoErrors();

        $new = ['ns2.alfapro.rs', 'ns1.alfapro.rs', 'ns3.alfapro.rs'];
        $this->assertSame($new, $this->nameServers());
        $this->assertSame([1, 2, 3], $this->request->requestNameServers()->orderBy('position')->pluck('position')->all());
        $this->assertSame(
            ['name_servers' => ['old' => ['ns1.alfapro.rs', 'ns2.alfapro.rs'], 'new' => $new]],
            $this->request->processingLogs()->latest('id')->first()->changes,
        );
    }

    public function test_one_name_server_is_rejected(): void
    {
        $data = $this->withRegistrant(['email' => self::NEW_EMAIL]);
        $data['name_servers'] = ['ns1.alfapro.rs', '', '', ''];

        $this->save($data)
            ->assertRedirect(route('review-requests.edit', $this->request))
            ->assertSessionHasErrors(['name_servers' => 'Unesite od 2 do 4 DNS servera ili nijedan.']);

        $this->assertUnchanged();
        $this->get(route('review-requests.edit', $this->request))
            ->assertSee(['Podaci nisu sačuvani.', 'Unesite od 2 do 4 DNS servera ili nijedan.', 'value="'.self::NEW_EMAIL.'"'], false);
    }

    #[TestWith(['company_name', '', 'Za pravno lice naziv firme je obavezan.'])]
    #[TestWith(['registration_number', '', 'Za pravno lice matični ili drugi identifikacioni broj je obavezan.'])]
    #[TestWith(['email', 'nije-adresa', 'Unesite ispravnu e-mail adresu.'])]
    #[TestWith(['first_name', '', 'Polje „Ime“ je obavezno.'])]
    #[TestWith(['type', 'x', 'Izaberite tip lica.'])]
    public function test_invalid_contact_data_is_rejected(string $field, string $value, string $message): void
    {
        $this->save($this->withRegistrant([$field => $value]))
            ->assertSessionHasErrors(["parties.{$this->registrant->id}.{$field}" => $message]);

        $this->assertUnchanged();
        $this->get(route('review-requests.edit', $this->request))->assertSee($message);
    }

    public function test_missing_data_is_rejected_instead_of_erased(): void
    {
        $data = $this->formData();
        unset($data['name_servers'], $data['parties'][$this->registrant->id]);

        $this->save($data)->assertSessionHasErrors(['name_servers', "parties.{$this->registrant->id}"]);

        $this->assertUnchanged();
    }

    public function test_party_of_another_request_and_the_fixed_data_are_not_changed(): void
    {
        $other = RequestParty::where('domain_request_id', '!=', $this->request->id)->firstOrFail();
        $before = $this->request->only('domain_label', 'domain_extension_id', 'years');
        $data = $this->formData();
        $data['parties'][$other->id] = [...$other->only(Contact::PARTY_FIELDS), 'email' => self::NEW_EMAIL];
        $data['parties'][$this->registrant->id]['contact_id'] = 1;
        $data += ['domain_label' => 'drugi', 'label' => 'drugi', 'years' => 9];

        $this->save($data)->assertSessionHas('success', 'Nema izmena.');

        $this->assertSame($other->email, $other->fresh()->email);
        $this->assertSame($before, $this->request->fresh()->only(array_keys($before)));
        $this->assertUnchanged();
    }

    public function test_saving_without_changes_makes_no_log(): void
    {
        $this->save([...$this->formData(), 'note' => 'Samo napomena.'])
            ->assertRedirect(route('review-requests.show', $this->request))
            ->assertSessionHas('success', 'Nema izmena.');

        $this->assertUnchanged();
    }

    #[TestWith(['ready'])]
    #[TestWith(['forwarded'])]
    #[TestWith(['rejected'])]
    public function test_correction_is_allowed_only_for_a_submitted_request(string $status): void
    {
        $edit = route('review-requests.edit', $this->request);
        $show = route('review-requests.show', $this->request);
        $this->get($show)->assertSee('Ispravi podatke')->assertSee($edit);
        $this->request->update(['status' => $status]);

        // The form stayed open while the status changed; it must not redirect to itself.
        $this->from($edit)->get($edit)->assertRedirect($show)->assertSessionHasErrors(['request' => self::NOT_ALLOWED]);
        $this->save($this->withRegistrant(['email' => self::NEW_EMAIL]))
            ->assertRedirect($show)
            ->assertSessionHasErrors(['request' => self::NOT_ALLOWED]);
        $this->save($this->withRegistrant(['email' => '']))
            ->assertSessionHasErrors(['request' => self::NOT_ALLOWED]);

        $this->assertUnchanged();
        $this->get($show)->assertSee(self::NOT_ALLOWED)->assertDontSee('Ispravi podatke');
    }

    public function test_renewal_has_nothing_to_correct(): void
    {
        $this->request->update(['type' => 'renewal', 'domain_id' => 1]);
        // The copies of a registration have other data than those of a renewal.
        $this->request->requestSnapshots()->delete();

        $this->get(route('review-requests.show', $this->request))->assertOk()->assertDontSee('Ispravi podatke');
        $this->get(route('review-requests.edit', $this->request))->assertSessionHasErrors(['request' => self::NOT_ALLOWED]);
    }

    public function test_nothing_is_saved_when_the_log_cannot_be_saved(): void
    {
        ProcessingLog::creating(fn () => throw new RuntimeException('Simulated failure'));
        $data = $this->withRegistrant(['email' => self::NEW_EMAIL]);
        $data['name_servers'] = [];

        $this->save($data)->assertServerError();

        $this->assertUnchanged();
    }

    #[TestWith(['client'])]
    #[TestWith(['admin'])]
    public function test_client_and_admin_have_no_access(string $role): void
    {
        $this->actingAs($role === 'client' ? $this->marija : User::where('role', 'admin')->firstOrFail());

        $this->get(route('review-requests.edit', $this->request))->assertForbidden();
        $this->save($this->withRegistrant(['email' => self::NEW_EMAIL]))->assertForbidden();

        $this->assertUnchanged();
    }

    /**
     * What the form sends when nothing is changed.
     */
    private function formData(): array
    {
        return [
            'parties' => $this->request->requestParties()->get()
                ->mapWithKeys(fn (RequestParty $party) => [$party->id => $party->only(Contact::PARTY_FIELDS)])
                ->all(),
            'name_servers' => array_pad($this->nameServers(), 4, ''),
            'note' => '',
        ];
    }

    private function withRegistrant(array $fields): array
    {
        return array_replace_recursive($this->formData(), ['parties' => [$this->registrant->id => $fields]]);
    }

    private function save(array $data): TestResponse
    {
        return $this->from(route('review-requests.edit', $this->request))
            ->put(route('review-requests.update', $this->request), $data);
    }

    private function nameServers(): array
    {
        return $this->request->requestNameServers()->orderBy('position')->pluck('hostname')->all();
    }

    private function assertUnchanged(): void
    {
        $this->assertSame($this->registrant->getAttributes(), $this->registrant->fresh()->getAttributes());
        $this->assertSame(['ns1.alfapro.rs', 'ns2.alfapro.rs'], $this->nameServers());
        $this->assertSame(1, $this->request->processingLogs()->count());
    }
}
