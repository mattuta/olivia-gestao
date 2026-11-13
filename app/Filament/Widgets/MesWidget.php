<?php

namespace App\Filament\Widgets;

use App\Services\AcompanhamentoService;
use App\Services\CmvGeralService;
use App\Support\Formato;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * O mês até agora: realizado × meta, projeção de fechamento, ticket médio, perda real e CMV do cardápio.
 */
class MesWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    /** Totais do mês: só o dono. */
    public static function canView(): bool
    {
        return auth()->user()?->ehDono() ?? false;
    }

    protected function getHeading(): ?string
    {
        return Formato::mes(today()).' até agora';
    }

    protected function getStats(): array
    {
        $mes = app(AcompanhamentoService::class)->hoje()['mes'];
        $a = $mes['acompanhamento'];
        $r = $mes['indices']->resultado;
        $p = $mes['indices']->parametros;
        $cmvCardapio = app(CmvGeralService::class)->mediaCardapio();

        return [
            Stat::make('Faturamento do mês', Formato::moeda($a->realizado))
                ->description($a->atingimentoAcumulado
                    ? Formato::percentual($a->atingimentoAcumulado).' da meta até hoje ('.Formato::moeda($a->metaAteHoje).')'
                    : 'Nenhum dia fechado ainda')
                ->color(match (true) {
                    $a->atingimentoAcumulado === null => 'gray',
                    $a->atingimentoAcumulado->isGreaterThanOrEqualTo(1) => 'success',
                    default => 'danger',
                }),
            Stat::make('Projeção de fechamento', $a->projecao ? Formato::moeda($a->projecao) : '—')
                ->description($r->metaMes
                    ? 'Meta '.Formato::moeda($r->metaMes).' · equilíbrio '.Formato::moeda($r->pontoEquilibrio)
                    : 'Ponto de equilíbrio impossível')
                ->color(match (true) {
                    $a->projecao === null || $r->metaMes === null => 'gray',
                    $a->projecao->isGreaterThanOrEqualTo($r->metaMes) => 'success',
                    $a->projecao->isGreaterThanOrEqualTo($r->pontoEquilibrio) => 'warning',
                    default => 'danger',
                }),
            Stat::make('Ticket médio', $a->ticketMedio ? Formato::moeda($a->ticketMedio) : ($p->ticketMedio ? Formato::moeda($p->ticketMedio) : '—'))
                ->description($a->ticketMedio ? 'Real do mês' : 'Estimado (sem atendimentos lançados)'),
            Stat::make('Perda real', $mes['perda']->percentual ? Formato::percentual($mes['perda']->percentual) : '—')
                ->description('Estimada: '.Formato::percentual($p->perdas).' · descartado '.Formato::moeda($mes['perda']->custoDescartado))
                ->color($mes['perda']->percentual?->isGreaterThan($p->perdas) ? 'danger' : 'gray'),
            Stat::make('CMV médio do cardápio', $cmvCardapio ? Formato::percentual($cmvCardapio) : '—')
                ->description('Média simples dos produtos ativos'),
            Stat::make('Margem de contribuição', Formato::percentual($r->mc))
                ->description('CMV '.Formato::percentual($p->cmv).' + taxas + perdas')
                ->color($r->possivel ? 'gray' : 'danger'),
        ];
    }
}
