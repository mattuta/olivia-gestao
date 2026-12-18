<?php

namespace App\Filament\Resources\Maquininhas;

use App\Domain\Indices\ComparadorMaquininhas;
use App\Domain\Indices\ModalidadePagamento;
use App\Filament\Resources\Maquininhas\Pages\ManageMaquininhas;
use App\Filament\Support\CampoPercentual;
use App\Filament\Support\SoDono;
use App\Models\Maquininha;
use App\Support\Formato;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use InvalidArgumentException;
use UnitEnum;

class MaquininhaResource extends Resource
{
    use SoDono;

    protected static ?string $model = Maquininha::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    protected static string|UnitEnum|null $navigationGroup = 'Financeiro';

    protected static ?string $modelLabel = 'maquininha';

    protected static ?string $pluralModelLabel = 'maquininhas';

    protected static ?string $recordTitleAttribute = 'nome';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nome')
                    ->label('Empresa')
                    ->placeholder('InfinitePay, Stone, SumUp…')
                    ->required()
                    ->maxLength(255),
                TextInput::make('plano')
                    ->placeholder('Ex.: Na hora, D+1, Top')
                    ->maxLength(255),
                Section::make('Taxas')
                    ->description('Do plano, como a empresa divulga. Pix na maquininha: 0% se for grátis.')
                    ->columns(4)
                    ->columnSpanFull()
                    ->schema(collect(ModalidadePagamento::daMaquininha())->map(fn (ModalidadePagamento $modalidade) => CampoPercentual::make('taxa_'.$modalidade->value)
                        ->label($modalidade === ModalidadePagamento::Parcelado ? 'Crédito parcelado (média)' : $modalidade->rotulo())
                        ->required()
                        ->default(0)
                        ->minValue(0)
                        ->maxValue(100))->all()),
                Section::make('Custos fixos')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('mensalidade')
                            ->label('Mensalidade / aluguel')
                            ->numeric()
                            ->prefix('R$')
                            ->suffix('/mês')
                            ->default(0)
                            ->required()
                            ->rules(['gte:0']),
                        TextInput::make('preco_maquina')
                            ->label('Preço da máquina')
                            ->numeric()
                            ->prefix('R$')
                            ->default(0)
                            ->required()
                            ->rules(['gte:0'])
                            ->live(onBlur: true),
                        TextInput::make('meses_diluir')
                            ->label('Diluir o preço em')
                            ->suffix('meses')
                            ->integer()
                            ->minValue(1)
                            ->required(fn (Get $get) => is_numeric($get('preco_maquina')) && (float) $get('preco_maquina') > 0)
                            ->helperText('Quanto tempo espera usar a máquina (ex.: 12 ou 24).'),
                    ]),
                TextInput::make('prazo_recebimento')
                    ->label('Prazo para receber')
                    ->placeholder('Na hora, D+1, D+30…')
                    ->maxLength(255),
                DatePicker::make('consultado_em')
                    ->label('Taxas consultadas em')
                    ->default(now()),
                Toggle::make('atual')
                    ->label('É a que uso hoje')
                    ->helperText('Na comparação, as outras mostram quanto economizariam em relação a ela.'),
                Toggle::make('ativo')
                    ->label('Entra na comparação')
                    ->default(true),
                Textarea::make('observacoes')
                    ->label('Observações')
                    ->placeholder('Condições do plano, faixa de faturamento exigida, link…')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('nome')
            ->columns([
                TextColumn::make('nome')
                    ->label('Empresa')
                    ->description(fn (Maquininha $record) => $record->plano)
                    ->searchable()
                    ->sortable(),
                ...collect(ModalidadePagamento::daMaquininha())->map(fn (ModalidadePagamento $modalidade) => TextColumn::make('taxa_'.$modalidade->value)
                    ->label(match ($modalidade) {
                        ModalidadePagamento::Debito => 'Débito',
                        ModalidadePagamento::Credito => 'Crédito',
                        ModalidadePagamento::Parcelado => 'Parcelado',
                        default => 'Pix',
                    })
                    ->sortable()
                    ->state(fn (Maquininha $record) => Formato::percentual($record->taxa($modalidade), 2)))->all(),
                TextColumn::make('custo_fixo')
                    ->label('Fixo/mês')
                    ->state(fn (Maquininha $record) => self::custoFixo($record)),
                TextColumn::make('prazo_recebimento')
                    ->label('Recebe')
                    ->placeholder('—'),
                TextColumn::make('consultado_em')
                    ->label('Consultado')
                    ->date('d/m/Y')
                    ->placeholder('—')
                    ->sortable(),
                IconColumn::make('atual')
                    ->label('Atual')
                    ->boolean(),
                IconColumn::make('ativo')
                    ->label('Compara')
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
            'index' => ManageMaquininhas::route('/'),
        ];
    }

    /** "R$ 19,90" (mensalidade + máquina diluída) ou "—" sem custo fixo. */
    private static function custoFixo(Maquininha $maquininha): string
    {
        try {
            $fixo = ComparadorMaquininhas::custoFixo($maquininha->paraDados());
        } catch (InvalidArgumentException) {
            return 'informe os meses';
        }

        return $fixo->isZero() ? '—' : Formato::moeda($fixo);
    }
}
