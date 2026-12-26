<?php

use App\Http\Controllers\Api\DomainExtensionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::name('api.')->group(function () {
    Route::apiResource('domain-extensions', DomainExtensionController::class)
        ->only(['index', 'show']);

    Route::middleware(['auth:sanctum', 'role:operator'])->group(function () {
        Route::apiResource('domain-extensions', DomainExtensionController::class)
            ->only(['store', 'update', 'destroy']);
    });
});
