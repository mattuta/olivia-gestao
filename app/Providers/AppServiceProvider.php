<?php

namespace App\Providers;

use App\Models\Insumo;
use App\Models\Preparacao;
use App\Models\Produto;
use Illuminate\Database\Eloquent\Relations\Relation;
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

        // Aliases curtos em componentes.dono_type / item_type (iguais aos de TipoItem)
        Relation::morphMap([
            'insumo' => Insumo::class,
            'preparacao' => Preparacao::class,
            'produto' => Produto::class,
        ]);
    }
}
