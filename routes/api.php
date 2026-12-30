<?php

use App\Http\Controllers\Api\DomainExtensionController;
use Illuminate\Support\Facades\Route;

Route::name('api.')->group(function () {
    Route::apiResource('domain-extensions', DomainExtensionController::class)
        ->only(['index', 'show']);
    Route::get('domain-extensions-count', [DomainExtensionController::class, 'count'])
        ->name('domain-extensions.count');

    Route::middleware(['auth:sanctum', 'role:operator'])->group(function () {
        Route::apiResource('domain-extensions', DomainExtensionController::class)
            ->only(['store', 'update', 'destroy']);
    });
});
