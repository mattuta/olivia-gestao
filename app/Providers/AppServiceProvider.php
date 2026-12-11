<?php

namespace App\Providers;

use App\Models\Insumo;
use App\Models\Preparacao;
use App\Models\Produto;
use App\Models\RegistroAtividade;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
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

        // Registro de ações: entrada, saída e tentativa de login que falhou
        Event::listen(Login::class, fn (Login $evento) => RegistroAtividade::registrar('entrou', "{$evento->user->name} entrou no sistema", userId: $evento->user->getKey()));
        Event::listen(Logout::class, fn (Logout $evento) => $evento->user && RegistroAtividade::registrar('saiu', "{$evento->user->name} saiu do sistema", userId: $evento->user->getKey()));
        Event::listen(Failed::class, fn (Failed $evento) => RegistroAtividade::registrar('falha_login', 'Tentativa de login falhou para “'.($evento->credentials['email'] ?? $evento->credentials['usuario'] ?? '?').'”', userId: $evento->user?->getKey()));

        // Aliases curtos em componentes.dono_type / item_type (iguais aos de TipoItem)
        Relation::morphMap([
            'insumo' => Insumo::class,
            'preparacao' => Preparacao::class,
            'produto' => Produto::class,
        ]);
    }
}
