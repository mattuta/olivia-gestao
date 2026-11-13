<?php

namespace App\Filament\Resources\MovimentosEstoque;

use App\Domain\Estoque\MotivoMovimento;
use App\Domain\Estoque\TipoEvento;
use App\Filament\Resources\MovimentosEstoque\Pages\ManageMovimentosEstoque;
use App\Filament\Support\ExclusaoSoDono;
use App\Models\Insumo;
use App\Models\MovimentoEstoque;
use App\Support\Formato;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Entradas e saídas avulsas (perda, consumo interno, brinde…). Compras e inventários não são lançados aqui.
 */
class MovimentoEstoqueResource extends Resource
{
    use ExclusaoSoDono;

    protected static ?string $model = MovimentoEstoque::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static string|UnitEnum|null $navigationGroup = 'Estoque';

    protected static ?string $slug = 'estoque/movimentos';

    protected static ?string $navigationLabel = 'Entradas e saídas avulsas';

    protected static ?string $modelLabel = 'movimento de estoque';

    protected static ?string $pluralModelLabel = 'entradas e saídas avulsas';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('data')
                    ->required()
                    ->default(now())
                    ->maxDate(now()->endOfDay()),
                ToggleButtons::make('tipo')
                    ->options([TipoEvento::Saida->value => 'Saída', TipoEvento::Entrada->value => 'Entrada'])
                    ->default(TipoEvento::Saida->value)
                    ->inline()
                    ->grouped()
                    ->required(),
                Select::make('insumo_id')
                    ->label('Insumo')
                    ->options(fn () => Insumo::query()->where('ativo', true)->orderBy('nome')->pluck('nome', 'id'))
                    ->searchable()
                    ->required()
                    ->live(),
                TextInput::make('quantidade')
                    ->numeric()
                    ->required()
                    ->rules(['gt:0'])
                    ->suffix(fn (Get $get) => Insumo::find($get('insumo_id'))?->unidade_base->value)
                    ->helperText('Na unidade base do insumo (g, ml ou un).'),
                Select::make('motivo')
                    ->options(MotivoMovimento::opcoes())
                    ->default(MotivoMovimento::Perda->value)
                    ->required(),
                Textarea::make('observacoes')
                    ->label('Observações')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('data', 'desc')
            ->columns([
                TextColumn::make('data')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('tipo')
                    ->badge()
                    ->formatStateUsing(fn (TipoEvento $state) => $state === TipoEvento::Saida ? 'Saída' : 'Entrada')
                    ->color(fn (TipoEvento $state) => $state === TipoEvento::Saida ? 'danger' : 'success'),
                TextColumn::make('insumo.nome')
                    ->label('Insumo')
                    ->searchable(),
                TextColumn::make('quantidade')
                    ->state(fn (MovimentoEstoque $record) => Formato::quantidade($record->quantidade).' '.$record->insumo->unidade_base->value),
                TextColumn::make('motivo')
                    ->formatStateUsing(fn (MotivoMovimento $state) => $state->rotulo()),
                TextColumn::make('observacoes')
                    ->label('Observações')
                    ->placeholder('—')
                    ->limit(40),
            ])
            ->filters([
                SelectFilter::make('motivo')
                    ->options(MotivoMovimento::opcoes()),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageMovimentosEstoque::route('/'),
        ];
    }
}
