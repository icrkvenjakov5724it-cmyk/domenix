<?php

namespace Tests\Feature;

use App\Models\DomainExtension;
use App\Models\DomainRequest;
use App\Models\User;
use App\Services\Registrar\AvailabilityResult;
use App\Services\Registrar\RegistrarGateway;
use App\Services\Registrar\UnavailabilityReason;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CheckAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    private const IN_PROGRESS = 'Za ovaj naziv već postoji zahtev u obradi.';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->actingAs(User::where('email', 'marija.petrovic@alfapro.test')->sole());
    }

    /**
     * @return array<string, array{string, string, bool, string}>
     */
    public static function names(): array
    {
        return [
            'available' => ['alfaprodizajn2', 'rs', true, 'Domen alfaprodizajn2.rs je dostupan za registraciju.'],
            'reserved' => ['test', 'rs', false, "Domen test.rs nije dostupan za registraciju.\nNaziv je rezervisan."],
            'reserved for scenario A2' => ['alfa', 'rs', false, "Domen alfa.rs nije dostupan za registraciju.\nNaziv je rezervisan."],
            'registered' => ['alfapro', 'rs', false, "Domen alfapro.rs nije dostupan za registraciju.\nDomen je već registrovan."],
            'registered with another extension' => ['alfapro', 'com', true, 'Domen alfapro.com je dostupan za registraciju.'],
            'deleted from the registry' => ['stari-sajt', 'org', true, 'Domen stari-sajt.org je dostupan za registraciju.'],
            'submitted request' => ['alfaprodizajn', 'rs', false, self::IN_PROGRESS],
            'ready request' => ['kafedunav', 'rs', false, self::IN_PROGRESS],
            'rejected request' => ['alfa-pro', 'co.rs', true, 'Domen alfa-pro.co.rs je dostupan za registraciju.'],
            'failed request' => ['fail-promo', 'net', true, 'Domen fail-promo.net je dostupan za registraciju.'],
        ];
    }

    #[DataProvider('names')]
    public function test_availability(string $label, string $extension, bool $available, string $message): void
    {
        $this->check($label, $extension)
            ->assertOk()
            ->assertExactJson([
                'available' => $available,
                'full_name' => "{$label}.{$extension}",
                'message' => $message,
            ]);
    }

    public function test_forwarded_request_blocks_the_name(): void
    {
        DomainRequest::factory()->create([
            'status' => 'forwarded',
            'domain_label' => 'prosledjen',
            'domain_extension_id' => DomainExtension::where('name', 'rs')->sole()->id,
        ]);

        $this->check('prosledjen', 'rs')->assertJson(['available' => false, 'message' => self::IN_PROGRESS]);
    }

    public function test_label_is_normalized_before_the_check(): void
    {
        $this->check(' AlfaPro ', 'rs')
            ->assertOk()
            ->assertJson(['available' => false, 'full_name' => 'alfapro.rs']);
    }

    public function test_inactive_extension_is_rejected(): void
    {
        $this->check('alfaprodizajn2', 'info')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['domain_extension_id' => 'Izabrana ekstenzija ne postoji ili nije aktivna.']);
    }

    public function test_invalid_or_missing_data_is_rejected(): void
    {
        $this->check('ab--cd', 'rs')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['label' => 'Naziv domena ne sme da ima dve crtice na trećem i četvrtom mestu.']);

        $this->postJson(route('registration-requests.check-availability'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'label' => 'Unesite naziv domena.',
                'domain_extension_id' => 'Izaberite ekstenziju.',
            ]);
    }

    public function test_registrar_can_be_replaced(): void
    {
        $this->mock(RegistrarGateway::class)
            ->shouldReceive('checkAvailability')
            ->once()
            ->andReturn(AvailabilityResult::unavailable(UnavailabilityReason::Registered));

        $this->check('alfaprodizajn2', 'rs')
            ->assertJson([
                'available' => false,
                'message' => "Domen alfaprodizajn2.rs nije dostupan za registraciju.\nDomen je već registrovan.",
            ]);
    }

    public function test_domenix_is_reserved(): void
    {
        $this->check('domenix', 'rs')
            ->assertJson([
                'available' => false,
                'message' => "Domen domenix.rs nije dostupan za registraciju.\nNaziv je rezervisan.",
            ]);
    }

    public function test_only_clients_may_check_availability(): void
    {
        foreach (['milica.markovic@domenix.test', 'admin@domenix.test'] as $email) {
            $this->actingAs(User::where('email', $email)->sole());
            $this->check('alfaprodizajn2', 'rs')->assertForbidden();
        }
    }

    public function test_guest_may_not_check_availability(): void
    {
        auth()->logout();

        $this->check('alfaprodizajn2', 'rs')->assertUnauthorized();
    }

    private function check(string $label, string $extension): TestResponse
    {
        return $this->postJson(route('registration-requests.check-availability'), [
            'label' => $label,
            'domain_extension_id' => DomainExtension::where('name', $extension)->sole()->id,
        ]);
    }
}
