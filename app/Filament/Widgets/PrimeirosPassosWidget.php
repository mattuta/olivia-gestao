<?php

namespace App\Filament\Widgets;

use App\Services\BackupService;
use App\Services\DadosExemploService;
use App\Services\PrimeirosPassosService;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Widgets\Widget;

/**
 * Lista do que falta para começar a usar o sistema; some do Início quando tudo estiver feito.
 */
class PrimeirosPassosWidget extends Widget implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    protected string $view = 'filament.widgets.primeiros-passos';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 0;

    public static function canView(): bool
    {
        return (auth()->user()?->ehDono() ?? false) && ! app(PrimeirosPassosService::class)->concluido();
    }

    public function removerExemploAction(): Action
    {
        return Action::make('removerExemplo')
            ->label('Remover')
            ->size('sm')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Remover os dados de exemplo?')
            ->modalDescription(fn () => $this->descricaoExemplo())
            ->action(function (DadosExemploService $exemplo, BackupService $backups) {
                $backups->fazer();
                $removidos = $exemplo->remover();

                Notification::make()->success()
                    ->title('Dados de exemplo removidos')
                    ->body("{$removidos['contas']} conta(s), {$removidos['equipamentos']} equipamento(s), {$removidos['meios']} meio(s) de pagamento e {$removidos['configuracoes']} configuração(ões). Backup feito antes.")
                    ->send();
            });
    }

    private function descricaoExemplo(): string
    {
        $encontrados = app(DadosExemploService::class)->encontrar();

        return collect([
            ...array_map(fn ($conta) => "conta {$conta->nome}", $encontrados['contas']),
            ...array_map(fn ($equipamento) => $equipamento->nome, $encontrados['equipamentos']),
            ...array_map(fn ($meio) => "meio {$meio->nome}", $encontrados['meios']),
            ...array_map(fn ($chave) => "configuração {$chave}", $encontrados['configuracoes']),
        ])->join(', ').'. O que já foi usado (conta paga, meio com fechamento) fica. Um backup é feito antes.';
    }

    protected function getViewData(): array
    {
        $itens = app(PrimeirosPassosService::class)->itens();

        return [
            'itens' => $itens,
            'feitos' => count(array_filter(array_column($itens, 'feito'))),
        ];
    }
}
