<?php

namespace App\Services;

use App\Domain\Compras\LinhaListaCompras;
use App\Domain\Compras\ListaCompras;
use App\Domain\Indices\DestinoSobra;
use App\Filament\Pages\ListaIngredientes;
use App\Models\FechamentoDiario;
use App\Models\Insumo;
use App\Models\Produto;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Lista de compras (fase 17): média de vendas dos fechamentos, explosão das fichas, saldo do estoque e embalagens de compra.
 */
class ListaComprasService
{
    public const HISTORICO_DIAS = 28;

    public function __construct(private EstoqueService $estoque) {}

    /**
     * Quantidade sugerida de cada produto ativo para os próximos N dias: média por dia com fechamento nos
     * últimos 28 dias (vendido + sobras descartadas ou consumidas, como a baixa do estoque) × N, para cima.
     *
     * @return array{quantidades: array<int, int>, fechamentos: int}
     */
    public function sugestao(int $dias, ?CarbonImmutable $hoje = null): array
    {
        $hoje ??= CarbonImmutable::today();
        $fechamentos = FechamentoDiario::query()
            ->with(['vendas', 'sobras'])
            ->whereDate('data', '>', $hoje->subDays(self::HISTORICO_DIAS)->toDateString())
            ->whereDate('data', '<=', $hoje->toDateString())
            ->get();

        $consumido = [];
        foreach ($fechamentos as $fechamento) {
            $produtos = $fechamento->vendas->pluck('produto_id')->merge($fechamento->sobras->pluck('produto_id'))->unique();

            foreach ($produtos as $produtoId) {
                $perdas = $fechamento->sobras->where('produto_id', $produtoId)
                    ->reject(fn ($sobra) => $sobra->destino === DestinoSobra::Reaproveitado)
                    ->map(fn ($sobra) => (string) $sobra->sobra);

                $consumido[$produtoId] = ($consumido[$produtoId] ?? BigDecimal::zero())
                    ->plus(CardapioService::vendido($fechamento, $produtoId) ?? '0')
                    ->plus(BigDecimal::sum('0', ...$perdas->all()));
            }
        }

        return [
            'quantidades' => Produto::query()->where('ativo', true)->pluck('id')
                ->mapWithKeys(fn (int $id) => [$id => ListaCompras::quantidadePelaMedia((string) ($consumido[$id] ?? '0'), $fechamentos->count(), $dias)])
                ->all(),
            'fechamentos' => $fechamentos->count(),
        ];
    }

    /**
     * A lista agrupada pela categoria do insumo (em ordem alfabética), com a embalagem de compra e a marca em uso.
     *
     * @param  array<int|string, string>  $quantidades  produto_id → quantidade
     * @return array{grupos: Collection<string, list<array>>, custo: BigDecimal, semCusto: int, semEmbalagem: int, erros: list<string>}
     */
    public function montar(array $quantidades, bool $descontarEstoque): array
    {
        $explosoes = $this->estoque->explosoes();
        $quantidades = array_filter($quantidades, fn ($q) => is_numeric($q));

        $insumos = Insumo::query()
            ->whereKey(collect($explosoes['coeficientes'])->only(array_keys($quantidades))->flatMap(fn ($c) => array_keys($c))->unique()->all())
            ->with(['categoria', 'embalagens'])
            ->get()
            ->keyBy('id');

        $embalagens = $insumos->map(fn (Insumo $insumo) => ListaIngredientes::embalagemDeCompra($insumo));

        $saldos = $descontarEstoque
            ? collect($this->estoque->saldos(apenasAtivos: false))->mapWithKeys(fn (array $s) => [$s['insumo']->id => (string) $s['posicao']->saldo])->all()
            : null;

        $linhas = ListaCompras::calcular(
            $quantidades,
            $explosoes['coeficientes'],
            $saldos,
            $embalagens->map(fn ($embalagem) => $embalagem?->pendente() === false ? (string) $embalagem->conteudo_base : null)->all(),
            $insumos->map(fn (Insumo $insumo) => $insumo->custo_unitario_atual === null ? null : (string) $insumo->custo_unitario_atual)->all(),
        );

        $marcas = app(CustoInsumoService::class)->marcasEmUso(array_keys($linhas));

        $grupos = collect($linhas)
            ->map(fn (LinhaListaCompras $linha) => [
                'linha' => $linha,
                'insumo' => $insumos[$linha->insumoId],
                'embalagem' => $linha->embalagens !== null ? $embalagens[$linha->insumoId] : null,
                'marca' => $marcas[$linha->insumoId] ?? null,
            ])
            ->sortBy(fn (array $item) => Str::lower(Str::ascii($item['insumo']->nome)))
            ->groupBy(fn (array $item) => $item['insumo']->categoria?->nome ?? 'Sem categoria')
            ->sortKeys()
            ->map(fn ($itens) => $itens->values()->all());

        $produtosNaLista = array_keys(array_filter($quantidades, fn ($q) => BigDecimal::of($q)->isPositive()));

        return [
            'grupos' => $grupos,
            'custo' => BigDecimal::sum('0', ...array_map(fn (LinhaListaCompras $l) => $l->custo ?? BigDecimal::zero(), $linhas)),
            'semCusto' => count(array_filter($linhas, fn (LinhaListaCompras $l) => $l->custo === null)),
            'semEmbalagem' => count(array_filter($linhas, fn (LinhaListaCompras $l) => $l->embalagens === null)),
            'erros' => array_values(array_intersect_key($explosoes['erros'], array_flip($produtosNaLista))),
        ];
    }
}
