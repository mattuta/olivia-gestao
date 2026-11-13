<?php

namespace App\Filament\Resources\PeriodosVenda;

use App\Filament\Resources\PeriodosVenda\Pages\CreatePeriodoVenda;
use App\Filament\Resources\PeriodosVenda\Pages\EditPeriodoVenda;
use App\Filament\Resources\PeriodosVenda\Pages\ListPeriodosVenda;
use App\Filament\Resources\PeriodosVenda\Schemas\PeriodoVendaForm;
use App\Filament\Resources\PeriodosVenda\Tables\PeriodosVendaTable;
use App\Filament\Support\SoDono;
use App\Models\PeriodoVenda;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class PeriodoVendaResource extends Resource
{
    use SoDono;

    protected static ?string $model = PeriodoVenda::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'CMV geral';

    protected static ?string $slug = 'periodos-venda';

    protected static ?string $modelLabel = 'período de venda';

    protected static ?string $pluralModelLabel = 'períodos de venda';

    protected static ?string $recordTitleAttribute = 'nome';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return PeriodoVendaForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PeriodosVendaTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPeriodosVenda::route('/'),
            'create' => CreatePeriodoVenda::route('/create'),
            'edit' => EditPeriodoVenda::route('/{record}/edit'),
        ];
    }
}
