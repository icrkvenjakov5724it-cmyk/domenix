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

    private const NAME_FORMAT_MESSAGE = 'Naziv ekstenzije sme da sadrži samo mala slova, cifre i crticu, a delovi se odvajaju tačkom (npr. rs ili co.rs).';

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

    /**
     * @return array<string, array{string}>
     */
    public static function normalizedNames(): array
    {
        return [
            'leading dot and uppercase' => ['.RS'],
            'surrounding spaces' => [' .rs '],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidNames(): array
    {
        return [
            'inner space' => ['r s'],
            'leading hyphen' => ['-rs'],
            'trailing hyphen' => ['rs-'],
            'hyphen at the end of a part' => ['co-.rs'],
            'empty part' => ['co..rs'],
            'two leading dots' => ['..rs'],
            'trailing dot' => ['rs.'],
            'letter outside a-z' => ['čačak'],
        ];
    }

    #[DataProvider('normalizedNames')]
    public function test_web_normalizes_the_name(string $name): void
    {
        $this->actingAs(User::factory()->operator()->create());

        $this->post(route('domain-extensions.store'), ['name' => $name, 'is_active' => true])
            ->assertSessionHasNoErrors();
        $extension = DomainExtension::sole();
        $this->assertSame('rs', $extension->name);

        $this->put(route('domain-extensions.update', $extension), ['name' => '.CO.RS', 'is_active' => true])
            ->assertSessionHasNoErrors();
        $this->assertSame('co.rs', $extension->refresh()->name);
    }

    #[DataProvider('normalizedNames')]
    public function test_api_normalizes_the_name(string $name): void
    {
        Sanctum::actingAs(User::factory()->operator()->create());

        $this->post(route('api.domain-extensions.store'), ['name' => $name, 'is_active' => true])
            ->assertCreated()
            ->assertJsonPath('data.name', 'rs');
        $extension = DomainExtension::sole();

        $this->put(route('api.domain-extensions.update', $extension), ['name' => '.CO.RS', 'is_active' => true])
            ->assertOk()
            ->assertJsonPath('data.name', 'co.rs');
    }

    public function test_web_rejects_taken_name_with_leading_dot(): void
    {
        DomainExtension::factory()->create(['name' => 'rs']);
        $other = DomainExtension::factory()->create(['name' => 'com']);
        $data = ['name' => '.rs', 'is_active' => true];
        $errors = ['name' => 'Ekstenzija sa tim nazivom već postoji.'];
        $this->actingAs(User::factory()->operator()->create());

        $this->post(route('domain-extensions.store'), $data)->assertSessionHasErrors($errors);
        $this->put(route('domain-extensions.update', $other), $data)->assertSessionHasErrors($errors);

        $this->assertDatabaseCount('domain_extensions', 2);
    }

    public function test_api_rejects_taken_name_with_leading_dot(): void
    {
        DomainExtension::factory()->create(['name' => 'rs']);
        $other = DomainExtension::factory()->create(['name' => 'com']);
        $data = ['name' => '.rs', 'is_active' => true];
        $errors = ['name' => __('validation.unique', ['attribute' => 'name'])];
        Sanctum::actingAs(User::factory()->operator()->create());

        $this->post(route('api.domain-extensions.store'), $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($errors);
        $this->put(route('api.domain-extensions.update', $other), $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($errors);

        $this->assertDatabaseCount('domain_extensions', 2);
    }

    #[DataProvider('invalidNames')]
    public function test_web_rejects_invalid_name_format(string $name): void
    {
        $extension = DomainExtension::factory()->create(['name' => 'com']);
        $data = ['name' => $name, 'is_active' => true];
        $this->actingAs(User::factory()->operator()->create());

        $this->post(route('domain-extensions.store'), $data)->assertSessionHasErrors(['name' => self::NAME_FORMAT_MESSAGE]);
        $this->put(route('domain-extensions.update', $extension), $data)->assertSessionHasErrors(['name' => self::NAME_FORMAT_MESSAGE]);

        $this->assertSame(['com'], DomainExtension::pluck('name')->all());
    }

    #[DataProvider('invalidNames')]
    public function test_api_rejects_invalid_name_format(string $name): void
    {
        $extension = DomainExtension::factory()->create(['name' => 'com']);
        $data = ['name' => $name, 'is_active' => true];
        Sanctum::actingAs(User::factory()->operator()->create());

        $this->post(route('api.domain-extensions.store'), $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name' => self::NAME_FORMAT_MESSAGE]);
        $this->put(route('api.domain-extensions.update', $extension), $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name' => self::NAME_FORMAT_MESSAGE]);

        $this->assertSame(['com'], DomainExtension::pluck('name')->all());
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
