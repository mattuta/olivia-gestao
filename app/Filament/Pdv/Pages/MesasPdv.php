<?php

namespace App\Filament\Pdv\Pages;

use App\Domain\Vendas\VendaInvalida;
use App\Filament\Support\SoComPdv;
use App\Models\Caixa;
use App\Services\MesaService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * Mapa das mesas abertas. A mesa não tem cadastro: existe enquanto a conta dela está aberta.
 */
class MesasPdv extends Page
{
    use SoComPdv;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?string $navigationLabel = 'Mesas';

    protected static ?string $title = 'Mesas';

    protected static ?string $slug = 'mesas';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.mesas-pdv';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('abrirMesa')
                ->label('Abrir mesa')
                ->icon(Heroicon::OutlinedPlus)
                ->visible(fn () => Caixa::aberto() !== null)
                ->modalWidth('sm')
                ->schema([
                    TextInput::make('mesa')
                        ->label('Número da mesa')
                        ->placeholder('ex.: 7 ou Varanda 2')
                        ->required()
                        ->maxLength(30)
                        ->autofocus(),
                ])
                ->modalSubmitActionLabel('Abrir')
                ->action(function (array $data, Action $action, MesaService $mesas) {
                    try {
                        $conta = $mesas->abrir(Caixa::aberto() ?? throw VendaInvalida::semCaixaAberto(), $data['mesa']);
                    } catch (VendaInvalida $erro) {
                        Notification::make()->danger()->title($erro->getMessage())->send();
                        $action->halt();

                        return;
                    }

                    $this->redirect(ContaMesaPdv::urlDa($conta));
                }),
        ];
    }

    protected function getViewData(): array
    {
        return [
            'caixa' => Caixa::aberto(),
            'contas' => app(MesaService::class)->abertas(),
        ];
    }
}
