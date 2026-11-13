<?php

namespace App\Filament\Resources\FechamentosDiarios;

use App\Filament\Resources\FechamentosDiarios\Pages\CreateFechamentoDiario;
use App\Filament\Resources\FechamentosDiarios\Pages\EditFechamentoDiario;
use App\Filament\Resources\FechamentosDiarios\Pages\ListFechamentosDiarios;
use App\Filament\Resources\FechamentosDiarios\Schemas\FechamentoDiarioForm;
use App\Filament\Resources\FechamentosDiarios\Tables\FechamentosDiariosTable;
use App\Filament\Support\ExclusaoSoDono;
use App\Models\FechamentoDiario;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class FechamentoDiarioResource extends Resource
{
    use ExclusaoSoDono;

    protected static ?string $model = FechamentoDiario::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Dia a dia';

    protected static ?string $slug = 'fechamentos';

    protected static ?string $navigationLabel = 'Fechamentos do dia';

    protected static ?string $modelLabel = 'fechamento do dia';

    protected static ?string $pluralModelLabel = 'fechamentos do dia';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return FechamentoDiarioForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FechamentosDiariosTable::configure($table);
    }

    /** Colaborador: só lança e corrige o fechamento de hoje e de ontem (os anteriores ficam com o dono). */
    public static function liberadoParaColaborador(mixed $data): bool
    {
        return CarbonImmutable::parse($data)->startOfDay()->greaterThanOrEqualTo(today()->subDay());
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        return auth()->user()?->ehDono() ? $query : $query->whereDate('data', '>=', today()->subDay()->toDateString());
    }

    public static function canEdit(Model $record): bool
    {
        return (auth()->user()?->ehDono() ?? false) || self::liberadoParaColaborador($record->data);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFechamentosDiarios::route('/'),
            'create' => CreateFechamentoDiario::route('/create'),
            'edit' => EditFechamentoDiario::route('/{record}/edit'),
        ];
    }
}
