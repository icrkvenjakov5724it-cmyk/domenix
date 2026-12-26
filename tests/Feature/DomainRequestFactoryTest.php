<?php

namespace Tests\Feature;

use App\Models\Domain;
use App\Models\DomainRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DomainRequestFactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_state_is_a_registration_without_a_domain(): void
    {
        $domainRequest = DomainRequest::factory()->create()->fresh();

        $this->assertSame('registration', $domainRequest->type);
        $this->assertNull($domainRequest->domain_id);
    }

    public function test_renewal_state_has_an_existing_domain(): void
    {
        $domainRequest = DomainRequest::factory()->renewal()->create()->fresh();

        $this->assertSame('renewal', $domainRequest->type);
        $this->assertNotNull(Domain::find($domainRequest->domain_id));
    }
}
