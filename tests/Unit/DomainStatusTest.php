<?php

namespace Tests\Unit;

use App\Models\Domain;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class DomainStatusTest extends TestCase
{
    private const EXPIRES_AT = '2026-06-10 12:00:00';

    #[TestWith(['2026-06-10 11:59:59', 'active', 'Aktivan'])]
    #[TestWith(['2026-06-10 12:00:00', 'grace', 'Istekao, grace period'])]
    #[TestWith(['2026-07-10 11:59:59', 'grace', 'Istekao, grace period'])]
    #[TestWith(['2026-07-10 12:00:00', 'pending_deletion', 'Čeka brisanje'])]
    public function test_status_depends_on_the_expiry(string $now, string $status, string $label): void
    {
        $this->travelTo($now);
        $domain = new Domain(['expires_at' => self::EXPIRES_AT]);

        $this->assertSame($status, $domain->status());
        $this->assertSame($label, $domain->statusLabel());
        // Asking for the status does not move the date.
        $this->assertSame(self::EXPIRES_AT, $domain->expires_at->toDateTimeString());
    }

    #[TestWith(['2026-01-01 00:00:00'])]
    #[TestWith(['2026-06-20 00:00:00'])]
    #[TestWith(['2027-01-01 00:00:00'])]
    public function test_deleted_domain_is_deleted_whatever_the_dates(string $now): void
    {
        $this->travelTo($now);

        $domain = new Domain(['expires_at' => self::EXPIRES_AT, 'deleted_from_registry_at' => '2026-01-01 00:00:00']);

        $this->assertSame('deleted', $domain->status());
    }

    public function test_grace_period_is_configurable(): void
    {
        config(['domenix.grace_days' => 5]);
        $this->travelTo('2026-06-15 12:00:00');

        $this->assertSame('pending_deletion', (new Domain(['expires_at' => self::EXPIRES_AT]))->status());
    }
}
