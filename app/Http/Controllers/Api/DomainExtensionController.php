<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\DomainExtensionStoreRequest;
use App\Http\Requests\Api\DomainExtensionUpdateRequest;
use App\Http\Resources\Api\DomainExtensionCollection;
use App\Http\Resources\Api\DomainExtensionResource;
use App\Models\DomainExtension;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DomainExtensionController extends Controller
{
    public function index(Request $request): DomainExtensionCollection
    {
        $domainExtensions = DomainExtension::all();

        return new DomainExtensionCollection($domainExtensions);
    }

    public function store(DomainExtensionStoreRequest $request): DomainExtensionResource
    {
        $domainExtension = DomainExtension::create($request->validated());

        return new DomainExtensionResource($domainExtension);
    }

    public function show(Request $request, DomainExtension $domainExtension): DomainExtensionResource
    {
        return new DomainExtensionResource($domainExtension);
    }

    public function update(DomainExtensionUpdateRequest $request, DomainExtension $domainExtension): DomainExtensionResource
    {
        $domainExtension->update($request->validated());

        return new DomainExtensionResource($domainExtension);
    }

    public function destroy(Request $request, DomainExtension $domainExtension): JsonResponse|Response
    {
        if ($domainExtension->isInUse()) {
            return response()->json([
                'message' => 'Ekstenzija je korišćena u zahtevu ili na domenu i ne može da se obriše. Možete je deaktivirati.',
            ], Response::HTTP_CONFLICT);
        }

        $domainExtension->delete();

        return response()->noContent();
    }
}
