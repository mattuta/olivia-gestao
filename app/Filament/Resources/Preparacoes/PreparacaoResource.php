<?php

namespace App\Filament\Resources\Preparacoes;

use App\Filament\Resources\Preparacoes\Pages\CreatePreparacao;
use App\Filament\Resources\Preparacoes\Pages\EditPreparacao;
use App\Filament\Resources\Preparacoes\Pages\ListPreparacoes;
use App\Filament\Resources\Preparacoes\Schemas\PreparacaoForm;
use App\Filament\Resources\Preparacoes\Tables\PreparacoesTable;
use App\Filament\Support\SoDono;
use App\Models\Preparacao;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PreparacaoResource extends Resource
{
    use SoDono;

    protected static ?string $model = Preparacao::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static ?string $modelLabel = 'preparação';

    protected static ?string $pluralModelLabel = 'preparações';

    protected static ?string $slug = 'preparacoes';

    protected static ?string $recordTitleAttribute = 'nome';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return PreparacaoForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PreparacoesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPreparacoes::route('/'),
            'create' => CreatePreparacao::route('/create'),
            'edit' => EditPreparacao::route('/{record}/edit'),
        ];
    }
}
