<?php

namespace App\Services;

use App\Domain\Custos\CalculadoraCmvGeral;
use App\Domain\Custos\CalculoInvalido;
use App\Domain\Custos\ItemMix;
use App\Domain\Custos\ResultadoCmvGeral;
use App\Domain\Estoque\CalculadoraCmvReal;
use App\Domain\Estoque\CalculadoraEstoque;
use App\Domain\Estoque\DadosConsumoInsumo;
use App\Domain\Estoque\EventoEstoque;
use App\Domain\Estoque\ExplosorFicha;
use App\Domain\Estoque\PosicaoEstoque;
use App\Domain\Estoque\ResultadoCmvReal;
use App\Domain\Estoque\StatusInventario;
use App\Domain\Estoque\TipoEvento;
use App\Domain\Indices\DestinoSobra;
use App\Models\CompraItem;
use App\Models\Embalagem;
use App\Models\FechamentoDiario;
use App\Models\FechamentoVenda;
use App\Models\Insumo;
use App\Models\Inventario;
use App\Models\InventarioItem;
use App\Models\MovimentoEstoque;
use App\Models\Produto;
use Brick\Math\BigDecimal;
use Brick\Math\Exception\MathException;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

/**
 * Estoque (fase 8): saldo a partir de compras, movimentos avulsos, baixa teórica das vendas e inventários fechados;
 * fechamento de inventário; CMV real com o desvio de cada insumo em relação às fichas.
 */
class EstoqueService
{
    /**
     * Eventos de estoque por insumo, na unidade base.
     *
     * @param  ?list<int>  $insumoIds  null = todos
     * @param  bool  $comBaixas  false = só eventos físicos (compras, avulsos, inventários), como na média ponderada
     * @return array<int, list<EventoEstoque>>
     */
    public function eventos(?array $insumoIds = null, bool $comBaixas = true): array
    {
        $eventos = [];

        CompraItem::query()
            ->join('compras', 'compras.id', '=', 'compra_itens.compra_id')
            ->when($insumoIds !== null, fn ($query) => $query->whereIn('compra_itens.insumo_id', $insumoIds))
            ->toBase()
            ->get(['compra_itens.id', 'compra_itens.insumo_id', 'compras.id as compra_id', 'compras.data', 'compra_itens.quantidade_total_base', 'compra_itens.preco_total'])
            ->each(function (object $linha) use (&$eventos) {
                $eventos[$linha->insumo_id][] = new EventoEstoque(
                    data: substr((string) $linha->data, 0, 10),
                    tipo: TipoEvento::Compra,
                    quantidade: (string) $linha->quantidade_total_base,
                    valor: (string) $linha->preco_total,
                    ordem: (int) $linha->id,
                    descricao: "Compra nº {$linha->compra_id}",
                );
            });

        MovimentoEstoque::query()
            ->when($insumoIds !== null, fn ($query) => $query->whereIn('insumo_id', $insumoIds))
            ->get()
            ->each(function (MovimentoEstoque $movimento) use (&$eventos) {
                $eventos[$movimento->insumo_id][] = new EventoEstoque(
                    data: $movimento->data->toDateString(),
                    tipo: $movimento->tipo,
                    quantidade: (string) $movimento->quantidade,
                    ordem: $movimento->id,
                    descricao: $movimento->motivo->rotulo().($movimento->observacoes ? " — {$movimento->observacoes}" : ''),
                );
            });

        foreach ($this->contagens($insumoIds) as $insumoId => $porInventario) {
            foreach ($porInventario as $contagem) {
                $eventos[$insumoId][] = new EventoEstoque(
                    data: $contagem['data'],
                    tipo: TipoEvento::Contagem,
                    quantidade: (string) $contagem['quantidade'],
                    ordem: $contagem['inventario_id'],
                    descricao: 'Inventário de '.date('d/m/Y', strtotime($contagem['data'])),
                );
            }
        }

        if ($comBaixas) {
            foreach ($this->baixas($insumoIds) as $insumoId => $baixas) {
                foreach ($baixas as $baixa) {
                    $eventos[$insumoId][] = $baixa;
                }
            }
        }

        return $eventos;
    }

    public function posicao(Insumo $insumo, ?string $ateData = null, bool $comBaixas = true): PosicaoEstoque
    {
        return CalculadoraEstoque::processar($this->eventos([$insumo->id], $comBaixas)[$insumo->id] ?? [], $ateData);
    }

    /**
     * Baixa teórica de cada dia com fechamento: (vendido + sobras descartadas ou consumidas) × ficha explodida até os insumos.
     *
     * @param  ?list<int>  $insumoIds
     * @return array<int, list<EventoEstoque>>
     */
    public function baixas(?array $insumoIds = null, ?string $depoisDe = null, ?string $ate = null): array
    {
        $fechamentos = FechamentoDiario::query()
            ->with(['vendas', 'sobras'])
            ->when($depoisDe, fn ($query) => $query->whereDate('data', '>', $depoisDe))
            ->when($ate, fn ($query) => $query->whereDate('data', '<=', $ate))
            ->where(fn ($query) => $query->has('vendas')->orHas('sobras'))
            ->get();

        if ($fechamentos->isEmpty()) {
            return [];
        }

        $coeficientes = $this->explosoes()['coeficientes'];
        $baixas = [];

        foreach ($fechamentos as $fechamento) {
            $porInsumo = [];
            $produtos = $fechamento->vendas->pluck('produto_id')->merge($fechamento->sobras->pluck('produto_id'))->unique();

            foreach ($produtos as $produtoId) {
                $perdida = $fechamento->sobras
                    ->where('produto_id', $produtoId)
                    ->reject(fn ($sobra) => $sobra->destino === DestinoSobra::Reaproveitado)
                    ->map(fn ($sobra) => (string) $sobra->sobra);
                $consumido = BigDecimal::of(CardapioService::vendido($fechamento, $produtoId) ?? '0')->plus(BigDecimal::sum('0', ...$perdida->all()));

                foreach ($coeficientes[$produtoId] ?? [] as $insumoId => $porUnidade) {
                    $porInsumo[$insumoId] = ($porInsumo[$insumoId] ?? BigDecimal::zero())->plus($porUnidade->multipliedBy($consumido));
                }
            }

            foreach ($porInsumo as $insumoId => $quantidade) {
                $quantidade = $quantidade->toScale(3, RoundingMode::HalfUp);

                if (($insumoIds !== null && ! in_array($insumoId, $insumoIds)) || ! $quantidade->isPositive()) {
                    continue;
                }

                $baixas[$insumoId][] = new EventoEstoque(
                    data: $fechamento->data->toDateString(),
                    tipo: TipoEvento::Baixa,
                    quantidade: (string) $quantidade,
                    ordem: $fechamento->id,
                    descricao: 'Vendas de '.$fechamento->data->format('d/m/Y').' pelas fichas',
                );
            }
        }

        return $baixas;
    }

    /**
     * Ficha de cada produto explodida até os insumos (por unidade vendida) e os produtos que não puderam ser explodidos.
     *
     * @return array{coeficientes: array<int, array<int, BigDecimal>>, erros: array<int, string>}
     */
    public function explosoes(): array
    {
        [$preparacoes, $insumos] = app(CustoFichaService::class)->dados();
        $coeficientes = $erros = [];

        foreach (Produto::with(['componentes', 'custosAdicionais'])->get() as $produto) {
            try {
                $coeficientes[$produto->id] = ExplosorFicha::porUnidade($produto->paraDados(), $preparacoes, $insumos);
            } catch (CalculoInvalido $erro) {
                $erros[$produto->id] = "{$produto->nome}: {$erro->getMessage()}";
            } catch (MathException|InvalidArgumentException) {
                $erros[$produto->id] = "{$produto->nome}: ficha inválida";
            }
        }

        return ['coeficientes' => $coeficientes, 'erros' => $erros];
    }

    /**
     * Saldo de hoje de cada insumo, valorizado pelo custo vigente (política configurada).
     *
     * @return list<array{insumo: Insumo, posicao: PosicaoEstoque, valor: BigDecimal}>
     */
    public function saldos(bool $apenasAtivos = true): array
    {
        $eventos = $this->eventos();

        return Insumo::query()
            ->when($apenasAtivos, fn ($query) => $query->where('ativo', true))
            ->orderBy('nome')
            ->get()
            ->map(function (Insumo $insumo) use ($eventos) {
                $posicao = CalculadoraEstoque::processar($eventos[$insumo->id] ?? []);

                return [
                    'insumo' => $insumo,
                    'posicao' => $posicao,
                    'valor' => CalculadoraEstoque::valor($posicao->saldo, $insumo->custo_unitario_atual),
                ];
            })
            ->all();
    }

    /**
     * Snapshot do conteúdo e quantidade base da linha do inventário.
     * O snapshot só é tirado ao criar a linha ou trocar a embalagem.
     */
    public function prepararItem(InventarioItem $item): void
    {
        $this->garantirAberto($item->inventario);

        if ($item->embalagem_id === null) {
            $item->conteudo_base_snapshot = null;
        } elseif (! $item->exists || $item->isDirty('embalagem_id') || $item->conteudo_base_snapshot === null) {
            $embalagem = Embalagem::findOrFail($item->embalagem_id);

            if ($embalagem->insumo_id !== (int) $item->insumo_id) {
                throw CalculoInvalido::embalagemDeOutroInsumo($embalagem->nome);
            }

            $item->conteudo_base_snapshot = $embalagem->conteudo_base;
        }

        $item->quantidade_base = (string) CalculadoraEstoque::quantidadeBase($item->quantidade, $item->conteudo_base_snapshot)
            ->toScale(3, RoundingMode::HalfUp);
    }

    public function garantirAberto(?Inventario $inventario): void
    {
        if ($inventario?->fechado()) {
            throw new LogicException('Inventário fechado não pode ser alterado; reabra-o antes.');
        }
    }

    /**
     * Fecha o inventário: grava o custo de cada insumo na data (política configurada) e passa a valer no saldo.
     */
    public function fechar(Inventario $inventario): void
    {
        if ($inventario->fechado()) {
            return;
        }

        $insumos = Insumo::query()->whereIn('id', $inventario->itens()->select('insumo_id'))->get();

        if ($insumos->isEmpty()) {
            throw new LogicException('Conte pelo menos um insumo antes de fechar o inventário.');
        }

        $custos = app(CustoInsumoService::class);

        DB::transaction(function () use ($inventario, $insumos, $custos) {
            foreach ($insumos as $insumo) {
                $custo = $custos->custoNaData($insumo, $inventario->data->toDateString());

                // Sem eventos: a linha já está validada e não pode passar pelo saving (que barra inventário fechado)
                $inventario->itens()->where('insumo_id', $insumo->id)->update([
                    'custo_unitario_base' => $custo->incompleto ? null : (string) $custo->custoUnitarioBase,
                ]);
            }

            $inventario->forceFill(['status' => StatusInventario::Fechado, 'fechado_em' => now()])->save();
        });

        $insumos->each(fn (Insumo $insumo) => $custos->atualizarCustoInsumo($insumo));
    }

    /** Reabre para corrigir a contagem: sai do saldo e o custo gravado é descartado. */
    public function reabrir(Inventario $inventario): void
    {
        if (! $inventario->fechado()) {
            return;
        }

        DB::transaction(function () use ($inventario) {
            $inventario->itens()->update(['custo_unitario_base' => null]);
            $inventario->forceFill(['status' => StatusInventario::Aberto, 'fechado_em' => null])->save();
        });

        $custos = app(CustoInsumoService::class);
        Insumo::query()->whereIn('id', $inventario->itens()->select('insumo_id'))->get()
            ->each(fn (Insumo $insumo) => $custos->atualizarCustoInsumo($insumo));
    }

    /**
     * Quantidade e valor contados por insumo (linhas do mesmo insumo somadas).
     *
     * @return array<int, array{quantidade: BigDecimal, valor: BigDecimal, custo: ?string}>
     */
    public function totaisInventario(Inventario $inventario): array
    {
        $totais = [];

        foreach ($inventario->itens()->get() as $item) {
            $totais[$item->insumo_id]['quantidade'] = ($totais[$item->insumo_id]['quantidade'] ?? BigDecimal::zero())->plus($item->quantidade_base);
            $totais[$item->insumo_id]['custo'] = $item->custo_unitario_base;
        }

        foreach ($totais as $insumoId => $total) {
            $totais[$insumoId]['valor'] = CalculadoraEstoque::valor($total['quantidade'], $total['custo']);
        }

        return $totais;
    }

    /**
     * CMV real entre dois inventários fechados: compras e faturamento do dia seguinte ao inicial até o dia do final.
     * O teórico do mesmo intervalo vem das vendas por produto dos fechamentos (custo e preço vigentes hoje).
     *
     * O esperado de cada insumo é a baixa teórica das vendas no mesmo intervalo.
     *
     * @return array{resultado: ResultadoCmvReal, teorico: ?ResultadoCmvGeral, fechamentos: int, fichasComErro: array<int, string>}
     */
    public function cmvReal(Inventario $inicial, Inventario $final): array
    {
        if (! $inicial->fechado() || ! $final->fechado()) {
            throw new LogicException('Os dois inventários precisam estar fechados.');
        }

        if ($inicial->data->greaterThanOrEqualTo($final->data)) {
            throw new LogicException('O inventário inicial precisa ser anterior ao final.');
        }

        $de = $inicial->data->toDateString();
        $ate = $final->data->toDateString();

        $contagemInicial = $this->totaisInventario($inicial);
        $contagemFinal = $this->totaisInventario($final);
        $compras = [];

        CompraItem::query()
            ->join('compras', 'compras.id', '=', 'compra_itens.compra_id')
            ->whereDate('compras.data', '>', $de)
            ->whereDate('compras.data', '<=', $ate)
            ->toBase()
            ->get(['compra_itens.insumo_id', 'compra_itens.quantidade_total_base', 'compra_itens.preco_total'])
            ->each(function (object $linha) use (&$compras) {
                $compras[$linha->insumo_id]['quantidade'] = ($compras[$linha->insumo_id]['quantidade'] ?? BigDecimal::zero())->plus((string) $linha->quantidade_total_base);
                $compras[$linha->insumo_id]['valor'] = ($compras[$linha->insumo_id]['valor'] ?? BigDecimal::zero())->plus((string) $linha->preco_total);
            });

        $esperados = [];

        foreach ($this->baixas(null, $de, $ate) as $insumoId => $baixas) {
            foreach ($baixas as $baixa) {
                $esperados[$insumoId] = ($esperados[$insumoId] ?? BigDecimal::zero())->plus($baixa->quantidade);
            }
        }

        $ids = array_unique([...array_keys($contagemInicial), ...array_keys($compras), ...array_keys($contagemFinal), ...array_keys($esperados)]);
        $zero = BigDecimal::zero();

        $dados = Insumo::query()->whereIn('id', $ids)->get()->map(fn (Insumo $insumo) => new DadosConsumoInsumo(
            insumoId: $insumo->id,
            nome: $insumo->nome,
            unidade: $insumo->unidade_base->value,
            inicialQuantidade: (string) ($contagemInicial[$insumo->id]['quantidade'] ?? $zero),
            inicialValor: (string) ($contagemInicial[$insumo->id]['valor'] ?? $zero),
            comprasQuantidade: (string) ($compras[$insumo->id]['quantidade'] ?? $zero),
            comprasValor: (string) ($compras[$insumo->id]['valor'] ?? $zero),
            finalQuantidade: (string) ($contagemFinal[$insumo->id]['quantidade'] ?? $zero),
            finalValor: (string) ($contagemFinal[$insumo->id]['valor'] ?? $zero),
            contadoNoInicial: isset($contagemInicial[$insumo->id]),
            contadoNoFinal: isset($contagemFinal[$insumo->id]),
            // Sem nenhuma baixa no período (nenhuma venda por produto lançada), não há esperado para comparar
            esperadoQuantidade: $esperados === [] ? null : (string) ($esperados[$insumo->id] ?? $zero),
            custoReferencia: $contagemFinal[$insumo->id]['custo'] ?? $contagemInicial[$insumo->id]['custo'] ?? $insumo->custo_unitario_atual,
        ));

        $fechamentos = FechamentoDiario::query()->whereDate('data', '>', $de)->whereDate('data', '<=', $ate)->get();
        $faturamento = BigDecimal::sum('0', ...$fechamentos->pluck('faturamento_total')->map(fn ($valor) => (string) $valor)->all());
        $teorico = $this->cmvTeorico($fechamentos->modelKeys());

        return [
            'resultado' => CalculadoraCmvReal::calcular($dados, $faturamento, $teorico?->cmvGeral),
            'teorico' => $teorico,
            'fechamentos' => $fechamentos->count(),
            'fichasComErro' => $this->explosoes()['erros'],
        ];
    }

    /** @param  list<int>  $fechamentoIds */
    private function cmvTeorico(array $fechamentoIds): ?ResultadoCmvGeral
    {
        $quantidades = [];

        FechamentoVenda::query()->whereIn('fechamento_diario_id', $fechamentoIds)->get()
            ->each(function (FechamentoVenda $venda) use (&$quantidades) {
                $quantidades[$venda->produto_id] = ($quantidades[$venda->produto_id] ?? BigDecimal::zero())->plus((string) $venda->quantidade);
            });

        if ($quantidades === []) {
            return null;
        }

        $itens = Produto::query()->whereIn('id', array_keys($quantidades))->get()
            ->map(fn (Produto $produto) => new ItemMix(
                produtoId: $produto->id,
                nome: $produto->nome,
                custoUnitario: (string) ($produto->custo_unitario ?? '0'),
                precoVenda: (string) ($produto->preco_venda ?? '0'),
                quantidade: (string) $quantidades[$produto->id],
            ));

        return CalculadoraCmvGeral::doMix($itens, app(CustoFichaService::class)->taxasVenda());
    }

    /**
     * Contagens dos inventários fechados, somadas por insumo e inventário.
     *
     * @param  ?list<int>  $insumoIds
     * @return array<int, list<array{inventario_id: int, data: string, quantidade: BigDecimal}>>
     */
    private function contagens(?array $insumoIds): array
    {
        $somas = [];

        InventarioItem::query()
            ->join('inventarios', 'inventarios.id', '=', 'inventario_itens.inventario_id')
            ->where('inventarios.status', StatusInventario::Fechado->value)
            ->when($insumoIds !== null, fn ($query) => $query->whereIn('inventario_itens.insumo_id', $insumoIds))
            ->toBase()
            ->get(['inventario_itens.insumo_id', 'inventarios.id as inventario_id', 'inventarios.data', 'inventario_itens.quantidade_base'])
            ->each(function (object $linha) use (&$somas) {
                $atual = $somas[$linha->insumo_id][$linha->inventario_id] ?? [
                    'inventario_id' => (int) $linha->inventario_id,
                    'data' => substr((string) $linha->data, 0, 10),
                    'quantidade' => BigDecimal::zero(),
                ];
                $atual['quantidade'] = $atual['quantidade']->plus((string) $linha->quantidade_base);
                $somas[$linha->insumo_id][$linha->inventario_id] = $atual;
            });

        return array_map('array_values', $somas);
    }
}
