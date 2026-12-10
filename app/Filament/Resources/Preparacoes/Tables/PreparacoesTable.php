<?php

namespace App\Filament\Resources\Preparacoes\Tables;

use App\Filament\Resources\Preparacoes\PreparacaoResource;
use App\Models\Preparacao;
use App\Support\Formato;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Validation\Rule;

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
                // Variação da receita: copia a ficha e abre a cópia para trocar o que muda
                Action::make('duplicar')
                    ->label('Duplicar')
                    ->icon('heroicon-o-document-duplicate')
                    ->modalHeading(fn (Preparacao $record) => "Duplicar {$record->nome}")
                    ->modalDescription('Copia componentes, rendimento, descrição, modo de preparo e validade. O uso em outras fichas e os lotes feitos não vão junto.')
                    ->modalSubmitActionLabel('Duplicar')
                    ->fillForm(fn (Preparacao $record) => ['nome' => "{$record->nome} (cópia)"])
                    ->schema([
                        TextInput::make('nome')
                            ->label('Nome da cópia')
                            ->required()
                            ->maxLength(255)
                            // regra direta: o unique() do campo ignoraria a ficha de origem
                            ->rules([Rule::unique('preparacoes', 'nome')])
                            ->validationMessages(['unique' => 'Já existe uma preparação com esse nome.']),
                    ])
                    ->action(function (Preparacao $record, array $data) {
                        $copia = $record->duplicar($data['nome']);

                        Notification::make()->success()->title("Receita duplicada: {$copia->nome}")->send();

                        return redirect(PreparacaoResource::getUrl('edit', ['record' => $copia]));
                    }),
                EditAction::make(),
                // Usada em outra ficha: só desativar
                DeleteAction::make()
                    ->hidden(fn (Preparacao $record) => $record->emUso()),
            ]);
    }
}
