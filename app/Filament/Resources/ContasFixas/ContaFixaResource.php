<?php

namespace App\Filament\Resources\ContasFixas;

use App\Domain\Indices\Recorrencia;
use App\Filament\Resources\ContasFixas\Pages\ManageContasFixas;
use App\Filament\Support\SoDono;
use App\Models\ContaFixa;
use App\Services\ContasPagarService;
use App\Support\Formato;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class ContaFixaResource extends Resource
{
    use SoDono;

    protected static ?string $model = ContaFixa::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Financeiro';

    protected static ?string $slug = 'contas-fixas';

    protected static ?string $modelLabel = 'conta fixa';

    protected static ?string $pluralModelLabel = 'contas fixas';

    protected static ?string $recordTitleAttribute = 'nome';

    protected static ?int $navigationSort = 1;

    public const MESES = [1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nome')
                    ->required()
                    ->maxLength(255),
                Select::make('categoria')
                    ->options(array_combine(ContaFixa::CATEGORIAS, ContaFixa::CATEGORIAS)),
                TextInput::make('valor')
                    ->numeric()
                    ->prefix('R$')
                    ->required()
                    ->rules(['gte:0']),
                Select::make('recorrencia')
                    ->label('Recorrência')
                    ->live()
                    ->options(collect(Recorrencia::cases())->mapWithKeys(fn (Recorrencia $r) => [$r->value => $r->rotulo()]))
                    ->default(Recorrencia::Mensal->value)
                    ->required()
                    ->helperText('Anual entra como valor ÷ 12 por mês. Eventual não entra na meta nem no ponto de equilíbrio.'),
                DatePicker::make('vigencia_inicio')
                    ->label('Vigente de')
                    ->default(now()->startOfMonth())
                    ->required(),
                DatePicker::make('vigencia_fim')
                    ->label('Até')
                    ->afterOrEqual('vigencia_inicio')
                    ->helperText('Vazio = sem fim. Para mudar o valor a partir de um mês, encerre esta e crie outra (ou use "Novo valor").'),
                Section::make('Vencimento e desconto')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('dia_vencimento')
                            ->label('Dia do vencimento')
                            ->integer()
                            ->minValue(1)
                            ->maxValue(31)
                            ->helperText('Dia que não existe no mês (31 em fevereiro) vira o último dia.'),
                        Select::make('mes_vencimento')
                            ->label('Mês do vencimento')
                            ->options(self::MESES)
                            ->visible(fn (Get $get) => in_array($get('recorrencia'), [Recorrencia::Anual, Recorrencia::Anual->value], true))
                            ->helperText('Vazio = mês do início da vigência.'),
                        TextInput::make('dia_desconto')
                            ->label('Desconto pagando até o dia')
                            ->integer()
                            ->minValue(1)
                            ->maxValue(fn (Get $get) => (int) ($get('dia_vencimento') ?: 31))
                            ->requiredWith('valor_com_desconto'),
                        TextInput::make('valor_com_desconto')
                            ->label('Valor com desconto')
                            ->numeric()
                            ->prefix('R$')
                            ->requiredWith('dia_desconto')
                            ->rules(['gte:0'])
                            ->lt('valor'),
                    ]),
                Toggle::make('ativo')
                    ->default(true),
                Textarea::make('observacoes')
                    ->label('Observações')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('vigencia_inicio')
            ->columns([
                TextColumn::make('nome')
                    ->searchable()
                    ->sortable()
                    ->description(fn (ContaFixa $record) => $record->observacoes),
                TextColumn::make('categoria')
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('valor')
                    ->sortable()
                    ->state(fn (ContaFixa $record) => Formato::moeda($record->valor)),
                TextColumn::make('dia_vencimento')
                    ->label('Vence')
                    ->sortable()
                    ->state(fn (ContaFixa $record) => $record->dia_vencimento === null ? null : 'dia '.$record->dia_vencimento
                        .($record->recorrencia === Recorrencia::Anual && $record->mes_vencimento ? ' de '.self::MESES[$record->mes_vencimento] : ''))
                    ->description(fn (ContaFixa $record) => $record->dia_desconto ? Formato::moeda($record->valor_com_desconto).' até dia '.$record->dia_desconto : null)
                    ->placeholder('—'),
                TextColumn::make('este_mes')
                    ->label('Este mês')
                    ->badge()
                    ->state(fn (ContaFixa $record) => app(ContasPagarService::class)->vencimento($record, today()->format('Y-m'))?->situacao->rotulo())
                    ->color(fn (ContaFixa $record) => app(ContasPagarService::class)->vencimento($record, today()->format('Y-m'))?->situacao->cor())
                    ->placeholder('não vence'),
                TextColumn::make('recorrencia')
                    ->label('Recorrência')
                    ->state(fn (ContaFixa $record) => $record->recorrencia->rotulo()),
                TextColumn::make('vigencia_inicio')
                    ->label('Vigência')
                    ->sortable()
                    ->state(fn (ContaFixa $record) => $record->vigencia_inicio->format('d/m/Y').' → '.($record->vigencia_fim?->format('d/m/Y') ?? 'sem fim')),
                IconColumn::make('ativo')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('categoria')
                    ->options(array_combine(ContaFixa::CATEGORIAS, ContaFixa::CATEGORIAS)),
                TernaryFilter::make('ativo'),
            ])
            ->recordActions([
                PagarContaAction::make()
                    ->visible(fn (ContaFixa $record) => $record->ativo),
                ReplicateAction::make()
                    ->label('Novo valor')
                    ->modalHeading('Novo valor a partir de uma data')
                    ->modalDescription('Cria uma cópia com o novo valor; a conta atual é encerrada no dia anterior.')
                    ->schema([
                        TextInput::make('valor')->numeric()->prefix('R$')->required()->rules(['gte:0']),
                        DatePicker::make('vigencia_inicio')->label('A partir de')->required(),
                    ])
                    ->excludeAttributes(['vigencia_fim'])
                    ->beforeReplicaSaved(fn (ContaFixa $replica, ContaFixa $record) => $record->update([
                        'vigencia_fim' => $replica->vigencia_inicio->subDay(),
                    ])),
                EditAction::make(),
                DeleteAction::make()
                    ->hidden(fn (ContaFixa $record) => $record->pagamentos()->exists()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageContasFixas::route('/'),
        ];
    }
}
