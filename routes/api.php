<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


Route::apiResource('domain-extensions', App\Http\Controllers\Api\DomainExtensionController::class);


Route::apiResource('domain-extensions', App\Http\Controllers\Api\DomainExtensionController::class);


Route::apiResource('domain-extensions', App\Http\Controllers\Api\DomainExtensionController::class);
