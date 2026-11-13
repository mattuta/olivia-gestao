<?php

namespace App\Filament\Widgets;

use App\Domain\Custos\StatusCmv;
use App\Domain\Indices\SituacaoVencimento;
use App\Filament\Pages\ConfiguracaoFinanceira;
use App\Filament\Resources\ContasFixas\ContaFixaResource;
use App\Filament\Resources\FechamentosDiarios\FechamentoDiarioResource;
use App\Filament\Resources\Insumos\InsumoResource;
use App\Filament\Resources\MeiosPagamento\MeioPagamentoResource;
use App\Filament\Resources\Produtos\ProdutoResource;
use App\Models\Configuracao;
use App\Models\Insumo;
use App\Models\Produto;
use App\Services\AcompanhamentoService;
use App\Services\ContasPagarService;
use App\Services\HistoricoCustoService;
use App\Support\Formato;
use Carbon\CarbonImmutable;
use Filament\Widgets\Widget;

/**
 * O que precisa de atenção: dias sem fechamento, CMV acima do alvo, insumo mais caro, custo incompleto, configuração pendente.
 */
class AlertasWidget extends Widget
{
    protected string $view = 'filament.widgets.alertas';

    protected static ?int $sort = 4;

    /** Custos, contas e configuração: só o dono. */
    public static function canView(): bool
    {
        return auth()->user()?->ehDono() ?? false;
    }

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

        $contas = app(ContasPagarService::class);

        if ($vencidas = $contas->vencidas()) {
            $alertas[] = [count($vencidas).' conta(s) vencida(s) sem pagamento: '.collect($vencidas)->map(fn ($v) => $v->dados->conta->nome)->join(', ').'.', ContaFixaResource::getUrl('index')];
        }

        $amanha = today()->addDay()->toDateString();

        foreach ($contas->proximos(dias: 1) as $vencimento) {
            $quando = ContasPagarService::dataLimite($vencimento) === $amanha ? 'amanhã' : 'hoje';
            $alertas[] = [$vencimento->situacao === SituacaoVencimento::ComDesconto
                ? "Desconto de {$vencimento->dados->conta->nome} acaba {$quando} (".Formato::moeda($vencimento->valorComDesconto).' em vez de '.Formato::moeda($vencimento->valor).').'
                : "{$vencimento->dados->conta->nome} vence {$quando} (".Formato::moeda($vencimento->valor).').', ContaFixaResource::getUrl('index')];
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
