<?php

namespace App\Filament\Resources\Equipamentos;

use App\Domain\Indices\CalculadoraIndices;
use App\Filament\Resources\Equipamentos\Pages\ManageEquipamentos;
use App\Filament\Support\SoDono;
use App\Models\Equipamento;
use App\Support\Formato;
use BackedEnum;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class EquipamentoResource extends Resource
{
    use SoDono;

    protected static ?string $model = Equipamento::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static string|UnitEnum|null $navigationGroup = 'Financeiro';

    protected static ?string $modelLabel = 'equipamento';

    protected static ?string $pluralModelLabel = 'equipamentos';

    protected static ?string $recordTitleAttribute = 'nome';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nome')
                    ->required()
                    ->maxLength(255),
                TextInput::make('valor_compra')
                    ->label('Valor de compra')
                    ->numeric()
                    ->prefix('R$')
                    ->required()
                    ->rules(['gte:0'])
                    ->live(onBlur: true),
                DatePicker::make('data_aquisicao')
                    ->label('Data de aquisição')
                    ->default(now())
                    ->required(),
                TextInput::make('vida_util_meses')
                    ->label('Vida útil')
                    ->suffix('meses')
                    ->integer()
                    ->required()
                    ->minValue(1)
                    ->live(onBlur: true),
                Toggle::make('entra_no_pe')
                    ->label('Entra no ponto de equilíbrio')
                    ->helperText('Se a parcela deste equipamento já está em Contas fixas, desmarque: senão ele pesa duas vezes na meta.')
                    ->default(true),
                Text::make(fn (Get $get) => self::depreciacao($get('valor_compra'), $get('vida_util_meses')))
                    ->columnSpanFull(),
                Textarea::make('observacoes')
                    ->label('Observações')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('nome')
            ->columns([
                TextColumn::make('nome')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('valor_compra')
                    ->label('Valor')
                    ->sortable()
                    ->state(fn (Equipamento $record) => Formato::moeda($record->valor_compra)),
                TextColumn::make('data_aquisicao')
                    ->label('Aquisição')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('vida_util_meses')
                    ->label('Vida útil')
                    ->suffix(' meses'),
                TextColumn::make('depreciacao')
                    ->label('Depreciação/mês')
                    ->state(fn (Equipamento $record) => Formato::moeda(
                        BigDecimal::of($record->valor_compra)->dividedBy($record->vida_util_meses, CalculadoraIndices::ESCALA, RoundingMode::HalfUp),
                    )),
                IconColumn::make('entra_no_pe')
                    ->label('No PE')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageEquipamentos::route('/'),
        ];
    }

    private static function depreciacao(mixed $valor, mixed $meses): string
    {
        if (! is_numeric($valor) || ! is_numeric($meses) || (int) $meses < 1) {
            return 'Depreciação: informe valor e vida útil.';
        }

        $mensal = BigDecimal::of((string) $valor)->dividedBy((int) $meses, CalculadoraIndices::ESCALA, RoundingMode::HalfUp);

        return 'Depreciação: '.Formato::moeda($mensal).' por mês, durante '.(int) $meses.' meses.';
    }
}
