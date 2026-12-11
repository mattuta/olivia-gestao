<?php

namespace App\Livewire;

use App\Filament\Pdv\Pages\VenderPdv;
use App\Models\Configuracao;
use App\Models\User;
use App\Services\TrocaOperadorService;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use LogicException;

/**
 * Botão "Trocar operador" no alto do PDV: escolhe quem vai vender e digita o PIN, sem sair do sistema.
 */
class TrocarOperador extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    public function trocarAction(): Action
    {
        return Action::make('trocar')
            ->label(fn () => auth()->user()->colaborador?->nomeCurto() ?? auth()->user()->name)
            ->tooltip('Trocar operador')
            ->icon(Heroicon::OutlinedArrowsRightLeft)
            ->color('gray')
            ->size('sm')
            ->visible(fn () => Configuracao::pdvAtivo() && app(TrocaOperadorService::class)->operadores(auth()->user())->isNotEmpty())
            ->modalHeading('Trocar operador')
            ->modalDescription('Quem vai vender agora? As próximas vendas e o caixa ficam no nome dele.')
            ->modalWidth('sm')
            ->modalSubmitActionLabel('Trocar')
            ->schema([
                Select::make('operador')
                    ->options(fn () => app(TrocaOperadorService::class)->operadores(auth()->user())
                        ->mapWithKeys(fn (User $usuario) => [$usuario->id => $usuario->colaborador?->nomeCurto() ?? $usuario->name])
                        ->all())
                    ->required(),
                TextInput::make('pin')
                    ->label('PIN')
                    ->password()
                    ->inputMode('numeric')
                    ->autocomplete('off')
                    ->required(),
            ])
            ->action(function (array $data, Action $action) {
                try {
                    $operador = app(TrocaOperadorService::class)->trocar((int) $data['operador'], (string) $data['pin']);
                } catch (LogicException $erro) {
                    Notification::make()->title($erro->getMessage())->danger()->send();
                    $action->halt();
                }

                Notification::make()->title('Operador: '.($operador->colaborador?->nomeCurto() ?? $operador->name))->success()->send();
                $this->redirect(VenderPdv::getUrl(panel: 'pdv'));
            });
    }

    public function render(): View
    {
        return view('livewire.trocar-operador');
    }
}
