<?php

namespace App\Services\Registrar;

use RuntimeException;
use Throwable;

/**
 * The registrar could not be asked; the message says why, for the operator.
 */
class RegistrarUnavailable extends RuntimeException
{
    public static function because(Throwable $error): self
    {
        return new self($error->getMessage() ?: class_basename($error), previous: $error);
    }
}
