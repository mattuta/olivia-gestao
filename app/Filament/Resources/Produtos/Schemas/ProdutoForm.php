<?php

namespace App\Filament\Resources\Produtos\Schemas;

use App\Domain\Custos\CalculadoraComposicao;
use App\Domain\Custos\DadosCustoAdicional;
use App\Domain\Custos\DadosProduto;
use App\Domain\Custos\ResultadoProduto;
use App\Domain\Vendas\SetorPreparo;
use App\Filament\Fichas\ComponentesFicha;
use App\Filament\Fichas\ResumoFicha;
use App\Models\Configuracao;
use App\Models\Produto;
use App\Services\CustoFichaService;
use App\Support\Formato;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Closure;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Livewire\Component as Livewire;

class ProdutoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([ResumoFicha::layout([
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
                        TextInput::make('subcategoria')
                            ->datalist(fn () => Produto::query()->whereNotNull('subcategoria')->distinct()->orderBy('subcategoria')->pluck('subcategoria')->all())
                            ->placeholder('Opcional: Pães de queijo, Roscas…')
                            ->helperText('No Cardápio da loja vira subtítulo dentro da categoria.'),
                        Select::make('setor_preparo')
                            ->label('Preparo')
                            ->options(SetorPreparo::opcoes())
                            ->default(SetorPreparo::Cozinha->value)
                            ->selectablePlaceholder(false)
                            ->required()
                            ->helperText('No PDV, a comanda que recebe este produto. Nenhum = sai pronto, sem comanda.'),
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
                            ->helperText('Quantas vendas saem de tudo o que está na ficha: o custo dos componentes é dividido por ele. Porção montada (ex.: 5 pães de queijo) = 1; mais que 1 só para lote (1 assadeira = 12 fatias).')
                            ->live(onBlur: true),
                        Toggle::make('ativo')
                            ->default(true)
                            ->inline(false),
                        Toggle::make('no_cardapio')
                            ->label('Cardápio')
                            ->helperText('Está no cardápio (livro verde na lista).')
                            ->inline(false),
                        Toggle::make('eh_porcao')
                            ->label('É porção')
                            ->helperText('Desligado = vendido por unidade. No cardápio, as unidades vêm antes das porções.')
                            ->inline(false),
                        Toggle::make('producao_antecipada')
                            ->label('Produzido antes de abrir')
                            ->helperText('Entra na sugestão de produção do dia.')
                            ->inline(false),
                        TextInput::make('validade_dias')
                            ->label('Validade (dias)')
                            ->helperText('Opcional. Quantos dias dura depois de feito; preenche a validade ao registrar a produção (Estoque → Validades).')
                            ->integer()
                            ->minValue(0)
                            ->maxValue(365)
                            ->suffix('dias'),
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
                Section::make('Modo de preparo / montagem')
                    ->columnSpanFull()
                    ->collapsible()
                    ->schema([
                        Textarea::make('modo_preparo')
                            ->hiddenLabel()
                            ->rows(5),
                    ]),
            ], fn (Get $get, Livewire $livewire) => self::resumo($get, $livewire))]);
    }

    /** Composição do custo e números do produto para o card "Resumo". */
    private static function resumo(Get $get, Livewire $livewire): array
    {
        $candidata = self::candidata($get, $livewire);
        $resultado = $candidata === null ? null : app(CustoFichaService::class)->simularProduto($candidata);

        if (! $resultado instanceof ResultadoProduto) {
            return ['mensagem' => is_string($resultado)
                ? "Não foi possível calcular: {$resultado}"
                : 'Informe o CMV alvo e o rendimento para calcular o custo.'];
        }

        $taxas = BigDecimal::of(app(CustoFichaService::class)->taxasVenda());

        return [
            'composicao' => CalculadoraComposicao::doProduto($resultado, $candidata->rendimento, $candidata->custosAdicionais),
            'indicadores' => [
                ['rotulo' => 'Custo unitário', 'valor' => Formato::moeda($resultado->custoUnitario)],
                ['rotulo' => 'CMV', 'valor' => $resultado->cmvPercentual === null ? '—' : Formato::percentual($resultado->cmvPercentual), 'nota' => 'alvo '.Formato::percentual($resultado->cmvAlvo)],
                ['rotulo' => 'Status', 'valor' => $resultado->status->rotulo(), 'cor' => $resultado->status->cor()],
                ['rotulo' => 'Preço sugerido', 'valor' => $resultado->precoSugerido === null ? '—' : Formato::moeda($resultado->precoSugerido)],
                ['rotulo' => 'Margem de contribuição', 'valor' => Formato::moeda($resultado->margemContribuicao), 'nota' => $taxas->isZero() ? null : 'já descontadas as taxas de venda'],
                ['rotulo' => 'Markup', 'valor' => $resultado->markup === null ? '—' : Formato::numero($resultado->markup).'×'],
            ],
            'avisos' => array_values(array_filter([
                $resultado->incompleto
                    ? 'Custo incompleto: '.implode(', ', $resultado->itensSemCusto).' sem compra registrada (entra como R$ 0).'
                    : null,
                $resultado->itensProjetados !== []
                    ? 'Custo projetado: '.implode(', ', $resultado->itensProjetados).' ainda sem compra (entra pelo preço estimado).'
                    : null,
                // O custo das linhas é do lote inteiro; sem este aviso o preço sugerido parece menor que o custo
                BigDecimal::of($candidata->rendimento)->isEqualTo(1)
                    ? null
                    : 'Rendimento '.Formato::quantidade($candidata->rendimento).': os componentes ('.Formato::moeda($resultado->custoComponentes)
                        .' nas linhas) são divididos por '.Formato::quantidade($candidata->rendimento).' — cada venda custa '.Formato::moeda($resultado->custoUnitario)
                        .'. Se a ficha já é uma porção, use rendimento 1.',
            ])),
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
