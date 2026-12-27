<?php

namespace Tests\Unit;

use App\Models\DomainRequest;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class StatusLabelTest extends TestCase
{
    #[TestWith(['registration', 'submitted', 'Podnet'])]
    #[TestWith(['registration', 'ready', 'Spreman za prosleđivanje'])]
    #[TestWith(['registration', 'forwarded', 'Prosleđen'])]
    #[TestWith(['registration', 'registered', 'Registrovan'])]
    #[TestWith(['registration', 'rejected', 'Odbijen'])]
    #[TestWith(['registration', 'failed', 'Registracija neuspešna'])]
    #[TestWith(['renewal', 'renewed', 'Produžen'])]
    #[TestWith(['renewal', 'failed', 'Produženje neuspešno'])]
    public function test_status_label(string $type, string $status, string $label): void
    {
        $this->assertSame($label, (new DomainRequest(['type' => $type, 'status' => $status]))->statusLabel());
    }
}
