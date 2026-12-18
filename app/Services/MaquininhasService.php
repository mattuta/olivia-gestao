<?php

namespace App\Services;

use App\Domain\Indices\ComparadorMaquininhas;
use App\Domain\Indices\ModalidadePagamento;
use App\Domain\Indices\ResultadoMaquininha;
use App\Models\FechamentoPagamento;
use App\Models\Maquininha;
use App\Models\MeioPagamento;
use App\Support\Formato;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Ponte do comparador de maquininhas com o banco: volume por modalidade (fechamentos ou meta) e aplicar as taxas.
 */
class MaquininhasService
{
    public const DIAS = 90;

    public function __construct(private IndicesService $indices) {}

    /**
     * Volume do mês por modalidade da maquininha (2 casas):
     * com fechamentos nos últimos 90 dias, a média por fechamento × dias abertos do mês; senão, a meta do mês × participação estimada.
     *
     * @return array{volumes: array<string, string>, origem: string}
     */
    public function volumesSugeridos(?CarbonImmutable $hoje = null): array
    {
        $hoje ??= CarbonImmutable::today();
        $volumes = collect(ModalidadePagamento::daMaquininha())->mapWithKeys(fn (ModalidadePagamento $m) => [$m->value => BigDecimal::zero()])->all();
        $mes = $this->indices->doMes($hoje->year, $hoje->month);
        $diasAbertos = $mes->parametros->diasAbertos;

        $pagamentos = FechamentoPagamento::query()
            ->whereHas('fechamento', fn ($q) => $q
                ->where('data', '>=', $hoje->subDays(self::DIAS)->toDateTimeString())
                ->where('data', '<=', $hoje->endOfDay()->toDateTimeString()))
            ->with('meioPagamento')
            ->get();
        $fechamentos = $pagamentos->pluck('fechamento_diario_id')->unique()->count();

        if ($fechamentos > 0 && $diasAbertos > 0) {
            foreach ($pagamentos as $pagamento) {
                $modalidade = $pagamento->meioPagamento?->modalidade?->value;
                if (isset($volumes[$modalidade])) {
                    $volumes[$modalidade] = $volumes[$modalidade]->plus($pagamento->valor);
                }
            }

            return [
                'volumes' => array_map(fn (BigDecimal $total) => (string) $total->multipliedBy($diasAbertos)->dividedBy($fechamentos, 2, RoundingMode::HalfUp), $volumes),
                'origem' => "Média de {$fechamentos} fechamento(s) dos últimos ".self::DIAS." dias × {$diasAbertos} dias abertos neste mês.",
            ];
        }

        $meta = $mes->resultado->metaMes;
        if ($meta !== null && $meta->isPositive()) {
            foreach (MeioPagamento::query()->where('ativo', true)->get() as $meio) {
                if (isset($volumes[$meio->modalidade->value])) {
                    $volumes[$meio->modalidade->value] = $volumes[$meio->modalidade->value]->plus($meta->multipliedBy($meio->participacao_estimada));
                }
            }

            return [
                'volumes' => array_map(fn (BigDecimal $v) => (string) $v->toScale(2, RoundingMode::HalfUp), $volumes),
                'origem' => 'Sem fechamentos ainda: meta do mês ('.Formato::moeda($meta).') × participação estimada de cada meio.',
            ];
        }

        return [
            'volumes' => array_map(fn (BigDecimal $v) => '0', $volumes),
            'origem' => 'Sem fechamentos nem meta: digite quanto espera passar em cada modalidade por mês.',
        ];
    }

    /**
     * @param  array<string, string>  $volumes
     * @return list<ResultadoMaquininha>
     */
    public function comparar(array $volumes): array
    {
        return ComparadorMaquininhas::comparar(
            Maquininha::query()->where('ativo', true)->orderBy('nome')->get()->map->paraDados()->all(),
            $volumes,
        );
    }

    /**
     * Copia as taxas da maquininha para os meios de pagamento ativos de cada modalidade (os de fora não mudam)
     * e a marca como a atual. Devolve os meios alterados.
     *
     * @return list<string>
     */
    public function aplicar(Maquininha $maquininha): array
    {
        return DB::transaction(function () use ($maquininha) {
            $alterados = [];

            foreach (MeioPagamento::query()->where('ativo', true)->orderBy('nome')->get() as $meio) {
                $taxa = $maquininha->taxa($meio->modalidade);
                if ($taxa === null) {
                    continue;
                }

                $meio->update(['taxa_percentual' => $taxa]);
                $alterados[] = $meio->nome;
            }

            $maquininha->update(['atual' => true]);

            return $alterados;
        });
    }
}
