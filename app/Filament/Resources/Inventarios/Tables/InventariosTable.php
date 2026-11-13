<?php

namespace App\Filament\Resources\Inventarios\Tables;

use App\Domain\Estoque\StatusInventario;
use App\Models\Inventario;
use App\Services\EstoqueService;
use App\Support\Formato;
use Brick\Math\BigDecimal;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InventariosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('data', 'desc')
            ->columns([
                TextColumn::make('data')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (StatusInventario $state) => $state->rotulo())
                    ->color(fn (StatusInventario $state) => $state === StatusInventario::Fechado ? 'success' : 'warning'),
                TextColumn::make('insumos')
                    ->label('Insumos contados')
                    ->state(fn (Inventario $record) => $record->itens()->distinct()->count('insumo_id')),
                TextColumn::make('valor')
                    ->visible(fn () => auth()->user()?->ehDono())
                    ->label('Valor do estoque')
                    ->state(fn (Inventario $record) => $record->fechado()
                        ? Formato::moeda(BigDecimal::sum('0', ...array_column(app(EstoqueService::class)->totaisInventario($record), 'valor')))
                        : '—'),
                TextColumn::make('observacoes')
                    ->label('Observações')
                    ->placeholder('—')
                    ->limit(40),
            ])
            ->recordActions([
                EditAction::make()
                    ->label(fn (Inventario $record) => $record->fechado() ? 'Ver' : 'Contar'),
            ]);
    }
}
