<?php

namespace Tests\Feature;

use App\Models\Domain;
use App\Models\DomainExtension;
use App\Models\DomainRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Rules that must behave the same on the web and in the API.
 */
class DomainExtensionRulesTest extends TestCase
{
    use RefreshDatabase;

    private const IN_USE_MESSAGE = 'Ekstenzija je korišćena u zahtevu ili na domenu i ne može da se obriše. Možete je deaktivirati.';

    /**
     * @return array<string, array{class-string}>
     */
    public static function usedBy(): array
    {
        return [
            'domain' => [Domain::class],
            'domain request' => [DomainRequest::class],
        ];
    }

    /**
     * @return array<string, array{string, mixed}>
     */
    public static function invalidValues(): array
    {
        return [
            'description over 255 characters' => ['description', str_repeat('a', 256)],
            'is_active that is not a boolean' => ['is_active', 'abc'],
        ];
    }

    #[DataProvider('usedBy')]
    public function test_web_does_not_delete_extension_in_use(string $model): void
    {
        $extension = DomainExtension::factory()->create();
        $model::factory()->create(['domain_extension_id' => $extension->id]);

        $this->actingAs(User::factory()->operator()->create())
            ->from(route('domain-extensions.show', $extension))
            ->delete(route('domain-extensions.destroy', $extension))
            ->assertRedirect(route('domain-extensions.show', $extension))
            ->assertSessionHasErrors(['extension' => self::IN_USE_MESSAGE]);

        $this->assertModelExists($extension);
    }

    #[DataProvider('usedBy')]
    public function test_api_does_not_delete_extension_in_use(string $model): void
    {
        $extension = DomainExtension::factory()->create();
        $model::factory()->create(['domain_extension_id' => $extension->id]);
        Sanctum::actingAs(User::factory()->operator()->create());

        $this->delete(route('api.domain-extensions.destroy', $extension))
            ->assertConflict()
            ->assertExactJson(['message' => self::IN_USE_MESSAGE]);

        $this->assertModelExists($extension);
    }

    #[DataProvider('invalidValues')]
    public function test_web_rejects_invalid_values(string $field, mixed $value): void
    {
        $extension = DomainExtension::factory()->create();
        $data = ['name' => 'rs', 'is_active' => true, $field => $value];
        $this->actingAs(User::factory()->operator()->create());

        $this->post(route('domain-extensions.store'), $data)->assertSessionHasErrors($field);
        $this->put(route('domain-extensions.update', $extension), $data)->assertSessionHasErrors($field);

        $this->assertDatabaseMissing('domain_extensions', ['name' => 'rs']);
    }

    #[DataProvider('invalidValues')]
    public function test_api_rejects_invalid_values(string $field, mixed $value): void
    {
        $extension = DomainExtension::factory()->create();
        $data = ['name' => 'rs', 'is_active' => true, $field => $value];
        Sanctum::actingAs(User::factory()->operator()->create());

        $this->post(route('api.domain-extensions.store'), $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);
        $this->put(route('api.domain-extensions.update', $extension), $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertDatabaseMissing('domain_extensions', ['name' => 'rs']);
    }
}
