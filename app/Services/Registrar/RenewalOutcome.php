<?php

namespace App\Services\Registrar;

final readonly class RenewalOutcome
{
    private function __construct(
        public bool $renewed,
        public ?string $failureReason,
    ) {}

    public static function renewed(): self
    {
        return new self(true, null);
    }

    /**
     * @param  string  $reason  Shown to the operator and the client.
     */
    public static function failed(string $reason): self
    {
        return new self(false, $reason);
    }
}
