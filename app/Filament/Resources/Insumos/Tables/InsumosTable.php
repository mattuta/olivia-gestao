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
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['categoria', 'embalagens'])->withExists('compraItens'))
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
                    ->description(fn (Insumo $record) => $record->usaCustoProjetado() ? 'projetado (sem compra)' : null)
                    ->badge(fn (Insumo $record) => $record->custoIncompleto() || $record->usaCustoProjetado())
                    ->color(fn (Insumo $record) => match (true) {
                        $record->custoIncompleto() => 'warning',
                        $record->usaCustoProjetado() => 'info',
                        default => null,
                    }),
                IconColumn::make('ativo')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('categoria_insumo_id')
                    ->label('Categoria')
                    ->relationship('categoria', 'nome'),
                SelectFilter::make('custo')
                    ->label('Custo')
                    ->options([
                        'incompleto' => 'Só custo incompleto',
                        'projetado' => 'Só custo projetado',
                        'compra' => 'Só com compra',
                    ])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'incompleto' => $query->whereNull('custo_unitario_atual'),
                        'projetado' => $query->whereNotNull('custo_projetado')->whereNotNull('custo_unitario_atual')->whereDoesntHave('compraItens'),
                        'compra' => $query->whereHas('compraItens'),
                        default => $query,
                    }),
                TernaryFilter::make('ativo'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
