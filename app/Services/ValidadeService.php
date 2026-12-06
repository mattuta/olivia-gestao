<?php

namespace App\Services;

use App\Domain\Estoque\CalculadoraEstoque;
use App\Domain\Estoque\CalculadoraValidade;
use App\Domain\Estoque\DadosLote;
use App\Domain\Estoque\LoteValidade;
use App\Domain\Estoque\MotivoMovimento;
use App\Domain\Estoque\TipoEvento;
use App\Models\CompraItem;
use App\Models\Configuracao;
use App\Models\MovimentoEstoque;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Validade (fase 20): o que ainda resta de cada compra com validade, os avisos e o descarte.
 */
class ValidadeService
{
    public function __construct(private EstoqueService $estoque) {}

    public static function diasAviso(): int
    {
        return max(0, (int) Configuracao::valor(Configuracao::VALIDADE_DIAS_AVISO));
    }

    /**
     * Lotes com saldo, da validade mais próxima para a mais distante.
     *
     * @return list<array{lote: LoteValidade, item: CompraItem}>
     */
    public function lotes(?string $hoje = null): array
    {
        $hoje ??= today()->toDateString();

        // só os insumos que têm alguma compra com validade em aberto
        $insumoIds = CompraItem::query()
            ->whereNotNull('validade')
            ->whereNull('validade_encerrada_em')
            ->distinct()
            ->pluck('insumo_id')
            ->all();

        if ($insumoIds === []) {
            return [];
        }

        $eventos = $this->estoque->eventos($insumoIds);
        $itens = CompraItem::query()
            ->with(['compra', 'insumo', 'embalagem'])
            ->whereIn('insumo_id', $insumoIds)
            ->get();
        $resultado = [];

        foreach ($itens->groupBy('insumo_id') as $insumoId => $doInsumo) {
            $saldo = CalculadoraEstoque::processar($eventos[$insumoId] ?? [], $hoje)->saldo;
            $lotes = $doInsumo->map(fn (CompraItem $item) => new DadosLote(
                id: $item->id,
                data: $item->compra->data->toDateString(),
                quantidade: (string) $item->quantidade_total_base,
                validade: $item->validade?->toDateString(),
                encerrado: $item->validade_encerrada_em !== null,
                ordem: $item->id,
            ))->all();

            foreach (CalculadoraValidade::lotes($saldo, $lotes, $hoje, self::diasAviso()) as $lote) {
                $resultado[] = ['lote' => $lote, 'item' => $doInsumo->firstWhere('id', $lote->id)];
            }
        }

        usort($resultado, fn (array $a, array $b) => [$a['lote']->validade, $a['item']->insumo->nome] <=> [$b['lote']->validade, $b['item']->insumo->nome]);

        return $resultado;
    }

    /**
     * Só os que pedem atenção: vencidos, vencendo hoje ou dentro dos dias de aviso.
     *
     * @return list<array{lote: LoteValidade, item: CompraItem}>
     */
    public function avisos(?string $hoje = null): array
    {
        return array_values(array_filter($this->lotes($hoje), fn (array $linha) => $linha['lote']->situacao->avisa()));
    }

    /** "Já acabou": sai dos avisos sem mexer no estoque. */
    public function encerrar(CompraItem $item): void
    {
        $item->forceFill(['validade_encerrada_em' => now()])->save();
    }

    /**
     * Descarta o que resta do lote: saída avulsa (perda) da quantidade restante e sai dos avisos.
     *
     * @return string quantidade descartada (unidade base)
     */
    public function descartar(CompraItem $item, ?string $hoje = null): string
    {
        $hoje ??= today()->toDateString();
        $linha = collect($this->lotes($hoje))->first(fn (array $linha) => $linha['item']->id === $item->id)
            ?? throw new LogicException('Este item não tem saldo para descartar.');
        $quantidade = (string) $linha['lote']->restante;

        DB::transaction(function () use ($item, $hoje, $quantidade) {
            MovimentoEstoque::create([
                'insumo_id' => $item->insumo_id,
                'data' => $hoje,
                'tipo' => TipoEvento::Saida,
                'quantidade' => $quantidade,
                'motivo' => MotivoMovimento::Perda,
                'observacoes' => 'Vencimento: compra nº '.$item->compra_id.', validade '.$item->validade->format('d/m/Y'),
            ]);

            $this->encerrar($item);
        });

        return $quantidade;
    }
}
