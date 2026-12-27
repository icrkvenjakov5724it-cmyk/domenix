<?php

namespace Tests\Feature\Http\Controllers\Api;

use App\Http\Controllers\Api\DomainExtensionController;
use App\Http\Requests\Api\DomainExtensionStoreRequest;
use App\Http\Requests\Api\DomainExtensionUpdateRequest;
use App\Models\DomainExtension;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use JMac\Testing\Traits\AdditionalAssertions;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * @see DomainExtensionController
 */
final class DomainExtensionControllerTest extends TestCase
{
    use AdditionalAssertions, RefreshDatabase, WithFaker;

    #[Test]
    public function index_behaves_as_expected(): void
    {
        $domainExtensions = DomainExtension::factory()->count(3)->create();

        $response = $this->get(route('api.domain-extensions.index'));

        $response->assertOk();
        $response->assertJsonStructure([]);
    }

    #[Test]
    public function store_uses_form_request_validation(): void
    {
        $this->assertActionUsesFormRequest(
            DomainExtensionController::class,
            'store',
            DomainExtensionStoreRequest::class
        );
    }

    #[Test]
    public function store_saves(): void
    {
        Sanctum::actingAs(User::factory()->operator()->create());

        $name = fake()->unique()->lexify('?????');
        $is_active = fake()->boolean();

        $response = $this->post(route('api.domain-extensions.store'), [
            'name' => $name,
            'is_active' => $is_active,
        ]);

        $domainExtensions = DomainExtension::query()
            ->where('name', $name)
            ->where('is_active', $is_active)
            ->get();
        $this->assertCount(1, $domainExtensions);
        $domainExtension = $domainExtensions->first();

        $response->assertCreated();
        $response->assertJsonStructure([]);
    }

    #[Test]
    public function show_behaves_as_expected(): void
    {
        $domainExtension = DomainExtension::factory()->create();

        $response = $this->get(route('api.domain-extensions.show', $domainExtension));

        $response->assertOk();
        $response->assertJsonStructure([]);
    }

    #[Test]
    public function update_uses_form_request_validation(): void
    {
        $this->assertActionUsesFormRequest(
            DomainExtensionController::class,
            'update',
            DomainExtensionUpdateRequest::class
        );
    }

    #[Test]
    public function update_behaves_as_expected(): void
    {
        Sanctum::actingAs(User::factory()->operator()->create());

        $domainExtension = DomainExtension::factory()->create();
        $name = fake()->unique()->lexify('?????');
        $is_active = fake()->boolean();

        $response = $this->put(route('api.domain-extensions.update', $domainExtension), [
            'name' => $name,
            'is_active' => $is_active,
        ]);

        $domainExtension->refresh();

        $response->assertOk();
        $response->assertJsonStructure([]);

        $this->assertEquals($name, $domainExtension->name);
        $this->assertEquals($is_active, $domainExtension->is_active);
    }

    #[Test]
    public function update_allows_keeping_the_same_name(): void
    {
        Sanctum::actingAs(User::factory()->operator()->create());

        $domainExtension = DomainExtension::factory()->create([
            'name' => 'rs',
            'description' => 'Stari opis',
            'is_active' => true,
        ]);

        $response = $this->put(route('api.domain-extensions.update', $domainExtension), [
            'name' => 'rs',
            'description' => 'Novi opis',
            'is_active' => false,
        ]);

        $response->assertOk();

        $domainExtension->refresh();
        $this->assertSame('rs', $domainExtension->name);
        $this->assertSame('Novi opis', $domainExtension->description);
        $this->assertFalse($domainExtension->is_active);
    }

    #[Test]
    public function update_rejects_the_name_of_another_extension(): void
    {
        Sanctum::actingAs(User::factory()->operator()->create());

        DomainExtension::factory()->create(['name' => 'com']);
        $domainExtension = DomainExtension::factory()->create(['name' => 'rs']);

        $response = $this->put(route('api.domain-extensions.update', $domainExtension), [
            'name' => 'com',
            'is_active' => true,
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('name');
        $this->assertSame('rs', $domainExtension->refresh()->name);
    }

    #[Test]
    public function destroy_deletes_and_responds_with(): void
    {
        Sanctum::actingAs(User::factory()->operator()->create());

        $domainExtension = DomainExtension::factory()->create();

        $response = $this->delete(route('api.domain-extensions.destroy', $domainExtension));

        $response->assertNoContent();

        $this->assertModelMissing($domainExtension);
    }
}
