<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckAvailabilityRequest;
use App\Models\DomainExtension;
use App\Models\DomainRequest;
use App\Services\Registrar\RegistrarGateway;
use App\Services\Registrar\UnavailabilityReason;
use Illuminate\Http\JsonResponse;

class RegistrationRequestController extends Controller
{
    public function checkAvailability(CheckAvailabilityRequest $request, RegistrarGateway $registrar): JsonResponse
    {
        $label = $request->validated('label');
        $extension = DomainExtension::findOrFail($request->validated('domain_extension_id'));

        if (DomainRequest::inProgressFor($label, $extension)->exists()) {
            $available = false;
            $message = 'Za ovaj naziv već postoji zahtev u obradi.';
        } else {
            $result = $registrar->checkAvailability($label, $extension);
            $available = $result->available;
            $message = match ($result->reason) {
                null => 'Naziv je dostupan.',
                UnavailabilityReason::Reserved => 'Naziv nije dostupan: rezervisan je.',
                UnavailabilityReason::Registered => 'Naziv nije dostupan: domen je već registrovan.',
            };
        }

        return response()->json([
            'available' => $available,
            'full_name' => "{$label}.{$extension->name}",
            'message' => $message,
        ]);
    }
}
