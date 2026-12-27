<?php

namespace App\Services\Registrar;

enum UnavailabilityReason: string
{
    case Reserved = 'reserved';
    case Registered = 'registered';
}
