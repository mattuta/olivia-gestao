<?php

namespace App\Filament\Pages;

use App\Domain\Vendas\CalculadoraVenda;
use App\Domain\Vendas\ResultadoVenda;
use App\Domain\Vendas\VendaInvalida;
use App\Filament\Support\SoComPdv;
use App\Models\Caixa;
use App\Models\Combo;
use App\Models\Configuracao;
use App\Models\MeioPagamento;
use App\Models\Produto;
use App\Services\VendaService;
use App\Support\Formato;
use BackedEnum;
use Brick\Math\BigDecimal;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

/**
 * Tela de venda do balcão: grade de produtos e combos, carrinho, desconto, cortesia e recebimento com troco.
 * O carrinho fica na tela; a venda só é gravada ao receber (já paga).
 */
class VenderPdv extends Page
{
    use SoComPdv;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static string|UnitEnum|null $navigationGroup = 'Dia a dia';

    protected static ?string $navigationLabel = 'Vender';

    protected static ?string $title = 'Vender';

    protected static ?string $slug = 'pdv/vender';

    protected static ?int $navigationSort = -2;

    protected string $view = 'filament.pages.vender-pdv';

    /** @var list<array{tipo: string, id: int, quantidade: string, desconto: string, observacao: string}> */
    public array $carrinho = [];

    public string $descontoVenda = '';

    /** 'valor' (R$) ou 'percentual' (% do subtotal) */
    public string $tipoDescontoVenda = 'valor';

    /** @var array<int, array{valor: string, recebido: string}> meio_pagamento_id => valores digitados */
    public array $pagamentos = [];

    public ?string $categoria = null;

    public string $busca = '';

    /** Linha do carrinho com observação e desconto abertos. */
    public ?int $linhaAberta = null;

    /** Erro de regra do carrinho (desconto inválido, item indisponível), mostrado no resumo. */
    private ?string $erro = null;

    public function getTitle(): string|Htmlable
    {
        return Caixa::aberto() ? 'Vender' : 'Vender — caixa fechado';
    }

    public function adicionar(string $tipo, int $id): void
    {
        foreach ($this->carrinho as $indice => $item) {
            // mesma coisa sem observação nem desconto: soma na linha
            if ($item['tipo'] === $tipo && $item['id'] === $id && $item['observacao'] === '' && blank($item['desconto'])) {
                $this->carrinho[$indice]['quantidade'] = (string) BigDecimal::of($item['quantidade'])->plus(1);
                $this->limparPagamentos();

                return;
            }
        }

        $this->carrinho[] = ['tipo' => $tipo, 'id' => $id, 'quantidade' => '1', 'desconto' => '', 'observacao' => ''];
        $this->limparPagamentos();
    }

    public function alterarQuantidade(int $indice, int $delta): void
    {
        if (! isset($this->carrinho[$indice])) {
            return;
        }

        $nova = BigDecimal::of($this->carrinho[$indice]['quantidade'])->plus($delta);

        if ($nova->isLessThanOrEqualTo(0)) {
            $this->remover($indice);

            return;
        }

        $this->carrinho[$indice]['quantidade'] = (string) $nova;
        $this->limparPagamentos();
    }

    public function remover(int $indice): void
    {
        unset($this->carrinho[$indice]);
        $this->carrinho = array_values($this->carrinho);
        $this->linhaAberta = null;
        $this->limparPagamentos();
    }

    public function abrirLinha(int $indice): void
    {
        $this->linhaAberta = $this->linhaAberta === $indice ? null : $indice;
    }

    /** Cortesia: desconto de 100% no item (baixa o estoque, não fatura). Tocar de novo desfaz. */
    public function cortesia(int $indice): void
    {
        $linha = $this->resultado()?->linhas[$indice] ?? null;

        if ($linha === null) {
            return;
        }

        $this->carrinho[$indice]['desconto'] = $linha->liquido->isZero() ? '' : (string) $linha->bruto;
        $this->limparPagamentos();
    }

    /** Toca no meio: ele recebe o que falta pagar. */
    public function pagarCom(int $meio): void
    {
        $resultado = $this->resultado();

        if ($resultado === null) {
            return;
        }

        $outros = BigDecimal::zero();

        foreach ($this->pagamentos as $id => $pagamento) {
            if ((int) $id !== $meio && is_numeric($pagamento['valor'] ?? null)) {
                $outros = $outros->plus($pagamento['valor']);
            }
        }

        $restante = $resultado->total->minus($outros);
        $this->pagamentos[$meio] = [
            'valor' => $restante->isPositive() ? (string) $restante->toScale(2) : '',
            'recebido' => $this->pagamentos[$meio]['recebido'] ?? '',
        ];
    }

    public function tirarPagamento(int $meio): void
    {
        unset($this->pagamentos[$meio]);
    }

    /** Desconto do item muda o total: os pagamentos são refeitos. Observação não. */
    public function updatedCarrinho(mixed $valor, ?string $chave = null): void
    {
        if ($chave === null || str_ends_with($chave, '.desconto')) {
            $this->limparPagamentos();
        }
    }

    public function updatedDescontoVenda(): void
    {
        $this->limparPagamentos();
    }

    public function updatedTipoDescontoVenda(): void
    {
        $this->limparPagamentos();
    }

    public function limpar(): void
    {
        $this->reset(['carrinho', 'descontoVenda', 'tipoDescontoVenda', 'pagamentos', 'linhaAberta']);
    }

    public function receber(VendaService $vendas): void
    {
        // toque repetido depois de a venda já ter sido gravada (o carrinho foi limpo): nada a fazer
        if ($this->carrinho === []) {
            return;
        }

        $caixa = Caixa::aberto();

        if ($caixa === null) {
            Notification::make()->danger()->title(VendaInvalida::semCaixaAberto()->getMessage())->send();

            return;
        }

        try {
            ['venda' => $venda, 'troco' => $troco] = $vendas->registrar($caixa, $this->carrinho, $this->descontoVendaEmReais(), $this->pagamentosParaRegistro());
        } catch (VendaInvalida $erro) {
            Notification::make()->danger()->title($erro->getMessage())->send();

            return;
        }

        Notification::make()->success()
            ->title("Venda nº {$venda->numero}: ".Formato::moeda($venda->total))
            ->body($troco->isPositive() ? 'Troco: '.Formato::moeda($troco) : null)
            ->persistent(fn () => $troco->isPositive())
            ->send();

        $this->limpar();
    }

    private function limparPagamentos(): void
    {
        $this->pagamentos = [];
    }

    /** Desconto da venda digitado, em R$ (o % é sobre o subtotal). */
    private function descontoVendaEmReais(): string
    {
        if (! is_numeric($this->descontoVenda)) {
            return '0';
        }

        if ($this->tipoDescontoVenda !== 'percentual') {
            return $this->descontoVenda;
        }

        $subtotal = app(VendaService::class)->calcular($this->carrinho)->subtotal;

        return CalculadoraVenda::descontoPercentual((string) $subtotal, (string) BigDecimal::of($this->descontoVenda)->dividedBy(100, 6));
    }

    /** @return list<array{meio_pagamento_id: int, valor: string, valor_recebido: ?string}> */
    private function pagamentosParaRegistro(): array
    {
        $lista = [];

        foreach ($this->pagamentos as $meio => $pagamento) {
            if (! is_numeric($pagamento['valor'] ?? null) || ! BigDecimal::of($pagamento['valor'])->isPositive()) {
                continue;
            }

            $lista[] = [
                'meio_pagamento_id' => (int) $meio,
                'valor' => (string) $pagamento['valor'],
                'valor_recebido' => is_numeric($pagamento['recebido'] ?? null) ? (string) $pagamento['recebido'] : null,
            ];
        }

        return $lista;
    }

    private function resultado(): ?ResultadoVenda
    {
        if ($this->carrinho === []) {
            return null;
        }

        try {
            $this->erro = null;

            return app(VendaService::class)->calcular($this->carrinho, $this->descontoVendaEmReais());
        } catch (VendaInvalida $erro) {
            $this->erro = $erro->getMessage();

            return null;
        }
    }

    protected function getViewData(): array
    {
        $resultado = $this->resultado();
        $meios = MeioPagamento::query()->where('ativo', true)->orderBy('nome')->get();
        $meioDinheiro = (int) Configuracao::valor(Configuracao::PDV_MEIO_DINHEIRO_ID);
        $pago = BigDecimal::zero();
        $troco = BigDecimal::zero();

        foreach ($this->pagamentosParaRegistro() as $pagamento) {
            $pago = $pago->plus($pagamento['valor']);

            if ($pagamento['meio_pagamento_id'] === $meioDinheiro && $pagamento['valor_recebido'] !== null) {
                $troco = $troco->plus(BigDecimal::of($pagamento['valor_recebido'])->minus($pagamento['valor']));
            }
        }

        $total = $resultado?->total ?? BigDecimal::zero();
        $limite = (string) Configuracao::valor(Configuracao::PDV_DESCONTO_MAX_COLABORADOR);

        return [
            'caixa' => Caixa::aberto(),
            'catalogo' => $this->catalogo(),
            'resultado' => $resultado,
            'erro' => $this->erro,
            'meios' => $meios,
            'meioDinheiro' => $meioDinheiro,
            'pago' => $pago,
            'falta' => $total->minus($pago),
            'troco' => $troco,
            'quantidadeItens' => BigDecimal::sum(BigDecimal::zero(), ...array_column($this->carrinho, 'quantidade')),
            'acimaDoLimite' => $resultado !== null && ! auth()->user()->ehDono() && CalculadoraVenda::excedeLimiteDesconto($resultado, $limite),
            'limite' => $limite,
        ];
    }

    /**
     * Produtos ativos com preço por categoria e combos ativos com preço, filtrados pela busca e categoria.
     *
     * @return array{categorias: list<string>, nomes: array<string, string>, itens: list<array{tipo: string, id: int, nome: string, preco: string, categoria: string}>}
     */
    private function catalogo(): array
    {
        $itens = Produto::query()->where('ativo', true)->where('preco_venda', '>', 0)->orderBy('nome')->get()
            ->map(fn (Produto $produto) => [
                'tipo' => VendaService::PRODUTO,
                'id' => $produto->id,
                'nome' => $produto->nome,
                'preco' => (string) $produto->preco_venda,
                'categoria' => $produto->categoria ?: 'Outros',
            ])
            ->concat(Combo::query()->where('ativo', true)->where('preco_venda', '>', 0)->orderBy('nome')->get()
                ->map(fn (Combo $combo) => [
                    'tipo' => VendaService::COMBO,
                    'id' => $combo->id,
                    'nome' => $combo->nome,
                    'preco' => (string) $combo->preco_venda,
                    'categoria' => 'Combos',
                ]));

        $categorias = $itens->pluck('categoria')->unique()->sort()->values()->all();
        $busca = mb_strtolower(trim($this->busca));

        return [
            'categorias' => $categorias,
            // nome de cada item pela chave "tipo:id", para o carrinho mesmo com erro no cálculo
            'nomes' => $itens->mapWithKeys(fn ($item) => ["{$item['tipo']}:{$item['id']}" => $item['nome']])->all(),
            'itens' => $itens
                ->when($busca !== '', fn ($lista) => $lista->filter(fn ($item) => str_contains(mb_strtolower($item['nome']), $busca)))
                ->when($busca === '' && $this->categoria !== null, fn ($lista) => $lista->where('categoria', $this->categoria))
                ->values()->all(),
        ];
    }
}
