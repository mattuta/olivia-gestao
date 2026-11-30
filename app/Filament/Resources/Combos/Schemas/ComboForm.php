<?php

namespace App\Filament\Resources\Combos\Schemas;

use App\Domain\Custos\CalculadoraCombo;
use App\Domain\Custos\CalculadoraComposicao;
use App\Domain\Custos\CalculoInvalido;
use App\Domain\Custos\DadosCombo;
use App\Domain\Custos\ResultadoCombo;
use App\Filament\Fichas\ResumoFicha;
use App\Filament\Resources\Produtos\Schemas\ProdutoForm;
use App\Models\Configuracao;
use App\Models\Produto;
use App\Services\CustoFichaService;
use App\Support\Formato;
use Brick\Math\BigDecimal;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class ComboForm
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
                        TextInput::make('preco_venda')
                            ->label('Preço do combo')
                            ->prefix('R$')
                            ->numeric()
                            ->minValue(0)
                            ->helperText('Vazio = ainda sem preço: veja o preço sugerido no Resumo.')
                            ->dehydrateStateUsing(fn ($state) => blank($state) ? '0' : $state)
                            ->formatStateUsing(fn (?string $state) => $state !== null && BigDecimal::of($state)->isZero() ? null : $state)
                            ->live(onBlur: true),
                        TextInput::make('cmv_alvo')
                            ->label('CMV alvo')
                            ->suffix('%')
                            ->numeric()
                            ->required()
                            ->rules(['between:5,95'])
                            ->default(fn () => ProdutoForm::paraPercentual(Configuracao::valor(Configuracao::CMV_ALVO_PADRAO)))
                            ->formatStateUsing(fn (?string $state) => $state === null ? null : ProdutoForm::paraPercentual($state))
                            ->dehydrateStateUsing(fn ($state) => ProdutoForm::paraFracao($state))
                            ->live(onBlur: true),
                        Toggle::make('ativo')
                            ->default(true)
                            ->inline(false),
                    ]),
                Section::make('Produtos do combo')
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('itens')
                            ->hiddenLabel()
                            ->relationship()
                            ->orderColumn('ordem')
                            ->defaultItems(0)
                            ->minItems(1)
                            ->validationMessages(['min' => 'Adicione ao menos um produto.'])
                            ->addActionLabel('Adicionar produto')
                            ->columns(12)
                            ->schema([
                                Select::make('produto_id')
                                    ->label('Produto')
                                    ->options(fn () => Produto::query()->orderBy('nome')->get()
                                        ->mapWithKeys(fn (Produto $produto) => [$produto->id => $produto->nome.($produto->ativo ? '' : ' — inativo')])
                                        ->all())
                                    ->searchable()
                                    ->required()
                                    ->distinct()
                                    ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                    ->live()
                                    ->columnSpan(6),
                                TextInput::make('quantidade')
                                    ->numeric()
                                    ->default('1')
                                    ->required()
                                    ->rules(['gt:0'])
                                    ->live(onBlur: true)
                                    ->columnSpan(2),
                                Text::make(fn (Get $get) => self::textoLinha($get))
                                    ->columnSpan(4),
                            ]),
                    ]),
                Section::make('Observações')
                    ->columnSpanFull()
                    ->collapsible()
                    ->schema([
                        Textarea::make('observacoes')
                            ->hiddenLabel()
                            ->rows(3),
                    ]),
            ], fn (Get $get) => self::resumo($get))]);
    }

    /** Composição do custo e números do combo para o card "Resumo". */
    private static function resumo(Get $get): array
    {
        $resultado = self::simular($get);

        if (! $resultado instanceof ResultadoCombo) {
            return ['mensagem' => $resultado ?? 'Adicione os produtos e informe o CMV alvo para calcular.'];
        }

        $taxas = BigDecimal::of(app(CustoFichaService::class)->taxasVenda());
        $semPreco = ! $resultado->precoVenda->isPositive();
        $diferenca = $resultado->margemContribuicao->minus($resultado->margemAvulsa);

        return [
            'composicao' => CalculadoraComposicao::doCombo($resultado),
            'indicadores' => [
                ['rotulo' => 'Custo do combo', 'valor' => Formato::moeda($resultado->custo, 4)],
                ['rotulo' => 'Preço avulso', 'valor' => Formato::moeda($resultado->precoAvulso), 'nota' => 'os produtos vendidos separados'],
                ['rotulo' => 'CMV', 'valor' => $resultado->cmvPercentual === null ? '—' : Formato::percentual($resultado->cmvPercentual), 'nota' => 'alvo '.Formato::percentual($resultado->cmvAlvo)],
                ['rotulo' => 'Status', 'valor' => $resultado->status->rotulo(), 'cor' => $resultado->status->cor()],
                ['rotulo' => 'Preço sugerido', 'valor' => $resultado->precoSugerido === null ? '—' : Formato::moeda($resultado->precoSugerido)],
                ['rotulo' => 'Desconto', 'valor' => $semPreco || $resultado->desconto === null ? '—' : Formato::percentual($resultado->desconto), 'nota' => 'sobre o preço avulso'],
                [
                    'rotulo' => 'Desconto máximo',
                    'valor' => match (true) {
                        $resultado->descontoMaximo === null => '—',
                        ! $resultado->descontoMaximo->isPositive() => 'nenhum',
                        default => Formato::percentual($resultado->descontoMaximo),
                    },
                    'nota' => 'sem passar do CMV alvo',
                ],
                ['rotulo' => 'Markup', 'valor' => $resultado->markup === null || $semPreco ? '—' : Formato::numero($resultado->markup).'×'],
                [
                    'rotulo' => 'Margem de contribuição',
                    'valor' => $semPreco ? '—' : Formato::moeda($resultado->margemContribuicao),
                    'nota' => $taxas->isZero() ? null : 'já descontadas as taxas de venda',
                ],
                [
                    'rotulo' => 'Margem avulsa',
                    'valor' => Formato::moeda($resultado->margemAvulsa),
                    'nota' => $semPreco ? 'os produtos vendidos separados' : 'o combo dá '.Formato::moeda($diferenca->abs()).($diferenca->isNegative() ? ' a menos' : ' a mais'),
                ],
            ],
            'avisos' => array_values(array_filter([
                $resultado->incompleto
                    ? 'Custo incompleto: '.implode(', ', $resultado->itensSemCusto).' com insumo sem compra registrada (entra como R$ 0).'
                    : null,
                ($inativos = self::produtosInativos($get)) === []
                    ? null
                    : 'Produto inativo no combo: '.implode(', ', $inativos).'.',
            ])),
        ];
    }

    public static function simular(Get $get): ResultadoCombo|string|null
    {
        $estados = collect($get('itens') ?? [])
            ->filter(fn (array $estado) => filled($estado['produto_id'] ?? null) && is_numeric($estado['quantidade'] ?? null));

        if ($estados->isEmpty() || ! is_numeric($get('cmv_alvo'))) {
            return null;
        }

        $produtos = Produto::query()->whereKey($estados->pluck('produto_id')->all())->get()->keyBy('id');

        $dados = new DadosCombo(
            nome: (string) ($get('nome') ?: 'Novo combo'),
            precoVenda: is_numeric($get('preco_venda')) ? (string) $get('preco_venda') : '0',
            cmvAlvo: ProdutoForm::paraFracao($get('cmv_alvo')),
            itens: $estados
                ->filter(fn (array $estado) => $produtos->has($estado['produto_id']))
                ->map(fn (array $estado) => $produtos[$estado['produto_id']]->paraItemCombo((string) $estado['quantidade']))
                ->values()
                ->all(),
        );

        try {
            return CalculadoraCombo::calcular($dados, app(CustoFichaService::class)->taxasVenda());
        } catch (CalculoInvalido $erro) {
            return $erro->getMessage();
        }
    }

    /** "custo R$ 1,2345 · avulso R$ 7,00" da linha (quantidade × produto). */
    private static function textoLinha(Get $get): ?string
    {
        $produto = filled($get('produto_id')) ? Produto::find($get('produto_id')) : null;

        if ($produto === null || ! is_numeric($get('quantidade'))) {
            return null;
        }

        $quantidade = $get('quantidade');

        return 'custo '.Formato::moeda(BigDecimal::of($produto->custo_unitario ?? '0')->multipliedBy($quantidade), 4)
            .' · avulso '.Formato::moeda(BigDecimal::of($produto->preco_venda ?? '0')->multipliedBy($quantidade))
            .($produto->custo_incompleto ? ' (custo incompleto)' : '');
    }

    /** @return list<string> */
    private static function produtosInativos(Get $get): array
    {
        $ids = collect($get('itens') ?? [])->pluck('produto_id')->filter()->all();

        return Produto::query()->whereKey($ids)->where('ativo', false)->orderBy('nome')->pluck('nome')->all();
    }
}
