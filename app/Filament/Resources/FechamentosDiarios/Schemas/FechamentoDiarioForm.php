<?php

namespace App\Filament\Resources\FechamentosDiarios\Schemas;

use App\Domain\Indices\Calendario;
use App\Domain\Indices\DestinoSobra;
use App\Models\FechamentoDiario;
use App\Models\MeioPagamento;
use App\Models\Produto;
use App\Services\IndicesService;
use App\Support\Formato;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class FechamentoDiarioForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(['default' => 2, 'md' => 4])
                    ->columnSpanFull()
                    ->schema([
                        DatePicker::make('data')
                            ->default(fn () => today())
                            ->minDate(fn () => auth()->user()?->ehDono() ? null : today()->subDay())
                            ->helperText(fn () => auth()->user()?->ehDono() ? null : 'Você pode lançar hoje ou ontem.')
                            ->required()
                            ->live()
                            ->rules([fn (?FechamentoDiario $record) => function (string $atributo, mixed $valor, Closure $falha) use ($record) {
                                $existe = FechamentoDiario::query()
                                    ->whereDate('data', $valor)
                                    ->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))
                                    ->exists();

                                if ($existe) {
                                    $falha('Este dia já tem fechamento lançado.');
                                }
                            }]),
                        TextInput::make('faturamento_total')
                            ->label('Faturamento')
                            ->numeric()
                            ->prefix('R$')
                            ->required()
                            ->minValue(0)
                            ->live(onBlur: true)
                            ->helperText('Preenchido com a soma dos meios de pagamento; pode corrigir.'),
                        TextInput::make('num_vendas')
                            ->label('Atendimentos')
                            ->integer()
                            ->minValue(0)
                            ->live(onBlur: true),
                        TextInput::make('horas_abertas')
                            ->label('Horas aberto')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(24),
                        Text::make(fn (Get $get) => self::resumo($get))
                            ->weight('bold')
                            ->columnSpanFull(),
                    ]),
                Section::make('Por meio de pagamento')
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('pagamentos')
                            ->hiddenLabel()
                            ->relationship()
                            ->default(fn () => MeioPagamento::query()->where('ativo', true)->orderBy('nome')->get()
                                ->map(fn (MeioPagamento $meio) => ['meio_pagamento_id' => $meio->id, 'valor' => null])
                                ->all())
                            ->addActionLabel('Adicionar meio de pagamento')
                            ->columns(2)
                            ->mutateRelationshipDataBeforeCreateUsing(fn (array $data) => [...$data, 'valor' => $data['valor'] ?: '0'])
                            ->mutateRelationshipDataBeforeSaveUsing(fn (array $data) => [...$data, 'valor' => $data['valor'] ?: '0'])
                            ->schema([
                                Select::make('meio_pagamento_id')
                                    ->label('Meio')
                                    ->options(fn () => MeioPagamento::query()->orderBy('nome')->pluck('nome', 'id'))
                                    ->required()
                                    ->distinct()
                                    ->disableOptionsWhenSelectedInSiblingRepeaterItems(),
                                TextInput::make('valor')
                                    ->numeric()
                                    ->prefix('R$')
                                    ->minValue(0)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn (Get $get, Set $set, $old, $state) => self::preencherFaturamento($get, $set, $old, $state)),
                            ]),
                    ]),
                Section::make('Vendas por produto (opcional)')
                    ->description('Alimenta o mix de vendas do mês (período automático em CMV geral).')
                    ->collapsible()
                    ->collapsed(fn (?FechamentoDiario $record) => ! $record?->vendas()->exists())
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('vendas')
                            ->hiddenLabel()
                            ->relationship()
                            ->defaultItems(0)
                            ->addActionLabel('Adicionar produto')
                            ->columns(['default' => 3])
                            ->schema([
                                self::selectProduto()->columnSpan(2),
                                TextInput::make('quantidade')
                                    ->label('Qtd.')
                                    ->numeric()
                                    ->required()
                                    ->minValue(0),
                            ]),
                    ]),
                Section::make('Produção e sobras (opcional)')
                    ->description('Itens feitos antes de abrir: quanto foi produzido, quanto sobrou e o destino.')
                    ->collapsible()
                    ->collapsed(fn (?FechamentoDiario $record) => ! $record?->sobras()->exists())
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('sobras')
                            ->hiddenLabel()
                            ->relationship()
                            ->defaultItems(0)
                            ->addActionLabel('Adicionar item')
                            ->columns(['default' => 2, 'md' => 4])
                            ->schema([
                                self::selectProduto(),
                                TextInput::make('produzido')
                                    ->numeric()
                                    ->minValue(0)
                                    ->default(0),
                                TextInput::make('sobra')
                                    ->numeric()
                                    ->required()
                                    ->minValue(0),
                                Select::make('destino')
                                    ->options(collect(DestinoSobra::cases())->mapWithKeys(fn (DestinoSobra $d) => [$d->value => $d->rotulo()]))
                                    ->default(DestinoSobra::Descarte->value)
                                    ->required(),
                            ]),
                    ]),
                Textarea::make('observacoes')
                    ->label('Observações')
                    ->columnSpanFull(),
            ]);
    }

    private static function selectProduto(): Select
    {
        return Select::make('produto_id')
            ->label('Produto')
            ->options(fn () => Produto::query()->where('ativo', true)->orderBy('nome')->pluck('nome', 'id'))
            ->searchable()
            ->required()
            ->distinct()
            ->disableOptionsWhenSelectedInSiblingRepeaterItems();
    }

    /** "Sábado · meta R$ 517,34 · 97,0% da meta · ticket R$ 18,40 · meios somam R$ 500,00 (faltam R$ 2,00)" */
    private static function resumo(Get $get): ?string
    {
        if (! $get('data')) {
            return null;
        }

        $data = CarbonImmutable::parse($get('data'));
        $dia = collect(app(IndicesService::class)->doMes($data->year, $data->month)->metasPorDia)
            ->first(fn (array $dia) => $dia['data']->format('Y-m-d') === $data->toDateString());

        $partes = [Calendario::NOMES_DIAS[$data->dayOfWeek]];
        $faturamento = is_numeric($get('faturamento_total')) ? BigDecimal::of($get('faturamento_total')) : null;

        if ($dia === null) {
            $partes[] = 'dia fora do calendário (sem meta)';
        } elseif ($dia['meta']) {
            $partes[] = 'meta '.Formato::moeda($dia['meta']);

            if ($faturamento && $dia['meta']->isPositive()) {
                $partes[] = Formato::percentual($faturamento->dividedBy($dia['meta'], 10, RoundingMode::HalfUp)).' da meta';
            }
        }

        if ($faturamento && (int) $get('num_vendas') > 0) {
            $partes[] = 'ticket '.Formato::moeda($faturamento->dividedBy((int) $get('num_vendas'), 10, RoundingMode::HalfUp));
        }

        $meios = self::somaPagamentos($get('pagamentos') ?? []);

        if ($faturamento && BigDecimal::of($meios)->isPositive() && ! $faturamento->isEqualTo($meios)) {
            $partes[] = 'meios somam '.Formato::moeda($meios).' (diferença '.Formato::moeda($faturamento->minus($meios)).')';
        }

        return implode(' · ', $partes);
    }

    /**
     * Preenche o faturamento com a soma dos meios enquanto ele estiver vazio ou igual à soma anterior;
     * se foi digitado outro valor, não mexe (a prévia mostra a diferença).
     */
    private static function preencherFaturamento(Get $get, Set $set, mixed $antigo, mixed $novo): void
    {
        $soma = BigDecimal::of(self::somaPagamentos($get('../../pagamentos') ?? []));
        $somaAnterior = $soma->minus(is_numeric($novo) ? (string) $novo : '0')->plus(is_numeric($antigo) ? (string) $antigo : '0');
        $faturamento = $get('../../faturamento_total');

        if (! is_numeric($faturamento) || BigDecimal::of((string) $faturamento)->isEqualTo($somaAnterior)) {
            $set('../../faturamento_total', (string) $soma);
        }
    }

    private static function somaPagamentos(array $pagamentos): string
    {
        return (string) BigDecimal::sum('0', ...array_map(
            fn ($pagamento) => is_numeric($pagamento['valor'] ?? null) ? (string) $pagamento['valor'] : '0',
            array_values($pagamentos),
        ));
    }
}
