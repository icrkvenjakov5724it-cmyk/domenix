<?php

use App\Http\Controllers\ContactController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DomainController;
use App\Http\Controllers\DomainExtensionController;
use App\Http\Controllers\DomainReviewController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegistrationRequestController;
use App\Http\Controllers\RenewalController;
use App\Http\Controllers\RequestReviewController;
use App\Http\Controllers\UserController;
use App\Models\DomainExtension;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }

    return view('welcome', [
        'extensions' => DomainExtension::where('is_active', true)->orderBy('id')->pluck('name'),
    ]);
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
    Route::resource('users', UserController::class);
});

Route::middleware(['auth', 'role:operator'])->group(function () {
    Route::resource('domain-extensions', DomainExtensionController::class);

    Route::controller(DomainReviewController::class)
        ->prefix('review-domains')
        ->name('review-domains.')
        ->whereNumber('domain')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{domain}', 'show')->name('show');
            Route::post('/{domain}/record-deletion', 'recordDeletion')->name('record-deletion');
        });

    Route::controller(RequestReviewController::class)
        ->prefix('review-requests')
        ->name('review-requests.')
        ->whereNumber('domainRequest')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{domainRequest}', 'show')->name('show');
            Route::get('/{domainRequest}/edit', 'edit')->name('edit');
            Route::put('/{domainRequest}', 'update')->name('update');
            Route::post('/{domainRequest}/mark-ready', 'markReady')->name('mark-ready');
            Route::post('/{domainRequest}/return-to-review', 'returnToReview')->name('return-to-review');
            Route::post('/{domainRequest}/reject', 'reject')->name('reject');
            Route::post('/{domainRequest}/forward', 'forward')->name('forward');
            Route::post('/{domainRequest}/fetch-outcome', 'fetchOutcome')->name('fetch-outcome');
        });
});

Route::middleware(['auth', 'role:client'])->group(function () {
    Route::resource('domains', DomainController::class)->only(['index', 'show']);
    Route::get('/domains/{domain}/renew', [RenewalController::class, 'create'])
        ->whereNumber('domain')
        ->name('domains.renew');
    Route::post('/domains/{domain}/renew', [RenewalController::class, 'store'])
        ->whereNumber('domain')
        ->name('domains.renew.store');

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
