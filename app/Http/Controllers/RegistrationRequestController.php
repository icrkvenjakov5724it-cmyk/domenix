<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckAvailabilityRequest;
use App\Http\Requests\StoreRegistrationRequest;
use App\Models\DomainExtension;
use App\Models\DomainRequest;
use App\Services\NameAvailability;
use App\Services\RegistrationSubmitter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class RegistrationRequestController extends Controller implements HasMiddleware
{
    /**
     * Apply DomainRequestPolicy before form request validation runs.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware('can:create,'.DomainRequest::class, only: ['store']),
            new Middleware('can:view,domainRequest', only: ['show']),
        ];
    }

    public function checkAvailability(CheckAvailabilityRequest $request, NameAvailability $availability): JsonResponse
    {
        $label = $request->validated('label');
        $extension = DomainExtension::findOrFail($request->validated('domain_extension_id'));
        $fullName = "{$label}.{$extension->name}";
        $problem = $availability->problemWith($label, $extension);

        return response()->json([
            'available' => $problem === null,
            'full_name' => $fullName,
            'message' => $problem ?? "Domen {$fullName} je dostupan za registraciju.",
        ]);
    }

    public function store(StoreRegistrationRequest $request, RegistrationSubmitter $submitter): RedirectResponse
    {
        $domainRequest = $submitter->submit($request->user(), $request->validated());

        return redirect()
            ->route('registration-requests.show', $domainRequest)
            ->with('success', "Zahtev #{$domainRequest->id} je podnet.");
    }

    public function show(DomainRequest $domainRequest): View
    {
        abort_unless($domainRequest->type === 'registration', 404);

        return view('registrationRequest.show', ['domainRequest' => $domainRequest]);
    }
}
