<?php

namespace App\Filament\Resources\CalendarioExcecoes;

use App\Domain\Indices\Calendario;
use App\Filament\Resources\CalendarioExcecoes\Pages\ManageCalendarioExcecoes;
use App\Filament\Support\SoDono;
use App\Models\CalendarioExcecao;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class CalendarioExcecaoResource extends Resource
{
    use SoDono;

    protected static ?string $model = CalendarioExcecao::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendar;

    protected static string|UnitEnum|null $navigationGroup = 'Financeiro';

    protected static ?string $slug = 'calendario';

    protected static ?string $navigationLabel = 'Feriados e exceções';

    protected static ?string $modelLabel = 'exceção do calendário';

    protected static ?string $pluralModelLabel = 'feriados e exceções';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('data')
                    ->required()
                    ->rules([fn (?CalendarioExcecao $record) => function (string $atributo, mixed $valor, Closure $falha) use ($record) {
                        $existe = CalendarioExcecao::query()
                            ->whereDate('data', $valor)
                            ->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))
                            ->exists();

                        if ($existe) {
                            $falha('Já existe uma exceção nesta data.');
                        }
                    }]),
                Toggle::make('aberto')
                    ->label('Abre neste dia')
                    ->helperText('Desligado = fechado (feriado, folga). Ligado = dia extra aberto.'),
                TextInput::make('motivo')
                    ->maxLength(255),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('data')
            ->columns([
                TextColumn::make('data')
                    ->date('d/m/Y')
                    ->description(fn (CalendarioExcecao $record) => Calendario::NOMES_DIAS[$record->data->dayOfWeek])
                    ->sortable(),
                IconColumn::make('aberto')
                    ->label('Abre')
                    ->boolean(),
                TextColumn::make('motivo')
                    ->placeholder('—'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCalendarioExcecoes::route('/'),
        ];
    }
}
