<?php

namespace App\Filament\Resources\CafesEspeciais;

use App\Filament\Pages\LivretoCafes;
use App\Filament\Resources\CafesEspeciais\Pages\ManageCafesEspeciais;
use App\Filament\Support\SoDono;
use App\Models\CafeEspecial;
use App\Models\CafeExperiencia;
use App\Models\MetodoPreparo;
use App\Models\Produto;
use App\Support\Formato;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Cafés especiais de cada mês (normalmente dois), com os métodos em que são servidos: as experiências do livreto.
 */
class CafeEspecialResource extends Resource
{
    use SoDono;

    protected static ?string $model = CafeEspecial::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?string $navigationLabel = 'Cafés do mês';

    protected static ?string $slug = 'cardapio/cafes-do-mes';

    protected static ?string $modelLabel = 'café do mês';

    protected static ?string $pluralModelLabel = 'cafés do mês';

    protected static ?string $recordTitleAttribute = 'nome';

    protected static ?int $navigationSort = 6;

    public const FORMATO_MES = '/^\d{4}-(0[1-9]|1[0-2])$/';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('mes')
                    ->label('Mês')
                    ->type('month')
                    ->default(fn () => now()->format('Y-m'))
                    ->required()
                    ->regex(self::FORMATO_MES),
                TextInput::make('nome')
                    ->label('Café')
                    ->placeholder('ex.: Catuaí Amarelo — Sítio Boa Vista')
                    ->required()
                    ->maxLength(255),
                Section::make('Ficha do café')
                    ->description('Os campos vazios não aparecem no livreto.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('produtor')->placeholder('Produtor ou fazenda')->maxLength(255),
                        TextInput::make('regiao')->label('Região')->placeholder('ex.: Cerrado Mineiro')->maxLength(255),
                        TextInput::make('variedade')->placeholder('ex.: Catuaí Amarelo')->maxLength(255),
                        TextInput::make('processo')->placeholder('ex.: natural, cereja descascado')->maxLength(255),
                        TextInput::make('altitude')->placeholder('ex.: 1.100 m')->maxLength(255),
                        TextInput::make('torra')->placeholder('ex.: média')->maxLength(255),
                        TextInput::make('notas')->label('Notas sensoriais')->placeholder('ex.: chocolate, caramelo, frutas amarelas')->maxLength(255),
                        TextInput::make('pontuacao')->label('Pontuação SCA')->numeric()->minValue(0)->maxValue(100)->step('0.01'),
                    ]),
                Textarea::make('descricao')
                    ->label('Sobre o café')
                    ->rows(4)
                    ->columnSpanFull(),
                Repeater::make('experiencias')
                    ->label('Servido em')
                    ->relationship()
                    ->orderColumn('ordem')
                    ->defaultItems(0)
                    ->addActionLabel('Adicionar método')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('metodo_preparo_id')
                            ->label('Método')
                            ->options(fn () => MetodoPreparo::query()->orderBy('ordem')->orderBy('nome')->pluck('nome', 'id')->all())
                            ->required()
                            ->distinct()
                            ->disableOptionsWhenSelectedInSiblingRepeaterItems(),
                        Select::make('produto_id')
                            ->label('Ficha de venda (opcional)')
                            ->options(fn () => Produto::query()->orderBy('nome')->get()
                                ->mapWithKeys(fn (Produto $produto) => [$produto->id => $produto->nome.' — '.Formato::moeda($produto->preco_venda ?? '0')])
                                ->all())
                            ->searchable()
                            ->helperText('O livreto mostra o preço desta ficha. Vazio = sem preço.'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('experiencias.metodo'))
            ->defaultSort(fn (Builder $query) => $query->orderByDesc('mes')->orderBy('ordem')->orderBy('id'))
            ->columns([
                TextColumn::make('mes')
                    ->label('Mês')
                    ->state(fn (CafeEspecial $record) => self::rotuloMes($record->mes)),
                TextColumn::make('nome')
                    ->label('Café')
                    ->searchable()
                    ->description(fn (CafeEspecial $record) => $record->notas),
                TextColumn::make('metodos')
                    ->label('Servido em')
                    ->state(fn (CafeEspecial $record) => $record->experiencias->map(fn (CafeExperiencia $e) => $e->metodo->nome)->implode(', '))
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('mes')
                    ->label('Mês')
                    ->options(fn () => collect(self::meses())->mapWithKeys(fn (string $mes) => [$mes => self::rotuloMes($mes)])->all()),
            ])
            ->recordActions([
                Action::make('livreto')
                    ->label('Livreto')
                    ->icon(Heroicon::OutlinedBookOpen)
                    ->color('gray')
                    ->url(fn (CafeEspecial $record) => LivretoCafes::getUrl(['mes' => $record->mes])),
                EditAction::make()->slideOver(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCafesEspeciais::route('/'),
        ];
    }

    /** @return list<string> meses com café cadastrado, do mais novo ao mais antigo */
    public static function meses(): array
    {
        return CafeEspecial::query()->distinct()->orderByDesc('mes')->pluck('mes')->all();
    }

    /** "2026-12" → "Dezembro/2026". */
    public static function rotuloMes(string $mes): string
    {
        return Formato::mes(CarbonImmutable::createFromFormat('!Y-m', $mes));
    }
}
