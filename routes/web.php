<?php

use App\Http\Controllers\ContactController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DomainExtensionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegistrationRequestController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route(Auth::check() ? 'dashboard' : 'login');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

require __DIR__.'/auth.php';

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::resource('customers', CustomerController::class);
});

Route::middleware(['auth', 'role:operator'])->group(function () {
    Route::resource('domain-extensions', DomainExtensionController::class);
});

Route::middleware(['auth', 'role:client'])->group(function () {
    Route::post('/registration-requests/check-availability', [RegistrationRequestController::class, 'checkAvailability'])
        ->name('registration-requests.check-availability');
    Route::get('/registration-requests', [RegistrationRequestController::class, 'index'])
        ->name('registration-requests.index');
    Route::get('/registration-requests/create', [RegistrationRequestController::class, 'create'])
        ->name('registration-requests.create');
    Route::post('/registration-requests', [RegistrationRequestController::class, 'store'])
        ->name('registration-requests.store');
    Route::get('/registration-requests/{domainRequest}', [RegistrationRequestController::class, 'show'])
        ->whereNumber('domainRequest')
        ->name('registration-requests.show');
});

Route::middleware(['auth', 'role:client,operator'])->group(function () {
    Route::resource('contacts', ContactController::class);
});
