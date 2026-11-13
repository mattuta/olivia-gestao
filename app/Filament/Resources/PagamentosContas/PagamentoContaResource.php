<?php

namespace App\Filament\Resources\PagamentosContas;

use App\Filament\Resources\PagamentosContas\Pages\ManagePagamentosContas;
use App\Filament\Support\SoDono;
use App\Models\PagamentoConta;
use App\Support\Formato;
use BackedEnum;
use Brick\Math\BigDecimal;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Pagamentos registrados das contas fixas (corrigir ou desfazer). Pagar é feito na tela de contas fixas.
 */
class PagamentoContaResource extends Resource
{
    use SoDono;

    protected static ?string $model = PagamentoConta::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static string|UnitEnum|null $navigationGroup = 'Financeiro';

    protected static ?string $slug = 'pagamentos-contas';

    protected static ?string $modelLabel = 'pagamento de conta';

    protected static ?string $pluralModelLabel = 'pagamentos de contas';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('data')
                    ->label('Pago em')
                    ->required(),
                TextInput::make('valor')
                    ->numeric()
                    ->prefix('R$')
                    ->required()
                    ->rules(['gte:0']),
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
                TextColumn::make('contaFixa.nome')
                    ->label('Conta')
                    ->searchable()
                    ->description(fn (PagamentoConta $record) => $record->observacoes),
                TextColumn::make('competencia')
                    ->label('Mês')
                    ->sortable()
                    ->state(fn (PagamentoConta $record) => date('m/Y', strtotime($record->competencia.'-01'))),
                TextColumn::make('data')
                    ->label('Pago em')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('valor')
                    ->sortable()
                    ->state(fn (PagamentoConta $record) => Formato::moeda($record->valor))
                    ->description(function (PagamentoConta $record) {
                        $economia = BigDecimal::of($record->contaFixa->valor)->minus($record->valor);

                        return $economia->isPositive() ? 'economia '.Formato::moeda($economia) : null;
                    }),
            ])
            ->filters([
                SelectFilter::make('conta_fixa_id')
                    ->label('Conta')
                    ->relationship('contaFixa', 'nome'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->label('Desfazer'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePagamentosContas::route('/'),
        ];
    }
}
