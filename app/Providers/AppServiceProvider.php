<?php

namespace App\Providers;

use App\Services\Registrar\RegistrarGateway;
use App\Services\Registrar\SimulatedRegistrar;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(RegistrarGateway::class, SimulatedRegistrar::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
