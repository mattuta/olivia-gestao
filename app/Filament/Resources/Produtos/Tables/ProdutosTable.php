<?php

namespace App\Filament\Resources\Produtos\Tables;

use App\Domain\Custos\StatusCmv;
use App\Filament\Resources\Produtos\ProdutoResource;
use App\Models\Produto;
use App\Support\Formato;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

class ProdutosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // os do cardápio primeiro, depois o resto; cada grupo por nome
            ->defaultSort(fn (Builder $query) => $query->orderByDesc('no_cardapio')->orderBy('nome'))
            ->columns([
                TextColumn::make('nome')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Produto $record) => $record->porcao_descricao)
                    ->icon(fn (Produto $record) => $record->no_cardapio ? 'heroicon-o-book-open' : null)
                    ->iconColor('success')
                    ->tooltip(fn (Produto $record) => $record->no_cardapio ? 'No cardápio' : null),
                TextColumn::make('categoria')
                    ->description(fn (Produto $record) => $record->subcategoria)
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('preco_venda')
                    ->label('Preço')
                    ->sortable()
                    ->state(fn (Produto $record) => Formato::moeda($record->preco_venda)),
                TextColumn::make('custo_unitario')
                    ->label('Custo')
                    ->sortable()
                    ->state(fn (Produto $record) => Formato::moeda($record->custo_unitario)),
                TextColumn::make('cmv_percentual')
                    ->label('CMV')
                    ->sortable()
                    ->state(fn (Produto $record) => $record->cmv_percentual === null ? '—' : Formato::percentual($record->cmv_percentual))
                    ->badge()
                    ->color(fn (Produto $record) => $record->status_cmv?->cor() ?? 'gray')
                    ->tooltip(fn (Produto $record) => $record->status_cmv?->rotulo()),
                TextColumn::make('cmv_alvo')
                    ->label('Alvo')
                    ->state(fn (Produto $record) => Formato::percentual($record->cmv_alvo)),
                TextColumn::make('preco_sugerido')
                    ->label('Preço sugerido')
                    ->state(fn (Produto $record) => BigDecimal::of($record->cmv_alvo)->isPositive()
                        ? Formato::moeda(BigDecimal::of($record->custo_unitario)->dividedBy($record->cmv_alvo, 6, RoundingMode::HalfUp))
                        : '—'),
                IconColumn::make('custo_incompleto')
                    ->label('Incompleto')
                    ->icon(fn (bool $state) => $state ? 'heroicon-o-exclamation-triangle' : null)
                    ->color('warning')
                    ->tooltip(fn (Produto $record) => $record->custo_incompleto ? 'Algum insumo sem custo (entra como R$ 0)' : null),
                IconColumn::make('ativo')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('categoria')
                    ->options(fn () => Produto::query()->whereNotNull('categoria')->distinct()->orderBy('categoria')->pluck('categoria', 'categoria')->all()),
                SelectFilter::make('status_cmv')
                    ->label('Status do CMV')
                    ->options(collect(StatusCmv::cases())->mapWithKeys(fn (StatusCmv $s) => [$s->value => $s->rotulo()])->all()),
                TernaryFilter::make('custo_incompleto')
                    ->label('Custo incompleto'),
                TernaryFilter::make('ativo'),
                TernaryFilter::make('no_cardapio')
                    ->label('Cardápio'),
            ])
            ->recordActions([
                Action::make('imprimir')
                    ->label('Ficha')
                    ->icon('heroicon-o-printer')
                    ->url(fn (Produto $record) => ProdutoResource::getUrl('imprimir', ['record' => $record]))
                    ->openUrlInNewTab(),
                // Variação de sabor: copia a ficha e abre a cópia para trocar o que muda
                Action::make('duplicar')
                    ->label('Duplicar')
                    ->icon('heroicon-o-document-duplicate')
                    ->modalHeading(fn (Produto $record) => "Duplicar {$record->nome}")
                    ->modalDescription('Copia componentes, custos adicionais, preço e CMV alvo. Vendas, combos e cardápio não vão junto.')
                    ->modalSubmitActionLabel('Duplicar')
                    ->fillForm(fn (Produto $record) => ['nome' => "{$record->nome} (cópia)", 'ativo' => false])
                    ->schema([
                        TextInput::make('nome')
                            ->label('Nome da cópia')
                            ->required()
                            ->maxLength(255)
                            // regra direta: o unique() do campo ignoraria a ficha de origem
                            ->rules([Rule::unique('produtos', 'nome')])
                            ->validationMessages(['unique' => 'Já existe um produto com esse nome.']),
                        Toggle::make('ativo')
                            ->label('Já ativo no cardápio')
                            ->helperText('Desligado, a cópia não aparece no PDV nem nos fechamentos até você ativar.'),
                    ])
                    ->action(function (Produto $record, array $data) {
                        $copia = $record->duplicar($data['nome'], (bool) $data['ativo']);

                        Notification::make()->success()->title("Ficha duplicada: {$copia->nome}")->send();

                        return redirect(ProdutoResource::getUrl('edit', ['record' => $copia]));
                    }),
                EditAction::make(),
                // Com vendas lançadas ou em combo: só desativar
                DeleteAction::make()
                    ->hidden(fn (Produto $record) => $record->temVendas() || $record->emCombos()),
            ]);
    }
}
