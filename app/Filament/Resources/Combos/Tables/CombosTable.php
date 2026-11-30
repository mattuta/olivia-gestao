<?php

namespace App\Filament\Resources\Combos\Tables;

use App\Domain\Custos\CalculoInvalido;
use App\Domain\Custos\ResultadoCombo;
use App\Models\Combo;
use App\Models\ComboItem;
use App\Support\Formato;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CombosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('itens.produto'))
            ->defaultSort('nome')
            ->columns([
                TextColumn::make('nome')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Combo $record) => $record->itens
                        ->map(fn (ComboItem $item) => Formato::quantidade($item->quantidade).'× '.$item->produto->nome)
                        ->implode(' + ')),
                TextColumn::make('preco_venda')
                    ->label('Preço')
                    ->sortable()
                    ->state(fn (Combo $record) => Formato::moeda($record->preco_venda)),
                TextColumn::make('preco_avulso')
                    ->label('Avulso')
                    ->state(fn (Combo $record) => self::valor($record, fn (ResultadoCombo $r) => Formato::moeda($r->precoAvulso))),
                TextColumn::make('desconto')
                    ->state(fn (Combo $record) => self::valor($record, fn (ResultadoCombo $r) => $r->desconto === null || ! $r->precoVenda->isPositive() ? '—' : Formato::percentual($r->desconto))),
                TextColumn::make('custo')
                    ->state(fn (Combo $record) => self::valor($record, fn (ResultadoCombo $r) => Formato::moeda($r->custo))),
                TextColumn::make('cmv')
                    ->label('CMV')
                    ->state(fn (Combo $record) => self::valor($record, fn (ResultadoCombo $r) => $r->cmvPercentual === null ? '—' : Formato::percentual($r->cmvPercentual)))
                    ->badge()
                    ->color(fn (Combo $record) => self::valor($record, fn (ResultadoCombo $r) => $r->status->cor(), 'gray'))
                    ->tooltip(fn (Combo $record) => self::valor($record, fn (ResultadoCombo $r) => $r->status->rotulo(), null)),
                TextColumn::make('cmv_alvo')
                    ->label('Alvo')
                    ->state(fn (Combo $record) => Formato::percentual($record->cmv_alvo)),
                TextColumn::make('preco_sugerido')
                    ->label('Preço sugerido')
                    ->state(fn (Combo $record) => self::valor($record, fn (ResultadoCombo $r) => $r->precoSugerido === null ? '—' : Formato::moeda($r->precoSugerido))),
                TextColumn::make('margem')
                    ->label('Margem')
                    ->state(fn (Combo $record) => self::valor($record, fn (ResultadoCombo $r) => $r->precoVenda->isPositive() ? Formato::moeda($r->margemContribuicao) : '—')),
                IconColumn::make('incompleto')
                    ->label('Incompleto')
                    ->state(fn (Combo $record) => self::valor($record, fn (ResultadoCombo $r) => $r->incompleto, false))
                    ->icon(fn (bool $state) => $state ? 'heroicon-o-exclamation-triangle' : null)
                    ->color('warning')
                    ->tooltip(fn (bool $state) => $state ? 'Algum produto com custo incompleto (insumo sem compra entra como R$ 0)' : null),
                IconColumn::make('ativo')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('ativo'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    /** Valor calculado do combo; combo que não pode ser calculado mostra o padrão. */
    private static function valor(Combo $combo, \Closure $valor, mixed $padrao = '—'): mixed
    {
        try {
            return $valor($combo->calcular());
        } catch (CalculoInvalido) {
            return $padrao;
        }
    }
}
