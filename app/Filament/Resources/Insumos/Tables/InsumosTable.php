<?php

namespace App\Filament\Resources\Insumos\Tables;

use App\Models\Insumo;
use App\Services\CustoInsumoService;
use App\Support\Formato;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InsumosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['categoria', 'embalagens']))
            ->defaultSort('nome')
            ->columns([
                TextColumn::make('nome')
                    ->searchable()
                    ->sortable()
                    // Marca em uso (da última compra); calculada uma vez para a página toda
                    ->description(fn (Insumo $record) => once(fn () => app(CustoInsumoService::class)->marcasEmUso())[$record->id] ?? null),
                TextColumn::make('categoria.nome')
                    ->label('Categoria')
                    ->sortable(),
                TextColumn::make('embalagem_padrao')
                    ->label('Embalagem de compra')
                    ->state(function (Insumo $record) {
                        $padrao = $record->embalagens->firstWhere('padrao_compra', true) ?? $record->embalagens->first();

                        return $padrao?->rotulo();
                    })
                    ->placeholder('Nenhuma embalagem')
                    ->color(fn (Insumo $record) => $record->embalagens->contains(fn ($e) => $e->pendente()) ? 'warning' : null),
                TextColumn::make('custo_unitario_atual')
                    ->label('Custo atual')
                    ->sortable()
                    ->state(fn (Insumo $record) => $record->custoIncompleto()
                        ? 'custo incompleto'
                        : Formato::moeda($record->custo_unitario_atual, 6).' / '.$record->unidade_base->value)
                    ->badge(fn (Insumo $record) => $record->custoIncompleto())
                    ->color(fn (Insumo $record) => $record->custoIncompleto() ? 'warning' : null),
                IconColumn::make('ativo')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('categoria_insumo_id')
                    ->label('Categoria')
                    ->relationship('categoria', 'nome'),
                TernaryFilter::make('custo_incompleto')
                    ->label('Custo')
                    ->trueLabel('Só custo incompleto')
                    ->falseLabel('Só com custo')
                    ->queries(
                        true: fn (Builder $query) => $query->whereNull('custo_unitario_atual'),
                        false: fn (Builder $query) => $query->whereNotNull('custo_unitario_atual'),
                    ),
                TernaryFilter::make('ativo'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
