<?php

namespace App\Filament\Pages;

use App\Models\CompraItem;
use App\Services\ValidadeService;
use App\Support\Formato;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use LogicException;
use UnitEnum;

/**
 * Compras com validade que ainda têm saldo (o mais antigo sai primeiro), com os avisos de vencimento.
 * Dono e colaborador: sem custos na tela.
 */
class Validades extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Estoque';

    protected static ?string $navigationLabel = 'Validades';

    protected static ?string $title = 'Validades';

    protected static ?string $slug = 'estoque/validades';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.validades';

    public static function getNavigationBadge(): ?string
    {
        $avisos = count(app(ValidadeService::class)->avisos());

        return $avisos > 0 ? (string) $avisos : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    protected function getViewData(): array
    {
        return [
            'linhas' => app(ValidadeService::class)->lotes(),
            'diasAviso' => ValidadeService::diasAviso(),
        ];
    }

    public function acabouAction(): Action
    {
        return Action::make('acabou')
            ->label('Já acabou')
            ->icon(Heroicon::OutlinedCheck)
            ->color('gray')
            ->size('sm')
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments) => 'Já acabou: '.$this->nome($arguments))
            ->modalDescription('Sai da lista e dos avisos. O estoque não muda (use quando o que sobrou já foi usado).')
            ->modalSubmitActionLabel('Já acabou')
            ->action(function (array $arguments) {
                app(ValidadeService::class)->encerrar($this->item($arguments));

                Notification::make()->success()->title('Saiu da lista')->send();
            });
    }

    public function descartarAction(): Action
    {
        return Action::make('descartar')
            ->label('Descartar')
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->size('sm')
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments) => 'Descartar: '.$this->nome($arguments))
            ->modalDescription('Lança uma saída avulsa (perda / vencimento) do que resta desta compra e tira da lista. Entra no estoque e no CMV real.')
            ->modalSubmitActionLabel('Descartar')
            ->action(function (array $arguments) {
                $item = $this->item($arguments);

                try {
                    $quantidade = app(ValidadeService::class)->descartar($item);
                } catch (LogicException $erro) {
                    Notification::make()->danger()->title($erro->getMessage())->send();

                    return;
                }

                Notification::make()->success()
                    ->title('Descartado: '.Formato::quantidade($quantidade).' '.$item->insumo->unidade_base->value.' de '.$item->insumo->nome)
                    ->send();
            });
    }

    private function item(array $arguments): CompraItem
    {
        return CompraItem::query()->with('insumo')->findOrFail($arguments['item'] ?? null);
    }

    private function nome(array $arguments): string
    {
        return CompraItem::query()->with('insumo')->find($arguments['item'] ?? null)?->insumo->nome ?? '';
    }
}
