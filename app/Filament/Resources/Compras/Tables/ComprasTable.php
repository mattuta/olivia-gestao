<?php

namespace App\Filament\Resources\Compras\Tables;

use App\Models\Compra;
use App\Models\CompraItem;
use App\Support\Formato;
use Brick\Math\BigDecimal;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ComprasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['fornecedor', 'itens.insumo', 'itens.embalagem']))
            ->defaultSort('data', 'desc')
            ->columns([
                TextColumn::make('data')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('fornecedor.nome')
                    ->label('Fornecedor')
                    ->placeholder('—'),
                TextColumn::make('resumo')
                    ->label('Itens')
                    ->state(fn (Compra $record) => $record->itens
                        ->map(fn (CompraItem $item) => $item->insumo->nome.' ('.Formato::quantidade($item->qtd_embalagens).' × '.$item->embalagem->nome
                            .($item->embalagem->marca ? ' · '.$item->embalagem->marca : '').')')
                        ->all())
                    ->listWithLineBreaks()
                    ->limitList(3)
                    ->expandableLimitedList(),
                TextColumn::make('total')
                    ->state(fn (Compra $record) => Formato::moeda(BigDecimal::sum('0', ...$record->itens->pluck('preco_total')))),
            ])
            ->filters([
                SelectFilter::make('fornecedor_id')
                    ->label('Fornecedor')
                    ->relationship('fornecedor', 'nome'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
