<?php

namespace Tests\Feature\Http\Controllers;

use App\Http\Controllers\DomainExtensionController;
use App\Http\Requests\DomainExtensionStoreRequest;
use App\Http\Requests\DomainExtensionUpdateRequest;
use App\Models\DomainExtension;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use JMac\Testing\Traits\AdditionalAssertions;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * @see DomainExtensionController
 */
final class DomainExtensionControllerTest extends TestCase
{
    use AdditionalAssertions, RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->operator()->create());
    }

    #[Test]
    public function index_displays_view(): void
    {
        $domainExtensions = DomainExtension::factory()->count(3)->create();

        $response = $this->get(route('domain-extensions.index'));

        $response->assertOk();
        $response->assertViewIs('domainExtension.index');
        $this->assertEqualsCanonicalizing(
            $domainExtensions->modelKeys(),
            $response->viewData('domainExtensions')->modelKeys(),
        );
    }

    #[Test]
    public function create_displays_view(): void
    {
        $response = $this->get(route('domain-extensions.create'));

        $response->assertOk();
        $response->assertViewIs('domainExtension.create');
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
    public function store_saves_and_redirects(): void
    {
        $name = fake()->unique()->lexify('?????');
        $is_active = fake()->boolean();

        $response = $this->post(route('domain-extensions.store'), [
            'name' => $name,
            'is_active' => $is_active,
        ]);

        $domainExtensions = DomainExtension::query()
            ->where('name', $name)
            ->where('is_active', $is_active)
            ->get();
        $this->assertCount(1, $domainExtensions);
        $domainExtension = $domainExtensions->first();

        $response->assertRedirect(route('domain-extensions.index'));
        $response->assertSessionHas('domainExtension.id', $domainExtension->id);
    }

    #[Test]
    public function show_displays_view(): void
    {
        $domainExtension = DomainExtension::factory()->create();

        $response = $this->get(route('domain-extensions.show', $domainExtension));

        $response->assertOk();
        $response->assertViewIs('domainExtension.show');
        $response->assertViewHas('domainExtension', $domainExtension);
    }

    #[Test]
    public function edit_displays_view(): void
    {
        $domainExtension = DomainExtension::factory()->create();

        $response = $this->get(route('domain-extensions.edit', $domainExtension));

        $response->assertOk();
        $response->assertViewIs('domainExtension.edit');
        $response->assertViewHas('domainExtension', $domainExtension);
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
    public function update_redirects(): void
    {
        $domainExtension = DomainExtension::factory()->create();
        $name = fake()->unique()->lexify('?????');
        $is_active = fake()->boolean();

        $response = $this->put(route('domain-extensions.update', $domainExtension), [
            'name' => $name,
            'is_active' => $is_active,
        ]);

        $domainExtension->refresh();

        $response->assertRedirect(route('domain-extensions.index'));
        $response->assertSessionHas('domainExtension.id', $domainExtension->id);

        $this->assertEquals($name, $domainExtension->name);
        $this->assertEquals($is_active, $domainExtension->is_active);
    }

    #[Test]
    public function update_allows_keeping_the_same_name(): void
    {
        $domainExtension = DomainExtension::factory()->create([
            'name' => 'rs',
            'description' => 'Stari opis',
            'is_active' => true,
        ]);

        $response = $this->put(route('domain-extensions.update', $domainExtension), [
            'name' => 'rs',
            'description' => 'Novi opis',
            'is_active' => false,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('domain-extensions.index'));

        $domainExtension->refresh();
        $this->assertSame('rs', $domainExtension->name);
        $this->assertSame('Novi opis', $domainExtension->description);
        $this->assertFalse($domainExtension->is_active);
    }

    #[Test]
    public function update_rejects_the_name_of_another_extension(): void
    {
        DomainExtension::factory()->create(['name' => 'com']);
        $domainExtension = DomainExtension::factory()->create(['name' => 'rs']);

        $response = $this->put(route('domain-extensions.update', $domainExtension), [
            'name' => 'com',
            'is_active' => true,
        ]);

        $response->assertSessionHasErrors('name');
        $this->assertSame('rs', $domainExtension->refresh()->name);
    }

    #[Test]
    public function destroy_deletes_and_redirects(): void
    {
        $domainExtension = DomainExtension::factory()->create();

        $response = $this->delete(route('domain-extensions.destroy', $domainExtension));

        $response->assertRedirect(route('domain-extensions.index'));

        $this->assertModelMissing($domainExtension);
    }
}
