<?php

namespace App\Services\Registrar;

final readonly class AvailabilityResult
{
    private function __construct(
        public bool $available,
        public ?UnavailabilityReason $reason,
    ) {}

    public static function available(): self
    {
        return new self(true, null);
    }

    public static function unavailable(UnavailabilityReason $reason): self
    {
        return new self(false, $reason);
    }
}
