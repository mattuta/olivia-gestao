<?php

namespace App\Filament\Pdv\Pages;

use App\Domain\Vendas\VendaInvalida;
use App\Filament\Support\SoComPdv;
use App\Models\Caixa;
use App\Models\Mesa;
use App\Services\MesaService;
use App\Services\SalaoService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * Mapa do salão: as mesas cadastradas (livre, ocupada, reservada) e as contas abertas
 * em números fora do cadastro. Sem mesas cadastradas, mostra só as contas abertas, como antes.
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
                ->label(fn () => Mesa::query()->where('ativo', true)->exists() ? 'Abrir mesa avulsa' : 'Abrir mesa')
                ->icon(Heroicon::OutlinedPlus)
                ->color(fn () => Mesa::query()->where('ativo', true)->exists() ? 'gray' : 'primary')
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
                ->action(fn (array $data, Action $action) => $this->abrir($data['mesa'], $action)),
        ];
    }

    /** Abre a conta de uma mesa do mapa (livre ou reservada; a reserva acaba). */
    public function abrirContaAction(): Action
    {
        return Action::make('abrirConta')
            ->action(fn (array $arguments, Action $action) => $this->abrir(Mesa::findOrFail($arguments['mesa'])->numero, $action));
    }

    public function reservarAction(): Action
    {
        return Action::make('reservar')
            ->modalHeading(fn (array $arguments) => 'Reservar a mesa '.Mesa::find($arguments['mesa'] ?? 0)?->numero)
            ->modalDescription('Só para hoje. Ao abrir a conta da mesa, a reserva acaba.')
            ->modalWidth('sm')
            ->fillForm(fn (array $arguments) => ($mesa = Mesa::find($arguments['mesa'] ?? 0)) && $mesa->reservaDeHoje()
                ? ['nome' => $mesa->reserva_nome, 'hora' => $mesa->reserva_em->format('H:i'), 'observacao' => $mesa->reserva_obs]
                : ['hora' => now()->addHour()->startOfHour()->format('H:i')])
            ->schema([
                TextInput::make('nome')
                    ->label('Em nome de')
                    ->required()
                    ->maxLength(60)
                    ->autofocus(),
                TextInput::make('hora')
                    ->label('Horário (hoje)')
                    ->type('time')
                    ->required(),
                TextInput::make('observacao')
                    ->label('Observação')
                    ->placeholder('ex.: 6 pessoas, aniversário')
                    ->maxLength(255),
            ])
            ->modalSubmitActionLabel('Reservar')
            ->action(function (array $data, array $arguments, Action $action, SalaoService $salao) {
                $mesa = Mesa::findOrFail($arguments['mesa']);
                $this->executar(fn () => $salao->reservar($mesa, $data['nome'], $data['hora'], $data['observacao'] ?? null), $action);
                Notification::make()->success()->title("Mesa {$mesa->numero} reservada para {$mesa->reserva_nome} às {$mesa->reserva_em->format('H:i')}")->send();
            });
    }

    public function cancelarReservaAction(): Action
    {
        return Action::make('cancelarReserva')
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments) => 'Cancelar a reserva da mesa '.Mesa::find($arguments['mesa'] ?? 0)?->numero.'?')
            ->modalDescription(fn (array $arguments) => ($mesa = Mesa::find($arguments['mesa'] ?? 0)) && $mesa->reservaDeHoje()
                ? "Reserva de {$mesa->reserva_nome} às {$mesa->reserva_em->format('H:i')}. A mesa fica livre."
                : null)
            ->modalSubmitActionLabel('Cancelar reserva')
            ->modalCancelActionLabel('Voltar')
            ->color('danger')
            ->action(function (array $arguments, SalaoService $salao) {
                $mesa = $salao->cancelarReserva(Mesa::findOrFail($arguments['mesa']));
                Notification::make()->success()->title("Mesa {$mesa->numero} livre")->send();
            });
    }

    private function abrir(string $numero, Action $action): void
    {
        $conta = null;
        $this->executar(function () use ($numero, &$conta) {
            $conta = app(MesaService::class)->abrir(Caixa::aberto() ?? throw VendaInvalida::semCaixaAberto(), $numero);
        }, $action);

        $this->redirect(ContaMesaPdv::urlDa($conta));
    }

    /** Erro de regra vira aviso (e, num modal, ele continua aberto). */
    private function executar(callable $operacao, Action $action): void
    {
        try {
            $operacao();
        } catch (VendaInvalida $erro) {
            Notification::make()->danger()->title($erro->getMessage())->send();
            $action->halt();
        }
    }

    protected function getViewData(): array
    {
        return [
            'caixa' => Caixa::aberto(),
            'mapa' => app(SalaoService::class)->mapa(),
        ];
    }
}
