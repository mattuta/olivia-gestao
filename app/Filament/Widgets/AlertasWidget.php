<?php

namespace App\Filament\Widgets;

use App\Domain\Custos\StatusCmv;
use App\Filament\Pages\ConfiguracaoFinanceira;
use App\Filament\Resources\FechamentosDiarios\FechamentoDiarioResource;
use App\Filament\Resources\Insumos\InsumoResource;
use App\Filament\Resources\MeiosPagamento\MeioPagamentoResource;
use App\Filament\Resources\Produtos\ProdutoResource;
use App\Models\Configuracao;
use App\Models\Insumo;
use App\Models\Produto;
use App\Services\AcompanhamentoService;
use App\Services\HistoricoCustoService;
use Carbon\CarbonImmutable;
use Filament\Widgets\Widget;

/**
 * O que precisa de atenção: dias sem fechamento, CMV acima do alvo, insumo mais caro, custo incompleto, configuração pendente.
 */
class AlertasWidget extends Widget
{
    protected string $view = 'filament.widgets.alertas';

    protected static ?int $sort = 4;

    protected function getViewData(): array
    {
        $mes = app(AcompanhamentoService::class)->hoje()['mes'];
        $alertas = [];

        if (! Configuracao::valor(Configuracao::DATA_ABERTURA)) {
            $alertas[] = ['Informe a data de abertura e os dias de funcionamento.', ConfiguracaoFinanceira::getUrl()];
        }

        if (! $mes['indices']->resultado->possivel) {
            $alertas[] = ['Ponto de equilíbrio impossível: os custos variáveis passam de 100%.', ConfiguracaoFinanceira::getUrl()];
        }

        if ($semFechamento = $mes['acompanhamento']->diasSemFechamento) {
            $dias = collect($semFechamento)->map(fn ($data) => CarbonImmutable::parse($data)->format('d/m'))->join(', ');
            $alertas[] = [count($semFechamento).' dia(s) aberto(s) sem fechamento (contam como zero): '.$dias.'.', FechamentoDiarioResource::getUrl('index')];
        }

        if ($acima = Produto::query()->where('ativo', true)->where('status_cmv', StatusCmv::AcimaDoAlvo)->count()) {
            $alertas[] = ["{$acima} produto(s) com CMV acima do alvo.", ProdutoResource::getUrl('index', ['filters' => ['status_cmv' => ['value' => StatusCmv::AcimaDoAlvo->value]]])];
        }

        foreach (app(HistoricoCustoService::class)->altasRecentes() as $alta) {
            $alertas[] = [HistoricoCustoService::mensagem($alta), InsumoResource::getUrl('edit', ['record' => $alta['insumo']])];
        }

        if ($incompletos = Insumo::query()->where('ativo', true)->whereNull('custo_unitario_atual')->count()) {
            $alertas[] = ["{$incompletos} insumo(s) sem custo (entram como R$ 0 nas fichas).", InsumoResource::getUrl('index')];
        }

        if (! $mes['indices']->somaParticipacoes->isEqualTo(1)) {
            $alertas[] = ['As participações dos meios de pagamento não somam 100%.', MeioPagamentoResource::getUrl('index')];
        }

        return ['alertas' => $alertas];
    }
}
