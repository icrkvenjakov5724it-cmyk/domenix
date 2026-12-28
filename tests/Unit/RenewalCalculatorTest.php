<?php

namespace Tests\Unit;

use App\Models\Domain;
use App\Services\RenewalCalculator;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class RenewalCalculatorTest extends TestCase
{
    private const TOO_LONG = 'Novi datum isteka ne sme biti više od 10 godina od danas (najkasnije 10.06.2036.).';

    private RenewalCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-10 15:00:00');
        $this->calculator = new RenewalCalculator;
    }

    #[TestWith(['2026-12-01 09:30:00', 1, '2027-12-01 09:30:00', 'active'])]
    #[TestWith(['2026-05-31 09:30:00', 2, '2028-05-31 09:30:00', 'grace'])]
    #[TestWith(['2028-02-29 09:30:00', 1, '2029-02-28 09:30:00', 'active'])]
    public function test_new_expiry_is_counted_from_the_current_one(string $expiresAt, int $years, string $expected, string $status): void
    {
        $domain = new Domain(['expires_at' => $expiresAt]);

        $this->assertSame($status, $domain->status());
        $this->assertSame($expected, $this->calculator->newExpiry($domain->expires_at, $years)->toDateTimeString());
        // The calculation does not move the current date.
        $this->assertSame($expiresAt, $domain->expires_at->toDateTimeString());
    }

    #[TestWith(['2035-06-10 00:00:00', 1, null])]
    #[TestWith(['2035-06-10 23:59:59', 1, null])]
    #[TestWith(['2035-06-11 00:00:00', 1, self::TOO_LONG])]
    #[TestWith(['2026-06-10 15:00:00', 10, null])]
    #[TestWith(['2026-06-11 00:00:00', 10, self::TOO_LONG])]
    #[TestWith(['2026-06-11 00:00:00', 9, null])]
    public function test_new_expiry_may_be_at_most_ten_years_from_today(string $expiresAt, int $years, ?string $problem): void
    {
        $this->assertSame($problem, $this->calculator->problemWithYears(Carbon::parse($expiresAt), $years));
    }

    #[TestWith([0, false])]
    #[TestWith([1, true])]
    #[TestWith([10, true])]
    #[TestWith([11, false])]
    public function test_period_is_from_one_to_ten_years(int $years, bool $allowed): void
    {
        $this->assertSame(
            $allowed ? null : RenewalCalculator::INVALID_YEARS,
            $this->calculator->problemWithYears(Carbon::parse('2026-06-01'), $years),
        );
    }
}
