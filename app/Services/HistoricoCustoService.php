<?php

namespace App\Services;

use App\Domain\Custos\CompraRegistrada;
use App\Domain\Custos\HistoricoCusto;
use App\Domain\Custos\PoliticaCusto;
use App\Domain\Custos\PontoHistorico;
use App\Domain\Custos\StatusCmv;
use App\Domain\Custos\Unidade;
use App\Domain\Estoque\LinhaExtrato;
use App\Domain\Estoque\TipoEvento;
use App\Models\Compra;
use App\Models\CompraItem;
use App\Models\Configuracao;
use App\Models\Insumo;
use App\Models\Produto;
use App\Support\Formato;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;

/**
 * Histórico de custo por compra de cada insumo e alerta de alta acima do limite configurado.
 */
class HistoricoCustoService
{
    /** Só alerta compras recentes: depois disso a alta já virou o custo de sempre. */
    public const DIAS_ALERTA = 30;

    public function __construct(
        private CustoInsumoService $custos,
        private CustoFichaService $fichas,
        private EstoqueService $estoque,
    ) {}

    /**
     * Compras do insumo para a tela: ponto do histórico, fornecedor, embalagens compradas e,
     * na política de média ponderada, o custo médio logo depois da compra.
     *
     * @return list<array{ponto: PontoHistorico, fornecedor: ?string, embalagens: string, media: ?BigDecimal}>
     */
    public function historico(Insumo $insumo): array
    {
        $itens = $insumo->compraItens()->with(['compra.fornecedor', 'embalagem'])->get()->groupBy('compra_id');
        $extrato = Configuracao::politicaCusto() === PoliticaCusto::MediaPonderada
            ? $this->estoque->posicao($insumo, comBaixas: false)->extrato
            : null;

        return array_map(function (PontoHistorico $ponto) use ($itens, $extrato) {
            $daCompra = $itens[$ponto->compraId];

            return [
                'ponto' => $ponto,
                'fornecedor' => $daCompra->first()->compra->fornecedor?->nome,
                'embalagens' => $daCompra
                    ->map(fn (CompraItem $item) => BigDecimal::of($item->qtd_embalagens)->strippedOfTrailingZeros().' × '.$item->embalagem->nome)
                    ->join(' + '),
                'media' => $extrato === null ? null : self::mediaAte($extrato, $ponto->data),
            ];
        }, $this->pontos([$insumo->id])[$insumo->id] ?? []);
    }

    /**
     * Custo por g ou ml fica ilegível (R$ 0,04398/g): a tela mostra por kg ou l. Só exibição.
     *
     * @return array{0: int, 1: string} fator e rótulo da unidade
     */
    public static function unidadeExibicao(Unidade $base): array
    {
        return match ($base) {
            Unidade::G => [1000, 'kg'],
            Unidade::Ml => [1000, 'l'],
            default => [1, $base->value],
        };
    }

    /**
     * "Café subiu 13,7% na compra de 10/11 (R$ 43,98 → R$ 50,00/kg). Passou do CMV alvo: Café coado 100 ml."
     *
     * @param  array{insumo: Insumo, ponto: PontoHistorico, produtos: list<Produto>}  $alta
     */
    public static function mensagem(array $alta): string
    {
        ['insumo' => $insumo, 'ponto' => $ponto, 'produtos' => $produtos] = $alta;
        [$fator, $rotulo] = self::unidadeExibicao($insumo->unidade_base);
        $casas = $fator === 1 ? 4 : 2;

        return "{$insumo->nome} subiu ".Formato::percentual($ponto->variacao)
            .' na compra de '.date('d/m', strtotime($ponto->data))
            .' ('.Formato::moeda($ponto->custoAnterior->multipliedBy($fator), $casas)
            .' → '.Formato::moeda($ponto->custoUnitario->multipliedBy($fator), $casas)."/{$rotulo})."
            .($produtos === [] ? '' : ' Passou do CMV alvo: '.collect($produtos)->pluck('nome')->join(', ').'.');
    }

    public function limite(): string
    {
        return Configuracao::valor(Configuracao::ALERTA_ALTA_INSUMO) ?? '0';
    }

    /**
     * Altas da última compra de cada insumo ativo nos últimos 30 dias (painel inicial), maior alta primeiro.
     *
     * @return list<array{insumo: Insumo, ponto: PontoHistorico, produtos: list<Produto>}>
     */
    public function altasRecentes(?string $hoje = null): array
    {
        $desde = CarbonImmutable::parse($hoje ?? today())->subDays(self::DIAS_ALERTA)->toDateString();
        $limite = $this->limite();
        $altas = [];

        foreach ($this->pontos() as $insumoId => $pontos) {
            $ultimo = $pontos[array_key_last($pontos)];

            if ($ultimo->data >= $desde && $ultimo->altaAcimaDe($limite) && ($insumo = Insumo::find($insumoId))?->ativo) {
                $altas[] = $this->alta($insumo, $ultimo);
            }
        }

        usort($altas, fn (array $a, array $b) => $b['ponto']->variacao->compareTo($a['ponto']->variacao));

        return $altas;
    }

    /**
     * Insumos desta compra que saíram mais caros que na compra anterior acima do limite (aviso ao salvar).
     *
     * @return list<array{insumo: Insumo, ponto: PontoHistorico, produtos: list<Produto>}>
     */
    public function altasDaCompra(Compra $compra): array
    {
        $limite = $this->limite();
        $altas = [];

        foreach ($this->pontos($compra->itens()->pluck('insumo_id')->unique()->all()) as $insumoId => $pontos) {
            foreach ($pontos as $ponto) {
                if ((int) $ponto->compraId === $compra->id && $ponto->altaAcimaDe($limite)) {
                    $altas[] = $this->alta(Insumo::find($insumoId), $ponto);
                }
            }
        }

        return $altas;
    }

    /**
     * Produtos ativos que ficavam dentro do CMV alvo com o custo vigente na véspera da compra e hoje estão acima.
     *
     * @return array{insumo: Insumo, ponto: PontoHistorico, produtos: list<Produto>}
     */
    private function alta(Insumo $insumo, PontoHistorico $ponto): array
    {
        $antes = $this->custos->custoNaData($insumo, CarbonImmutable::parse($ponto->data)->subDay()->toDateString());
        $produtos = [];

        foreach ($this->fichas->simularCustoInsumo($insumo->id, $antes->incompleto ? null : (string) $antes->custoUnitarioBase) as $linha) {
            if ($linha['atual']->status === StatusCmv::AcimaDoAlvo && $linha['simulado']->status === StatusCmv::Ok) {
                $produtos[] = $linha['produto'];
            }
        }

        return ['insumo' => $insumo, 'ponto' => $ponto, 'produtos' => $produtos];
    }

    /**
     * @param  list<int>|null  $insumoIds
     * @return array<int, list<PontoHistorico>>
     */
    private function pontos(?array $insumoIds = null): array
    {
        return CompraItem::query()
            ->join('compras', 'compras.id', '=', 'compra_itens.compra_id')
            ->when($insumoIds !== null, fn ($query) => $query->whereIn('compra_itens.insumo_id', $insumoIds))
            ->toBase()
            ->get(['compra_itens.insumo_id', 'compras.id as compra_id', 'compras.data', 'compra_itens.preco_total', 'compra_itens.quantidade_total_base'])
            ->groupBy('insumo_id')
            ->map(fn ($linhas) => HistoricoCusto::porCompra($linhas->map(fn (object $linha) => new CompraRegistrada(
                compraId: $linha->compra_id,
                data: substr((string) $linha->data, 0, 10),
                precoTotal: (string) $linha->preco_total,
                quantidadeTotalBase: (string) $linha->quantidade_total_base,
            ))))
            ->filter()
            ->all();
    }

    /**
     * Custo médio depois da última compra até a data (fim do dia).
     *
     * @param  list<LinhaExtrato>  $extrato
     */
    private static function mediaAte(array $extrato, string $data): ?BigDecimal
    {
        $media = null;

        foreach ($extrato as $linha) {
            if ($linha->evento->data > $data) {
                break;
            }

            if ($linha->evento->tipo === TipoEvento::Compra) {
                $media = $linha->custoMedio;
            }
        }

        return $media;
    }
}
