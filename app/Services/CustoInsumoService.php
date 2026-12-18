<?php

namespace App\Services;

use App\Domain\Custos\CalculadoraCustoInsumo;
use App\Domain\Custos\CalculadoraEmbalagem;
use App\Domain\Custos\CalculoInvalido;
use App\Domain\Custos\CompraRegistrada;
use App\Domain\Custos\CustoInsumo;
use App\Domain\Custos\DadosEmbalagem;
use App\Domain\Custos\PoliticaCusto;
use App\Events\CustoInsumoAlterado;
use App\Models\CompraItem;
use App\Models\Configuracao;
use App\Models\Embalagem;
use App\Models\Insumo;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;

/**
 * Ponte entre os models e o domínio de custos: lê do banco, chama as calculadoras e grava os caches.
 */
class CustoInsumoService
{
    public function __construct(private EstoqueService $estoque) {}

    /** Recalcula o conteúdo base (cache) de todas as embalagens do insumo. */
    public function recalcularEmbalagens(Insumo $insumo): void
    {
        $embalagens = $insumo->embalagens()->get();
        $dados = $embalagens->mapWithKeys(fn (Embalagem $embalagem) => [$embalagem->id => $embalagem->paraDados()])->all();

        foreach ($embalagens as $embalagem) {
            $conteudo = CalculadoraEmbalagem::conteudoBase($embalagem->id, $dados, $insumo->unidade_base)
                ?->toScale(3, RoundingMode::HalfUp);

            $embalagem->conteudo_base = $conteudo === null ? null : (string) $conteudo;

            if ($embalagem->isDirty('conteudo_base')) {
                $embalagem->saveQuietly();
            }
        }
    }

    /**
     * Valida uma embalagem nova ou editada contra as demais do insumo (ciclo, profundidade, unidade).
     * Devolve a mensagem de erro, ou null se estiver tudo certo.
     */
    public function validarEmbalagem(Insumo $insumo, DadosEmbalagem $candidata): ?string
    {
        $dados = $insumo->dadosEmbalagens();
        $dados[$candidata->id] = $candidata;

        try {
            foreach (array_keys($dados) as $id) {
                CalculadoraEmbalagem::conteudoBase($id, $dados, $insumo->unidade_base);
            }
        } catch (CalculoInvalido $erro) {
            return $erro->getMessage();
        }

        return null;
    }

    /** Frase de conferência para uma embalagem ainda não salva (prévia do formulário). */
    public function fraseConferencia(Insumo $insumo, DadosEmbalagem $candidata): ?string
    {
        $dados = $insumo->dadosEmbalagens();
        $dados[$candidata->id] = $candidata;

        try {
            return CalculadoraEmbalagem::fraseConferencia($candidata->id, $dados, $insumo->unidade_base);
        } catch (CalculoInvalido) {
            return null;
        }
    }

    /**
     * Preenche snapshot do conteúdo, quantidade total e custo unitário do item.
     * O snapshot só é tirado ao criar o item ou trocar a embalagem: editar a embalagem depois não muda compras antigas.
     */
    public function prepararItem(CompraItem $item): void
    {
        if (! $item->exists || $item->isDirty('embalagem_id') || $item->conteudo_base_snapshot === null) {
            $embalagem = Embalagem::findOrFail($item->embalagem_id);

            if ($embalagem->insumo_id !== (int) $item->insumo_id) {
                throw CalculoInvalido::embalagemDeOutroInsumo($embalagem->nome);
            }

            $item->conteudo_base_snapshot = $embalagem->conteudo_base;
        }

        $resultado = CalculadoraCustoInsumo::calcularItem($item->qtd_embalagens, $item->conteudo_base_snapshot, $item->preco_total);

        $item->quantidade_total_base = (string) $resultado->quantidadeTotalBase->toScale(3, RoundingMode::HalfUp);
        $item->preco_total = (string) $resultado->precoTotal;
        $item->custo_unitario_base = (string) $resultado->custoUnitarioBase;
    }

    /**
     * Custo do insumo numa data (hoje, sem data) pela política configurada:
     * última compra até a data, ou média ponderada pelo saldo em estoque (fase 8). Sem compra, o custo projetado.
     */
    public function custoNaData(Insumo $insumo, ?string $data = null): CustoInsumo
    {
        return CalculadoraCustoInsumo::comProjecao($this->custoDasCompras($insumo, $data), $insumo->custo_projetado);
    }

    /**
     * Custo projetado de um insumo ainda não comprado: preço estimado de uma embalagem dele (null limpa).
     * Recalcula o custo vigente e as fichas em cascata.
     */
    public function definirCustoProjetado(Insumo $insumo, ?Embalagem $embalagem, ?string $preco): void
    {
        if ($preco === null) {
            $insumo->fill(['custo_projetado' => null, 'preco_projetado' => null, 'embalagem_projetada_id' => null]);
        } else {
            if ($embalagem === null) {
                throw CalculoInvalido::embalagemSemConteudo();
            }

            if ($embalagem->insumo_id !== $insumo->id) {
                throw CalculoInvalido::embalagemDeOutroInsumo($embalagem->nome);
            }

            $insumo->fill([
                'custo_projetado' => (string) CalculadoraCustoInsumo::custoProjetado($preco, $embalagem->conteudo_base),
                'preco_projetado' => (string) BigDecimal::of($preco)->toScale(2, RoundingMode::HalfUp),
                'embalagem_projetada_id' => $embalagem->id,
            ]);
        }

        $insumo->save();
        $this->atualizarCustoInsumo($insumo);
    }

    private function custoDasCompras(Insumo $insumo, ?string $data): CustoInsumo
    {
        if (Configuracao::politicaCusto() === PoliticaCusto::MediaPonderada) {
            // A baixa teórica não pesa no custo médio; sem ela, a conta é a mesma e mais leve
            $posicao = $this->estoque->posicao($insumo, $data, comBaixas: false);

            return $posicao->custoMedio === null ? CustoInsumo::incompleto() : new CustoInsumo($posicao->custoMedio, false);
        }

        $compras = $insumo->compraItens()
            ->join('compras', 'compras.id', '=', 'compra_itens.compra_id')
            ->when($data !== null, fn ($query) => $query->whereDate('compras.data', '<=', $data))
            ->toBase()
            ->get(['compras.id as compra_id', 'compras.data', 'compra_itens.preco_total', 'compra_itens.quantidade_total_base'])
            ->map(fn (object $linha) => new CompraRegistrada(
                compraId: $linha->compra_id,
                data: substr((string) $linha->data, 0, 10),
                precoTotal: (string) $linha->preco_total,
                quantidadeTotalBase: (string) $linha->quantidade_total_base,
            ));

        return CalculadoraCustoInsumo::custoVigente($compras);
    }

    /**
     * Marca em uso de cada insumo: a da embalagem da última compra (maior data, desempate pelo maior id da compra e do item,
     * como o custo); sem compra, a da embalagem padrão de compra. Null = sem marca.
     *
     * @param  list<int>|null  $insumoIds  null = todos
     * @return array<int, ?string> insumo_id → marca
     */
    public function marcasEmUso(?array $insumoIds = null): array
    {
        $marcas = [];

        DB::table('compra_itens')
            ->join('compras', 'compras.id', '=', 'compra_itens.compra_id')
            ->join('embalagens', 'embalagens.id', '=', 'compra_itens.embalagem_id')
            ->when($insumoIds !== null, fn ($query) => $query->whereIn('compra_itens.insumo_id', $insumoIds))
            ->orderByDesc('compras.data')
            ->orderByDesc('compras.id')
            ->orderByDesc('compra_itens.id')
            ->get(['compra_itens.insumo_id', 'embalagens.marca'])
            ->each(function (object $linha) use (&$marcas) {
                if (! array_key_exists($linha->insumo_id, $marcas)) {
                    $marcas[$linha->insumo_id] = $linha->marca;
                }
            });

        Embalagem::query()
            ->where('padrao_compra', true)
            ->when($insumoIds !== null, fn ($query) => $query->whereIn('insumo_id', $insumoIds))
            ->whereNotIn('insumo_id', array_keys($marcas))
            ->get(['insumo_id', 'marca'])
            ->each(function (Embalagem $embalagem) use (&$marcas) {
                $marcas[$embalagem->insumo_id] = $embalagem->marca;
            });

        return $marcas;
    }

    /** Atualiza o custo vigente (cache) do insumo e avisa a cascata se ele mudou. */
    public function atualizarCustoInsumo(Insumo $insumo): void
    {
        $custo = $this->custoNaData($insumo);

        $insumo->custo_unitario_atual = $custo->incompleto ? null : (string) $custo->custoUnitarioBase;

        if ($insumo->isDirty('custo_unitario_atual')) {
            $insumo->saveQuietly();
            CustoInsumoAlterado::dispatch($insumo);
        }
    }

    /** Refaz todos os caches de custo (comando custos:recalcular). */
    public function recalcularTudo(): int
    {
        $insumos = Insumo::all();

        foreach ($insumos as $insumo) {
            $this->recalcularEmbalagens($insumo);
            $this->atualizarCustoInsumo($insumo);
        }

        return $insumos->count();
    }
}
