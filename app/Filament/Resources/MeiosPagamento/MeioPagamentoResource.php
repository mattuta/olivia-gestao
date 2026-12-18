<?php

namespace App\Filament\Resources\MeiosPagamento;

use App\Domain\Indices\CalculadoraIndices;
use App\Domain\Indices\ModalidadePagamento;
use App\Filament\Resources\MeiosPagamento\Pages\ManageMeiosPagamento;
use App\Filament\Support\CampoPercentual;
use App\Filament\Support\SoDono;
use App\Models\MeioPagamento;
use App\Services\IndicesService;
use App\Support\Formato;
use BackedEnum;
use Brick\Math\BigDecimal;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class MeioPagamentoResource extends Resource
{
    use SoDono;

    protected static ?string $model = MeioPagamento::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static string|UnitEnum|null $navigationGroup = 'Financeiro';

    protected static ?string $slug = 'meios-pagamento';

    protected static ?string $modelLabel = 'meio de pagamento';

    protected static ?string $pluralModelLabel = 'meios de pagamento';

    protected static ?string $recordTitleAttribute = 'nome';

    protected static ?int $navigationSort = 3;

    /** Janela da participação real (dias para trás a partir de hoje). */
    public const DIAS_REAL = 90;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nome')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                Select::make('modalidade')
                    ->options(collect(ModalidadePagamento::cases())->mapWithKeys(fn (ModalidadePagamento $m) => [$m->value => $m->rotulo()]))
                    ->required(fn (string $operation) => $operation === 'edit')
                    ->placeholder('Pelo nome')
                    ->helperText('Para o comparador de maquininhas saber quanto passa em cada modalidade. Vazio: pelo nome (débito, crédito, Pix; senão, fora da maquininha).'),
                CampoPercentual::make('taxa_percentual')
                    ->label('Taxa')
                    ->required()
                    ->minValue(0)
                    ->maxValue(100),
                CampoPercentual::make('participacao_estimada')
                    ->label('Participação no faturamento')
                    ->required()
                    ->minValue(0)
                    ->maxValue(100)
                    ->helperText('Quanto do faturamento passa por este meio. A soma dos ativos deve dar 100%.'),
                Toggle::make('ativo')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('nome')
            ->description(fn () => self::resumo())
            ->columns([
                TextColumn::make('nome')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('modalidade')
                    ->state(fn (MeioPagamento $record) => $record->modalidade?->rotulo()),
                TextColumn::make('taxa_percentual')
                    ->label('Taxa')
                    ->sortable()
                    ->state(fn (MeioPagamento $record) => Formato::percentual($record->taxa_percentual, 2)),
                TextColumn::make('participacao_estimada')
                    ->label('Participação')
                    ->sortable()
                    ->state(fn (MeioPagamento $record) => Formato::percentual($record->participacao_estimada)),
                TextColumn::make('participacao_real')
                    ->label('Real ('.self::DIAS_REAL.' dias)')
                    ->state(fn (MeioPagamento $record) => self::participacaoReal($record))
                    ->placeholder('—')
                    ->tooltip('Pelo que os fechamentos do dia receberam. Use o botão "Usar participação real" para trocar a estimada.'),
                IconColumn::make('ativo')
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
            'index' => ManageMeiosPagamento::route('/'),
        ];
    }

    /** @return array{participacoes: array<int, BigDecimal>, fechamentos: int, inativos: list<string>} */
    public static function reais(): array
    {
        return once(fn () => app(IndicesService::class)->participacoesReais(self::DIAS_REAL));
    }

    private static function participacaoReal(MeioPagamento $meio): ?string
    {
        $real = self::reais()['participacoes'][$meio->id] ?? null;

        return $real === null ? null : Formato::percentual($real);
    }

    /** "Taxa média: 1,15% · participações somam 100,0%" (com aviso quando não somam 100%). */
    public static function resumo(): string
    {
        $meios = MeioPagamento::query()->where('ativo', true)->get()->map->paraDados();
        $soma = CalculadoraIndices::somaParticipacoes($meios);

        return 'Taxa média: '.Formato::percentual(CalculadoraIndices::taxaMedia($meios), 2)
            .' · participações somam '.Formato::percentual($soma)
            .($soma->isEqualTo(1) ? '' : ' — atenção: deveria dar 100%');
    }
}
