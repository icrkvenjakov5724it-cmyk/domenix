<?php

namespace Tests\Feature;

use App\Models\Domain;
use App\Models\DomainRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserRelationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_domain_request_returns_the_user_who_submitted_it(): void
    {
        $user = User::factory()->create();
        $domainRequest = DomainRequest::factory()->create([
            'submitted_by' => $user->id,
            'domain_id' => null,
        ]);

        $this->assertTrue($user->is($domainRequest->submittedBy));
    }

    public function test_domain_returns_the_user_who_deleted_it_from_registry(): void
    {
        $user = User::factory()->operator()->create();
        $domain = Domain::factory()->create([
            'registration_request_id' => DomainRequest::factory()->create(['domain_id' => null])->id,
            'deleted_from_registry_by' => $user->id,
        ]);

        $this->assertTrue($user->is($domain->deletedFromRegistryBy));
    }
}
