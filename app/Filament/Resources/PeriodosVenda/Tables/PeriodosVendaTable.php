<?php

namespace App\Filament\Resources\PeriodosVenda\Tables;

use App\Filament\Pages\PainelCmv;
use App\Models\PeriodoVenda;
use App\Services\CmvGeralService;
use App\Support\Formato;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PeriodosVendaTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('data_inicio', 'desc')
            ->columns([
                TextColumn::make('nome')
                    ->searchable(),
                TextColumn::make('data_inicio')
                    ->label('Início')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('data_fim')
                    ->label('Fim')
                    ->date('d/m/Y'),
                TextColumn::make('faturamento')
                    ->label('Faturamento teórico')
                    ->state(fn (PeriodoVenda $record) => Formato::moeda(app(CmvGeralService::class)->doPeriodo($record)->faturamentoTotal)),
                TextColumn::make('cmv_geral')
                    ->label('CMV geral')
                    ->state(function (PeriodoVenda $record) {
                        $cmv = app(CmvGeralService::class)->doPeriodo($record)->cmvGeral;

                        return $cmv ? Formato::percentual($cmv) : '—';
                    })
                    ->badge(),
            ])
            ->recordActions([
                Action::make('painel')
                    ->label('Painel')
                    ->icon('heroicon-o-chart-bar')
                    ->url(fn (PeriodoVenda $record) => PainelCmv::getUrl(['periodo' => $record->id])),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
