<?php

namespace App\Services;

use App\Models\Domain;
use Carbon\CarbonInterface;

/**
 * The rules of renewal: which domains can be renewed, for how long and until when.
 */
class RenewalCalculator
{
    public const MIN_YEARS = 1;

    public const MAX_YEARS = 10;

    public const INVALID_YEARS = 'Period produženja mora da bude ceo broj od 1 do 10 godina.';

    /**
     * Always counted from the current expiry, also in the grace period.
     */
    public function newExpiry(CarbonInterface $expiresAt, int $years): CarbonInterface
    {
        return $expiresAt->copy()->addYearsNoOverflow($years);
    }

    /**
     * The end of the last day on which a renewed domain may expire.
     */
    public function latestExpiry(): CarbonInterface
    {
        return now()->addYearsNoOverflow(self::MAX_YEARS)->endOfDay();
    }

    /**
     * Why the domain cannot be renewed for the given period, or null when it can.
     */
    public function problemWithYears(CarbonInterface $expiresAt, int $years): ?string
    {
        if ($years < self::MIN_YEARS || $years > self::MAX_YEARS) {
            return self::INVALID_YEARS;
        }

        $latest = $this->latestExpiry();

        return $this->newExpiry($expiresAt, $years) > $latest
            ? "Novi datum isteka ne sme biti više od 10 godina od danas (najkasnije {$latest->format('d.m.Y.')})."
            : null;
    }

    /**
     * Why the domain cannot be renewed at all, or null when it can.
     */
    public function problemWithDomain(Domain $domain): ?string
    {
        return match (true) {
            $domain->status() === 'deleted' => 'Domen je obrisan i ne može da se produži.',
            $domain->status() === 'pending_deletion' => 'Domen čeka brisanje i ne može da se produži.',
            $domain->hasOpenRenewal() => 'Za domen već postoji otvoren zahtev za produženje.',
            // When even the shortest period is too long, there is nothing to choose.
            default => $this->problemWithYears($domain->expires_at, self::MIN_YEARS),
        };
    }
}
