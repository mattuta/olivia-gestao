<?php

namespace App\Filament\Pdv\Concerns;

use App\Domain\Vendas\ResultadoVenda;
use App\Domain\Vendas\VendaInvalida;
use App\Models\Combo;
use App\Models\Produto;
use App\Services\VendaService;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Filament\Notifications\Notification;

/**
 * Grade de produtos e combos e o pedido montado na tela (balcão e mesa).
 * O pedido só é gravado pela página (receber no balcão, lançar na mesa).
 */
trait MontaPedido
{
    /** @var list<array{tipo: string, id: int, quantidade: string, desconto: string, observacao: string, descricao?: string, preco?: string}> */
    public array $carrinho = [];

    /** Formulário do item avulso (descrição e preço digitados, sem ficha) aberto. */
    public bool $avulsoAberto = false;

    public string $avulsoDescricao = '';

    public string $avulsoPreco = '';

    public ?string $categoria = null;

    public string $busca = '';

    /** Linha do pedido com observação e desconto abertos. */
    public ?int $linhaAberta = null;

    /** Erro de regra do pedido (desconto inválido, item indisponível), mostrado no resumo. */
    private ?string $erro = null;

    /** O pedido mudou de valor (a página refaz o que depende do total, como os pagamentos). */
    abstract protected function pedidoMudou(): void;

    /** Desconto da venda aplicado ao pedido, em R$ ('0' quando não há). */
    protected function descontoDoPedido(): string
    {
        return '0';
    }

    public function adicionar(string $tipo, int $id): void
    {
        foreach ($this->carrinho as $indice => $item) {
            // mesma coisa sem observação nem desconto: soma na linha
            if ($item['tipo'] === $tipo && $item['id'] === $id && $item['observacao'] === '' && blank($item['desconto'])) {
                $this->carrinho[$indice]['quantidade'] = (string) BigDecimal::of($item['quantidade'])->plus(1);
                $this->pedidoMudou();

                return;
            }
        }

        $this->carrinho[] = ['tipo' => $tipo, 'id' => $id, 'quantidade' => '1', 'desconto' => '', 'observacao' => ''];
        $this->pedidoMudou();
    }

    /** Item avulso: algo sem ficha, com descrição e preço digitados. Não baixa estoque nem tem custo. */
    public function adicionarAvulso(): void
    {
        $descricao = trim(preg_replace('/\s+/', ' ', $this->avulsoDescricao));
        $preco = str_replace(',', '.', trim($this->avulsoPreco));

        if ($descricao === '' || mb_strlen($descricao) > 60 || ! is_numeric($preco) || ! BigDecimal::of($preco)->isPositive()) {
            Notification::make()->danger()->title(VendaInvalida::avulsoInvalido()->getMessage())->send();

            return;
        }

        $this->carrinho[] = [
            'tipo' => VendaService::AVULSO, 'id' => 0, 'quantidade' => '1', 'desconto' => '', 'observacao' => '',
            'descricao' => $descricao, 'preco' => (string) BigDecimal::of($preco)->toScale(2, RoundingMode::HalfUp),
        ];
        $this->reset(['avulsoAberto', 'avulsoDescricao', 'avulsoPreco']);
        $this->pedidoMudou();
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
        $this->pedidoMudou();
    }

    public function remover(int $indice): void
    {
        unset($this->carrinho[$indice]);
        $this->carrinho = array_values($this->carrinho);
        $this->linhaAberta = null;
        $this->pedidoMudou();
    }

    public function abrirLinha(int $indice): void
    {
        $this->linhaAberta = $this->linhaAberta === $indice ? null : $indice;
    }

    /** Cortesia: desconto de 100% no item (baixa o estoque, não fatura). Tocar de novo desfaz. */
    public function cortesia(int $indice): void
    {
        $linha = $this->resultadoDoPedido()?->linhas[$indice] ?? null;

        if ($linha === null) {
            return;
        }

        $this->carrinho[$indice]['desconto'] = $linha->liquido->isZero() ? '' : (string) $linha->bruto;
        $this->pedidoMudou();
    }

    /** Desconto do item muda o total. Observação não. */
    public function updatedCarrinho(mixed $valor, ?string $chave = null): void
    {
        if ($chave === null || str_ends_with($chave, '.desconto')) {
            $this->pedidoMudou();
        }
    }

    protected function resultadoDoPedido(): ?ResultadoVenda
    {
        if ($this->carrinho === []) {
            return null;
        }

        try {
            $this->erro = null;

            return app(VendaService::class)->calcular($this->carrinho, $this->descontoDoPedido());
        } catch (VendaInvalida $erro) {
            $this->erro = $erro->getMessage();

            return null;
        }
    }

    /**
     * Produtos ativos com preço por categoria e combos ativos com preço, filtrados pela busca e categoria.
     *
     * @return array{categorias: list<string>, nomes: array<string, string>, itens: list<array{tipo: string, id: int, nome: string, preco: string, categoria: string}>}
     */
    protected function catalogo(): array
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

        $busca = mb_strtolower(trim($this->busca));

        return [
            'categorias' => $itens->pluck('categoria')->unique()->sort()->values()->all(),
            // nome de cada item pela chave "tipo:id", para o pedido mesmo com erro no cálculo
            'nomes' => $itens->mapWithKeys(fn ($item) => ["{$item['tipo']}:{$item['id']}" => $item['nome']])->all(),
            'itens' => $itens
                ->when($busca !== '', fn ($lista) => $lista->filter(fn ($item) => str_contains(mb_strtolower($item['nome']), $busca)))
                ->when($busca === '' && $this->categoria !== null, fn ($lista) => $lista->where('categoria', $this->categoria))
                ->values()->all(),
        ];
    }

    /** @return array<string, mixed> dados do pedido para o template */
    protected function dadosDoPedido(?ResultadoVenda $resultado): array
    {
        return [
            'catalogo' => $this->catalogo(),
            'resultado' => $resultado,
            'erro' => $this->erro,
            'quantidadeItens' => BigDecimal::sum(BigDecimal::zero(), ...array_column($this->carrinho, 'quantidade')),
        ];
    }
}
