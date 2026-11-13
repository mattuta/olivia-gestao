<?php

namespace App\Services;

use App\Domain\Cardapio\ItemPlanejado;
use App\Domain\Cardapio\PlanejadorCardapio;
use App\Domain\Cardapio\ResultadoPlanejamento;
use App\Domain\Custos\CalculoInvalido;
use App\Models\CardapioItem;
use App\Models\CardapioSecao;
use App\Models\Produto;
use App\Models\RegistroAtividade;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Rascunho único do próximo cardápio: carrega, salva, calcula (PlanejadorCardapio) e aplica nos produtos.
 *
 * Estado do formulário: ['secoes' => [['nome' => …, 'itens' => [['produto_id' => …, 'preco_planejado' => …]]]]]
 */
class PlanejamentoCardapioService
{
    public function __construct(private CustoFichaService $fichas) {}

    /** @return list<array{nome: string, itens: list<array{produto_id: string, preco_planejado: ?string}>}> */
    public function estado(): array
    {
        return CardapioSecao::query()->with('itens')->orderBy('ordem')->get()
            ->map(fn (CardapioSecao $secao) => [
                'nome' => $secao->nome,
                'itens' => $secao->itens->map(fn (CardapioItem $item) => [
                    'produto_id' => (string) $item->produto_id,
                    'preco_planejado' => $item->preco_planejado,
                ])->values()->all(),
            ])->values()->all();
    }

    public function vazio(): bool
    {
        return ! CardapioItem::query()->exists();
    }

    /**
     * Calcula o rascunho (salvo ou ainda no formulário). Linhas sem produto são ignoradas.
     *
     * @throws CalculoInvalido produto repetido ou preço negativo
     */
    public function calcular(array $secoes): ResultadoPlanejamento
    {
        $produtos = Produto::query()->get()->keyBy('id');
        $porSecao = [];

        foreach ($secoes as $secao) {
            $nome = trim((string) ($secao['nome'] ?? '')) ?: 'Sem nome';
            $porSecao[$nome] ??= [];

            foreach ($secao['itens'] ?? [] as $item) {
                if (! ($produto = $produtos[$item['produto_id'] ?? null] ?? null)) {
                    continue;
                }

                $porSecao[$nome][] = new ItemPlanejado(
                    produtoId: $produto->id,
                    nome: $produto->nome,
                    porcao: $produto->porcao_descricao,
                    custoUnitario: $produto->custo_unitario ?? '0',
                    precoAtual: $produto->preco_venda,
                    precoPlanejado: self::preco($item['preco_planejado'] ?? null),
                    cmvAlvo: $produto->cmv_alvo,
                    ativoHoje: $produto->ativo,
                    custoIncompleto: $produto->custo_incompleto,
                );
            }
        }

        $ativos = $produtos->where('ativo', true);

        return PlanejadorCardapio::calcular(
            $porSecao,
            $ativos->mapWithKeys(fn (Produto $produto) => [$produto->id => $produto->nome])->all(),
            $ativos->pluck('cmv_percentual')->all(),
            $this->fichas->taxasVenda(),
        );
    }

    /** Grava o rascunho inteiro (substitui o anterior). Valida antes: produto repetido não é salvo. */
    public function salvar(array $secoes): void
    {
        $resultado = $this->calcular($secoes);
        RegistroAtividade::registrar('acao', 'Salvou o rascunho do cardápio: '.count($resultado->secoes).' seção(ões), '.count($resultado->linhas()).' produto(s)');

        DB::transaction(function () use ($secoes) {
            CardapioSecao::query()->delete();

            foreach (array_values($secoes) as $ordem => $dados) {
                $secao = CardapioSecao::query()->create(['nome' => trim((string) ($dados['nome'] ?? '')) ?: 'Sem nome', 'ordem' => $ordem]);

                foreach (array_values(array_filter($dados['itens'] ?? [], fn ($item) => filled($item['produto_id'] ?? null))) as $posicao => $item) {
                    $secao->itens()->create([
                        'produto_id' => $item['produto_id'],
                        'preco_planejado' => self::preco($item['preco_planejado'] ?? null),
                        'ordem' => $posicao,
                    ]);
                }
            }
        });
    }

    /** Começa o rascunho pelo cardápio de hoje: produtos ativos agrupados pela categoria, sem preço planejado. */
    public function copiarAtual(): void
    {
        $secoes = Produto::query()->where('ativo', true)->orderBy('categoria')->orderBy('nome')->get()
            ->groupBy(fn (Produto $produto) => $produto->categoria ?: 'Outros')
            ->map(fn ($produtos, $categoria) => [
                'nome' => $categoria,
                'itens' => $produtos->map(fn (Produto $produto) => ['produto_id' => (string) $produto->id, 'preco_planejado' => null])->values()->all(),
            ])->values()->all();

        $this->salvar($secoes);
    }

    /**
     * Aplica o rascunho salvo: produtos do rascunho ficam ativos com o preço planejado (a categoria não muda: seção é só do cardápio);
     * os ativos fora do rascunho são desativados. Os preços planejados viram os atuais (o rascunho continua).
     *
     * @return array{precos: int, ativados: int, desativados: int}
     */
    public function aplicar(): array
    {
        if ($this->vazio()) {
            throw new LogicException('O rascunho está vazio: aplicar desativaria todos os produtos.');
        }

        $resultado = $this->calcular($this->estado());
        $contagem = ['precos' => count($resultado->precosAlterados()), 'ativados' => count($resultado->entram()), 'desativados' => count($resultado->saem)];

        DB::transaction(function () use ($resultado) {
            foreach (CardapioItem::query()->with('produto')->get() as $item) {
                $item->produto->fill([
                    'ativo' => true,
                    'preco_venda' => $item->preco_planejado ?? $item->produto->preco_venda,
                ])->save();

                $item->update(['preco_planejado' => null]);
            }

            Produto::query()->whereKey(array_keys($resultado->saem))->get()
                ->each(fn (Produto $produto) => $produto->update(['ativo' => false]));
        });

        RegistroAtividade::registrar('acao', "Aplicou o cardápio planejado: {$contagem['precos']} preço(s) alterado(s), {$contagem['ativados']} produto(s) ativado(s), {$contagem['desativados']} desativado(s)");

        return $contagem;
    }

    private static function preco(mixed $valor): ?string
    {
        if (blank($valor)) {
            return null;
        }

        return (string) BigDecimal::of(str_replace(',', '.', (string) $valor))->toScale(2, RoundingMode::HalfUp);
    }
}
