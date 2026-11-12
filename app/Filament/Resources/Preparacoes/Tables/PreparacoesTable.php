<?php

namespace App\Filament\Resources\Preparacoes\Tables;

use App\Models\Preparacao;
use App\Support\Formato;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class PreparacoesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('nome')
            ->columns([
                TextColumn::make('nome')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('rendimento')
                    ->state(fn (Preparacao $record) => Formato::quantidade($record->rendimento_qtd).' '.$record->rendimento_unidade->value),
                TextColumn::make('custo_lote')
                    ->label('Custo do lote')
                    ->sortable()
                    ->state(fn (Preparacao $record) => Formato::moeda($record->custo_lote)),
                TextColumn::make('custo_unitario_base')
                    ->label('Custo por unidade')
                    ->state(fn (Preparacao $record) => Formato::moeda($record->custo_unitario_base, 6).' / '.$record->rendimento_unidade->base()->value),
                TextColumn::make('custo_incompleto')
                    ->label('Custo')
                    ->state(fn (Preparacao $record) => $record->custo_incompleto ? 'custo incompleto' : 'ok')
                    ->badge()
                    ->color(fn (Preparacao $record) => $record->custo_incompleto ? 'warning' : 'success'),
                IconColumn::make('ativo')
                    ->boolean(),
            ])
            ->filters([
                TernaryFilter::make('custo_incompleto')
                    ->label('Custo incompleto'),
                TernaryFilter::make('ativo'),
            ])
            ->recordActions([
                EditAction::make(),
                // Usada em outra ficha: só desativar
                DeleteAction::make()
                    ->hidden(fn (Preparacao $record) => $record->emUso()),
            ]);
    }
}
