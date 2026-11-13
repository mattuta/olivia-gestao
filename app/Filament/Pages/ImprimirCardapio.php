<?php

namespace App\Filament\Pages;

use App\Domain\Custos\CalculoInvalido;
use App\Filament\Support\SoDono;
use App\Services\PlanejamentoCardapioService;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * Rascunho salvo do cardápio em A4, para revisar no papel (uso interno: mostra custo e CMV).
 */
class ImprimirCardapio extends Page
{
    use SoDono;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Cardápio planejado';

    protected static ?string $slug = 'cardapio/imprimir';

    protected string $view = 'filament.pages.imprimir-cardapio';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('imprimir')
                ->label('Imprimir')
                ->icon(Heroicon::OutlinedPrinter)
                ->alpineClickHandler('window.print()'),
            Action::make('voltar')
                ->label('Voltar ao planejamento')
                ->color('gray')
                ->url(PlanejarCardapio::getUrl()),
        ];
    }

    protected function getViewData(): array
    {
        $servico = app(PlanejamentoCardapioService::class);

        try {
            return ['resultado' => $servico->calcular($servico->estado()), 'erro' => null];
        } catch (CalculoInvalido $erro) {
            return ['resultado' => null, 'erro' => $erro->getMessage()];
        }
    }
}
