<?php

namespace App\Providers;

use Illuminate\Support\Number;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // money()/numeric() do Filament usam o Number do Laravel: R$ com vírgula decimal
        Number::useLocale('pt_BR');
        Number::useCurrency('BRL');
    }
}
