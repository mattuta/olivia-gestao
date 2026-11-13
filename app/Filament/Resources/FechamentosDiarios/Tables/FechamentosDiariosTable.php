<?php

namespace App\Filament\Resources\FechamentosDiarios\Tables;

use App\Domain\Indices\Calendario;
use App\Models\FechamentoDiario;
use App\Services\IndicesService;
use App\Support\Formato;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class FechamentosDiariosTable
{
    /** @var array<string, array<string, ?BigDecimal>> metas por dia, por mês ('Y-m') */
    private static array $metas = [];

    public static function configure(Table $table): Table
    {
        self::$metas = [];

        return $table
            ->defaultSort('data', 'desc')
            ->columns([
                TextColumn::make('data')
                    ->date('d/m/Y')
                    ->description(fn (FechamentoDiario $record) => Calendario::NOMES_DIAS[$record->data->dayOfWeek])
                    ->sortable(),
                TextColumn::make('faturamento_total')
                    ->label('Faturamento')
                    ->sortable()
                    ->state(fn (FechamentoDiario $record) => Formato::moeda($record->faturamento_total)),
                TextColumn::make('meta')
                    ->label('Meta do dia')
                    ->state(fn (FechamentoDiario $record) => ($meta = self::meta($record)) ? Formato::moeda($meta) : '—'),
                TextColumn::make('atingimento')
                    ->badge()
                    ->state(fn (FechamentoDiario $record) => ($a = self::atingimento($record)) ? Formato::percentual($a) : '—')
                    ->color(fn (FechamentoDiario $record) => match (true) {
                        self::atingimento($record) === null => 'gray',
                        self::atingimento($record)->isGreaterThanOrEqualTo(1) => 'success',
                        default => 'danger',
                    }),
                TextColumn::make('num_vendas')
                    ->label('Atendimentos')
                    ->placeholder('—'),
                TextColumn::make('ticket')
                    ->label('Ticket médio')
                    ->state(fn (FechamentoDiario $record) => $record->num_vendas
                        ? Formato::moeda(BigDecimal::of($record->faturamento_total)->dividedBy($record->num_vendas, 10, RoundingMode::HalfUp))
                        : '—'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    private static function meta(FechamentoDiario $record): ?BigDecimal
    {
        $mes = $record->data->format('Y-m');

        self::$metas[$mes] ??= collect(app(IndicesService::class)->doMes($record->data->year, $record->data->month)->metasPorDia)
            ->mapWithKeys(fn (array $dia) => [$dia['data']->format('Y-m-d') => $dia['meta']])
            ->all();

        return self::$metas[$mes][$record->data->toDateString()] ?? null;
    }

    private static function atingimento(FechamentoDiario $record): ?BigDecimal
    {
        $meta = self::meta($record);

        return $meta?->isPositive()
            ? BigDecimal::of($record->faturamento_total)->dividedBy($meta, 10, RoundingMode::HalfUp)
            : null;
    }
}
