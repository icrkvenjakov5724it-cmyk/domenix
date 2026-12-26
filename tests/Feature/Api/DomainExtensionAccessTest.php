<?php

namespace Tests\Feature\Api;

use App\Models\DomainExtension;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Uses real tokens and no Accept header, so that authentication and
 * JSON error responses are checked the way an API client sees them.
 */
class DomainExtensionAccessTest extends TestCase
{
    use RefreshDatabase;

    private const DATA = ['name' => 'rs', 'is_active' => true];

    public function test_collection_and_single_extension_are_public(): void
    {
        $extension = DomainExtension::factory()->create();

        $this->get(route('api.domain-extensions.index'))->assertOk();
        $this->get(route('api.domain-extensions.show', $extension))->assertOk();
    }

    public function test_changes_without_token_are_unauthorized(): void
    {
        $extension = DomainExtension::factory()->create();

        $this->post(route('api.domain-extensions.store'), self::DATA)
            ->assertUnauthorized()
            ->assertJsonStructure(['message']);
        $this->put(route('api.domain-extensions.update', $extension), self::DATA)->assertUnauthorized();
        $this->delete(route('api.domain-extensions.destroy', $extension))->assertUnauthorized();

        $this->assertDatabaseCount('domain_extensions', 1);
    }

    public function test_client_cannot_create_extension(): void
    {
        $this->withUserToken(User::factory()->create())
            ->post(route('api.domain-extensions.store'), self::DATA)
            ->assertForbidden()
            ->assertJsonStructure(['message']);

        $this->assertDatabaseCount('domain_extensions', 0);
    }

    public function test_inactive_operator_cannot_create_extension(): void
    {
        $this->withUserToken(User::factory()->operator()->inactive()->create())
            ->post(route('api.domain-extensions.store'), self::DATA)
            ->assertForbidden()
            ->assertJsonStructure(['message']);

        $this->assertDatabaseCount('domain_extensions', 0);
    }

    public function test_operator_can_create_update_and_delete_extension(): void
    {
        $this->withUserToken(User::factory()->operator()->create());

        $this->post(route('api.domain-extensions.store'), self::DATA)->assertCreated();
        $extension = DomainExtension::sole();

        $this->put(route('api.domain-extensions.update', $extension), ['name' => 'co.rs', 'is_active' => false])
            ->assertOk();
        $this->assertSame('co.rs', $extension->refresh()->name);

        $this->delete(route('api.domain-extensions.destroy', $extension))->assertNoContent();
        $this->assertModelMissing($extension);
    }

    private function withUserToken(User $user): static
    {
        return $this->withToken($user->createToken('test')->plainTextToken);
    }
}
