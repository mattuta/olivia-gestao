<?php

namespace App\Filament\Resources\Produtos\Schemas;

use App\Domain\Custos\DadosCustoAdicional;
use App\Domain\Custos\DadosProduto;
use App\Domain\Custos\ResultadoProduto;
use App\Filament\Fichas\ComponentesFicha;
use App\Models\Configuracao;
use App\Models\Produto;
use App\Services\CustoFichaService;
use App\Support\Formato;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Closure;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Livewire\Component as Livewire;

class ProdutoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(4)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('nome')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->columnSpan(2),
                        TextInput::make('categoria')
                            ->datalist(fn () => Produto::query()->whereNotNull('categoria')->distinct()->orderBy('categoria')->pluck('categoria')->all())
                            ->placeholder('Bebidas quentes, Salgados, Doces…'),
                        TextInput::make('porcao_descricao')
                            ->label('Porção')
                            ->placeholder('100 ml, 1 fatia…'),
                        TextInput::make('preco_venda')
                            ->label('Preço de venda')
                            ->prefix('R$')
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->live(onBlur: true),
                        TextInput::make('cmv_alvo')
                            ->label('CMV alvo')
                            ->suffix('%')
                            ->numeric()
                            ->required()
                            ->rules(['between:5,95'])
                            ->default(fn () => self::paraPercentual(Configuracao::valor(Configuracao::CMV_ALVO_PADRAO)))
                            ->formatStateUsing(fn (?string $state) => $state === null ? null : self::paraPercentual($state))
                            ->dehydrateStateUsing(fn ($state) => self::paraFracao($state))
                            ->live(onBlur: true),
                        TextInput::make('rendimento')
                            ->numeric()
                            ->default('1')
                            ->required()
                            ->rules(['gt:0'])
                            ->helperText('Mais que 1 quando a ficha é de um lote (1 assadeira = 12 fatias).')
                            ->live(onBlur: true),
                        Toggle::make('ativo')
                            ->default(true)
                            ->inline(false),
                        Toggle::make('producao_antecipada')
                            ->label('Produzido antes de abrir')
                            ->helperText('Entra na sugestão de produção do dia.')
                            ->inline(false),
                    ]),
                Section::make('Componentes')
                    ->columnSpanFull()
                    ->schema([
                        ComponentesFicha::repeater(fn (Get $get, Livewire $livewire) => self::regraFicha($get, $livewire)),
                    ]),
                Section::make('Custos adicionais por unidade')
                    ->description('Ex.: água + energia. Valor fixo em R$ por unidade vendida.')
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('custosAdicionais')
                            ->hiddenLabel()
                            ->relationship()
                            ->defaultItems(0)
                            ->addActionLabel('Adicionar custo adicional')
                            ->columns(6)
                            ->schema([
                                TextInput::make('descricao')
                                    ->label('Descrição')
                                    ->required()
                                    ->columnSpan(3),
                                TextInput::make('valor')
                                    ->prefix('R$')
                                    ->numeric()
                                    ->required()
                                    ->minValue(0)
                                    ->live(onBlur: true)
                                    ->columnSpan(2),
                                Toggle::make('entra_no_cmv')
                                    ->label('Entra no CMV')
                                    ->default(true)
                                    ->live()
                                    ->inline(false),
                            ]),
                    ]),
                Section::make('Resultado')
                    ->columnSpanFull()
                    ->columns(3)
                    ->schema(self::quadroResultado()),
                Section::make('Modo de preparo / montagem')
                    ->columnSpanFull()
                    ->collapsible()
                    ->schema([
                        Textarea::make('modo_preparo')
                            ->hiddenLabel()
                            ->rows(5),
                    ]),
            ]);
    }

    /** @return array<int, Text> */
    private static function quadroResultado(): array
    {
        $item = fn (string $rotulo, Closure $valor) => Text::make(function (Get $get, Livewire $livewire) use ($rotulo, $valor) {
            $resultado = self::simular($get, $livewire);

            return $resultado instanceof ResultadoProduto ? "{$rotulo}: {$valor($resultado)}" : null;
        });

        return [
            $item('Custo unitário', fn (ResultadoProduto $r) => Formato::moeda($r->custoUnitario, 4)),
            $item('CMV', fn (ResultadoProduto $r) => $r->cmvPercentual === null
                ? '—'
                : Formato::percentual($r->cmvPercentual).' (alvo '.Formato::percentual($r->cmvAlvo).')'),
            $item('Status', fn (ResultadoProduto $r) => $r->status->rotulo())
                ->color(fn (Get $get, Livewire $livewire) => ($r = self::simular($get, $livewire)) instanceof ResultadoProduto ? $r->status->cor() : null)
                ->weight('bold'),
            $item('Preço sugerido', fn (ResultadoProduto $r) => $r->precoSugerido === null ? '—' : Formato::moeda($r->precoSugerido)),
            $item('Margem de contribuição', fn (ResultadoProduto $r) => Formato::moeda($r->margemContribuicao)
                .(BigDecimal::of(app(CustoFichaService::class)->taxasVenda())->isZero() ? '' : ' (já descontadas as taxas de venda)')),
            $item('Markup', fn (ResultadoProduto $r) => $r->markup === null ? '—' : Formato::numero($r->markup).'×'),
            Text::make(function (Get $get, Livewire $livewire) {
                $resultado = self::simular($get, $livewire);

                return match (true) {
                    is_string($resultado) => "Não foi possível calcular: {$resultado}",
                    $resultado instanceof ResultadoProduto && $resultado->incompleto => 'Custo incompleto: '.implode(', ', $resultado->itensSemCusto).' sem compra registrada (entra como R$ 0).',
                    default => null,
                };
            })
                ->color('warning')
                ->columnSpanFull(),
        ];
    }

    private static function candidata(Get $get, Livewire $livewire): ?DadosProduto
    {
        if (! is_numeric($get('cmv_alvo')) || ! is_numeric($get('rendimento'))) {
            return null;
        }

        return new DadosProduto(
            id: $livewire instanceof EditRecord ? $livewire->getRecord()->getKey() : 'novo',
            nome: (string) ($get('nome') ?: 'Novo produto'),
            rendimento: (string) $get('rendimento'),
            precoVenda: is_numeric($get('preco_venda')) ? (string) $get('preco_venda') : '0',
            cmvAlvo: self::paraFracao($get('cmv_alvo')),
            componentes: ComponentesFicha::doEstado($get),
            custosAdicionais: collect($get('custosAdicionais') ?? [])
                ->filter(fn (array $estado) => is_numeric($estado['valor'] ?? null))
                ->map(fn (array $estado) => new DadosCustoAdicional(
                    (string) ($estado['descricao'] ?? ''),
                    (string) $estado['valor'],
                    (bool) ($estado['entra_no_cmv'] ?? true),
                ))
                ->values()
                ->all(),
        );
    }

    public static function simular(Get $get, Livewire $livewire): ResultadoProduto|string|null
    {
        $candidata = self::candidata($get, $livewire);

        return $candidata === null ? null : app(CustoFichaService::class)->simularProduto($candidata);
    }

    private static function regraFicha(Get $get, Livewire $livewire): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($get, $livewire) {
            if (is_string($erro = self::simular($get, $livewire))) {
                $fail($erro);
            }
        };
    }

    /** 0.2500 → "25" (o formulário mostra percentual; o banco guarda fração). */
    public static function paraPercentual(?string $fracao): ?string
    {
        return $fracao === null ? null : (string) BigDecimal::of($fracao)->multipliedBy(100)->strippedOfTrailingZeros();
    }

    /** "25" → "0.2500" */
    public static function paraFracao(mixed $percentual): string
    {
        return (string) BigDecimal::of((string) $percentual)->dividedBy(100, 4, RoundingMode::HalfUp);
    }
}
