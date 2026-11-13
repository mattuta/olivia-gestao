<?php

namespace App\Filament\Resources\Inventarios\Pages;

use App\Filament\Resources\Inventarios\InventarioResource;
use App\Models\Inventario;
use App\Services\EstoqueService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use LogicException;

/**
 * @property Inventario $record
 */
class EditInventario extends EditRecord
{
    protected static string $resource = InventarioResource::class;

    public function getTitle(): string
    {
        return $this->record->rotulo().($this->record->fechado() ? ' (fechado)' : '');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('fechar')
                ->label('Fechar inventário')
                ->icon(Heroicon::OutlinedLockClosed)
                ->color('success')
                ->visible(fn () => ! $this->record->fechado() && auth()->user()->ehDono())
                ->requiresConfirmation()
                ->modalDescription('Salva a contagem, grava o custo de cada insumo nesta data e passa a valer no saldo e no CMV real. Para corrigir depois, é preciso reabrir.')
                ->action(function () {
                    $this->save(shouldRedirect: false, shouldSendSavedNotification: false);

                    try {
                        app(EstoqueService::class)->fechar($this->record->refresh());
                    } catch (LogicException $erro) {
                        Notification::make()->danger()->title($erro->getMessage())->send();

                        return;
                    }

                    Notification::make()->success()->title('Inventário fechado')->send();
                    $this->redirect(InventarioResource::getUrl('edit', ['record' => $this->record]));
                }),
            Action::make('reabrir')
                ->label('Reabrir')
                ->icon(Heroicon::OutlinedLockOpen)
                ->color('warning')
                ->visible(fn () => $this->record->fechado() && auth()->user()->ehDono())
                ->requiresConfirmation()
                ->modalDescription('O inventário sai do saldo e do CMV real até ser fechado de novo; o custo gravado é descartado e recalculado ao fechar.')
                ->action(function () {
                    app(EstoqueService::class)->reabrir($this->record);

                    $this->redirect(InventarioResource::getUrl('edit', ['record' => $this->record]));
                }),
            DeleteAction::make()
                ->visible(fn () => ! $this->record->fechado() && auth()->user()->ehDono()),
        ];
    }

    protected function getFormActions(): array
    {
        return $this->record->fechado() ? [] : parent::getFormActions();
    }
}
