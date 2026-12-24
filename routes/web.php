<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';


Route::resource('customers', App\Http\Controllers\CustomerController::class);

Route::resource('domain-extensions', App\Http\Controllers\DomainExtensionController::class);

Route::resource('contacts', App\Http\Controllers\ContactController::class);


Route::resource('customers', App\Http\Controllers\CustomerController::class);

Route::resource('domain-extensions', App\Http\Controllers\DomainExtensionController::class);

Route::resource('contacts', App\Http\Controllers\ContactController::class);


Route::resource('customers', App\Http\Controllers\CustomerController::class);

Route::resource('domain-extensions', App\Http\Controllers\DomainExtensionController::class);

Route::resource('contacts', App\Http\Controllers\ContactController::class);
