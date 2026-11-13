<?php

namespace App\Filament\Resources\ContasFixas;

use App\Domain\Indices\Vencimento;
use App\Models\ContaFixa;
use App\Services\ContasPagarService;
use App\Support\Formato;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Database\Eloquent\Model;

/**
 * "Pagar" uma conta fixa numa competência. Usada na tabela (record) e no painel (argumento "conta").
 * Sugere o valor com desconto quando a data de pagamento está dentro do prazo do desconto.
 */
class PagarContaAction
{
    /** Meses oferecidos: 12 para trás e 2 para a frente. */
    private const MESES_ANTES = 12;

    private const MESES_DEPOIS = 2;

    public static function make(string $nome = 'pagar'): Action
    {
        return Action::make($nome)
            ->label('Pagar')
            ->icon('heroicon-o-check')
            ->color('success')
            ->modalHeading(fn (array $arguments, ?Model $record = null) => 'Pagar '.self::conta($record, $arguments)->nome)
            ->modalSubmitActionLabel('Registrar pagamento')
            ->fillForm(function (array $arguments, ?Model $record = null) {
                $conta = self::conta($record, $arguments);
                $competencia = $arguments['competencia'] ?? self::competenciaPadrao($conta);
                $hoje = today()->toDateString();

                return [
                    'competencia' => $competencia,
                    'data' => $hoje,
                    'valor' => self::valorSugerido($conta, $competencia, $hoje),
                ];
            })
            ->schema(fn (array $arguments, ?Model $record = null) => [
                Select::make('competencia')
                    ->label('Mês (competência)')
                    ->options(self::opcoesCompetencia(self::conta($record, $arguments)))
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn (Get $get, Set $set, ?string $state) => $set('valor', self::valorSugerido(self::conta($record, $arguments), $state, $get('data')))),
                DatePicker::make('data')
                    ->label('Pago em')
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn (Get $get, Set $set, ?string $state) => $set('valor', self::valorSugerido(self::conta($record, $arguments), $get('competencia'), $state))),
                TextInput::make('valor')
                    ->label('Valor pago')
                    ->prefix('R$')
                    ->numeric()
                    ->required()
                    ->rules(['gte:0'])
                    ->helperText(fn (Get $get) => self::ajudaDesconto(self::conta($record, $arguments), $get('competencia'))),
                Textarea::make('observacoes')
                    ->label('Observações'),
            ])
            ->action(function (array $data, array $arguments, $livewire, ?Model $record = null) {
                $conta = self::conta($record, $arguments);
                app(ContasPagarService::class)->pagar($conta, $data['competencia'], $data['data'], (string) $data['valor'], $data['observacoes'] ?? null);

                Notification::make()->success()->title("Pagamento de {$conta->nome} registrado")->send();
                $livewire->dispatch('contas-atualizadas');
            });
    }

    private static function conta(?Model $record, array $arguments): ContaFixa
    {
        return $record instanceof ContaFixa ? $record : ContaFixa::findOrFail($arguments['conta'] ?? null);
    }

    /** Mês mais antigo vencido sem pagamento; senão o mês atual. */
    private static function competenciaPadrao(ContaFixa $conta): string
    {
        foreach (app(ContasPagarService::class)->vencidas() as $vencimento) {
            if ((int) $vencimento->dados->id === $conta->id) {
                return $vencimento->competencia;
            }
        }

        return today()->format('Y-m');
    }

    /** @return array<string, string> */
    private static function opcoesCompetencia(ContaFixa $conta): array
    {
        $servico = app(ContasPagarService::class);
        $mes = CarbonImmutable::today()->startOfMonth();
        $opcoes = [];

        for ($i = -self::MESES_ANTES; $i <= self::MESES_DEPOIS; $i++) {
            $competencia = $mes->addMonths($i)->format('Y-m');

            if ($vencimento = $servico->vencimento($conta, $competencia)) {
                $opcoes[$competencia] = self::rotulo($vencimento);
            }
        }

        return $opcoes;
    }

    private static function rotulo(Vencimento $vencimento): string
    {
        return CarbonImmutable::parse($vencimento->competencia.'-01')->format('m/Y')
            .($vencimento->data ? ' — vence '.CarbonImmutable::parse($vencimento->data)->format('d/m') : '')
            .' — '.Formato::moeda($vencimento->valor)
            .($vencimento->pago() ? ' (paga: corrigir)' : '');
    }

    private static function valorSugerido(ContaFixa $conta, ?string $competencia, ?string $data): ?string
    {
        $vencimento = $competencia ? app(ContasPagarService::class)->vencimento($conta, $competencia) : null;

        return $vencimento ? (string) $vencimento->valorNaData($data ?: today()->toDateString()) : (string) $conta->valor;
    }

    private static function ajudaDesconto(ContaFixa $conta, ?string $competencia): ?string
    {
        $vencimento = $competencia ? app(ContasPagarService::class)->vencimento($conta, $competencia) : null;

        if (! $vencimento?->valorComDesconto) {
            return null;
        }

        return Formato::moeda($vencimento->valorComDesconto).' pagando até '.CarbonImmutable::parse($vencimento->dataDesconto)->format('d/m')
            .'; depois, '.Formato::moeda($vencimento->valor).'.';
    }
}
