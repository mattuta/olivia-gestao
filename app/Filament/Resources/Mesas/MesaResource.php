<?php

namespace App\Filament\Resources\Mesas;

use App\Domain\Vendas\MapaSalao;
use App\Domain\Vendas\VendaInvalida;
use App\Filament\Resources\Mesas\Pages\ManageMesas;
use App\Models\Configuracao;
use App\Models\Mesa;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Mesas do salão (fase 19d): o cadastro que forma o mapa do PDV. Só o dono, só com o PDV ligado.
 */
class MesaResource extends Resource
{
    protected static ?string $model = Mesa::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = 'Sistema';

    protected static ?string $navigationLabel = 'Mesas do salão';

    protected static ?string $slug = 'sistema/mesas';

    protected static ?string $modelLabel = 'mesa';

    protected static ?string $pluralModelLabel = 'mesas do salão';

    protected static ?string $recordTitleAttribute = 'numero';

    protected static ?int $navigationSort = 6;

    public static function canAccess(): bool
    {
        return (auth()->user()?->ehDono() ?? false) && Configuracao::pdvAtivo();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('numero')
                    ->label('Número ou nome')
                    ->placeholder('ex.: 7 ou Varanda 2')
                    ->required()
                    ->maxLength(30)
                    ->rule(fn (?Mesa $record) => function (string $atributo, mixed $valor, \Closure $falha) use ($record) {
                        if (filled($valor) && Mesa::numeroEmUso((string) $valor, $record?->id)) {
                            $falha('Já existe uma mesa com este número.');
                        }
                    })
                    ->disabled(fn (?Mesa $record) => $record !== null && Mesa::temContaAberta($record->numero))
                    ->helperText(fn (?Mesa $record) => $record !== null && Mesa::temContaAberta($record->numero) ? 'Com a conta aberta, o número não muda.' : null),
                TextInput::make('area')
                    ->label('Área')
                    ->placeholder('ex.: Salão, Varanda')
                    ->maxLength(40)
                    ->datalist(fn () => self::areas())
                    ->helperText('Agrupa as mesas no mapa. Vazio = sem área.'),
                TextInput::make('lugares')
                    ->integer()
                    ->minValue(1)
                    ->maxValue(99),
                Toggle::make('ativo')
                    ->label('Aparece no mapa')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('ordem')
            ->reorderable('ordem')
            ->description('Arraste para mudar a ordem no mapa. A mesa ainda pode ser aberta por um número fora do cadastro (aparece em "Fora do mapa").')
            ->columns([
                TextColumn::make('numero')
                    ->label('Mesa')
                    ->searchable(),
                TextColumn::make('area')
                    ->label('Área')
                    ->placeholder('—'),
                TextColumn::make('lugares')
                    ->placeholder('—'),
                TextColumn::make('situacao')
                    ->label('Agora')
                    ->badge()
                    ->state(fn (Mesa $record) => MapaSalao::situacao(Mesa::temContaAberta($record->numero), $record->reserva_em, now())->rotulo())
                    ->color(fn (string $state) => match ($state) {
                        'Ocupada' => 'danger',
                        'Reservada' => 'warning',
                        default => 'success',
                    }),
                IconColumn::make('ativo')
                    ->label('No mapa')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make()
                    ->using(fn (Mesa $record, array $data, Action $action) => self::executar(fn () => tap($record)->update($data), $action)),
                DeleteAction::make()
                    ->using(fn (Mesa $record, Action $action) => self::executar(fn () => $record->delete(), $action)),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageMesas::route('/'),
        ];
    }

    /** @return list<string> áreas já usadas (sugestões) */
    public static function areas(): array
    {
        return Mesa::query()->whereNotNull('area')->distinct()->orderBy('area')->pluck('area')->all();
    }

    /** Erro de regra vira aviso e o modal continua aberto. */
    public static function executar(callable $operacao, Action $action): mixed
    {
        try {
            return $operacao();
        } catch (VendaInvalida $erro) {
            Notification::make()->danger()->title($erro->getMessage())->send();
            $action->halt();

            return null;
        }
    }

    public static function getRecordTitle(?Model $record): string
    {
        return $record ? "Mesa {$record->numero}" : 'Mesa';
    }
}
