<?php

namespace App\Filament\Resources\MetodosPreparo;

use App\Filament\Resources\MetodosPreparo\Pages\ManageMetodosPreparo;
use App\Filament\Support\SoDono;
use App\Models\MetodoPreparo;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Métodos de preparo do livreto de cafés (V60, B75, prensa francesa…).
 */
class MetodoPreparoResource extends Resource
{
    use SoDono;

    protected static ?string $model = MetodoPreparo::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static ?string $navigationLabel = 'Métodos de café';

    protected static ?string $slug = 'cardapio/metodos';

    protected static ?string $modelLabel = 'método de preparo';

    protected static ?string $pluralModelLabel = 'métodos de café';

    protected static ?string $recordTitleAttribute = 'nome';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('nome')
                    ->placeholder('ex.: V60')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                TextInput::make('subtitulo')
                    ->label('Subtítulo')
                    ->placeholder('ex.: Coado, limpo e aromático')
                    ->maxLength(255),
                FileUpload::make('foto')
                    ->disk(MetodoPreparo::DISCO_FOTOS)
                    ->directory('metodos')
                    ->image()
                    ->maxSize(5120)
                    ->helperText('Aparece no alto da página do método, em faixa (corte deitado). JPG ou PNG, até 5 MB.')
                    ->columnSpanFull(),
                Textarea::make('descricao')
                    ->label('Como é feito')
                    ->rows(5)
                    ->columnSpanFull(),
                Section::make('Características')
                    ->description('Frases curtas; as vazias não aparecem no livreto.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('moagem')->placeholder('ex.: média-fina')->maxLength(255),
                        TextInput::make('proporcao')->label('Proporção')->placeholder('ex.: 15 g para 250 ml')->maxLength(255),
                        TextInput::make('tempo')->placeholder('ex.: 2 a 3 minutos')->maxLength(255),
                        TextInput::make('temperatura')->label('Água')->placeholder('ex.: 92 a 94 °C')->maxLength(255),
                        TextInput::make('perfil')->label('Na xícara')->placeholder('ex.: limpo, realça a acidez e o floral')->maxLength(255)->columnSpanFull(),
                    ]),
                Textarea::make('historia')
                    ->label('História')
                    ->rows(5)
                    ->columnSpanFull(),
                Toggle::make('ativo')
                    ->label('Aparece no livreto')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('ordem')
            ->reorderable('ordem')
            ->description('Arraste para mudar a ordem das páginas no livreto.')
            ->columns([
                ImageColumn::make('foto')
                    ->disk(MetodoPreparo::DISCO_FOTOS)
                    ->imageHeight(40),
                TextColumn::make('nome')
                    ->searchable()
                    ->description(fn (MetodoPreparo $record) => $record->subtitulo),
                TextColumn::make('experiencias_count')
                    ->label('Cafés')
                    ->counts('experiencias')
                    ->tooltip('Em quantos cafés do mês (de todos os meses) o método aparece'),
                IconColumn::make('ativo')
                    ->label('No livreto')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make()->slideOver(),
                DeleteAction::make()
                    ->hidden(fn (MetodoPreparo $record) => $record->experiencias()->exists()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageMetodosPreparo::route('/'),
        ];
    }
}
