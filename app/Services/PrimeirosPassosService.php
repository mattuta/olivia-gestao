<?php

namespace App\Services;

use App\Domain\Estoque\StatusInventario;
use App\Domain\Indices\Recorrencia;
use App\Filament\Pages\Backups;
use App\Filament\Pages\ConfiguracaoFinanceira;
use App\Filament\Resources\ContasFixas\ContaFixaResource;
use App\Filament\Resources\Insumos\InsumoResource;
use App\Filament\Resources\Inventarios\InventarioResource;
use App\Filament\Resources\MeiosPagamento\MeioPagamentoResource;
use App\Filament\Resources\Produtos\ProdutoResource;
use App\Models\Configuracao;
use App\Models\ContaFixa;
use App\Models\Insumo;
use App\Models\Inventario;
use App\Models\MeioPagamento;
use App\Models\Produto;
use Brick\Math\BigDecimal;

/**
 * O que falta para começar a usar o sistema de verdade (lista no Início, some quando tudo estiver feito).
 */
class PrimeirosPassosService
{
    public function __construct(
        private DadosExemploService $exemplo,
        private BackupService $backups,
    ) {}

    /** @return list<array{chave: string, titulo: string, dica: string, feito: bool, url: ?string}> */
    public function itens(): array
    {
        $meios = MeioPagamento::query()->where('ativo', true)->pluck('participacao_estimada');
        $contas = ContaFixa::query()->where('ativo', true)->get();
        $insumos = Insumo::query()->where('ativo', true);
        $produtos = Produto::query()->where('ativo', true);

        return [
            [
                'chave' => 'exemplo',
                'titulo' => 'Remover os dados de exemplo',
                'dica' => 'Contas, meios de pagamento e metas do cenário de exemplo. Faz backup antes.',
                'feito' => ! $this->exemplo->existe(),
                'url' => null,
            ],
            [
                'chave' => 'abertura',
                'titulo' => 'Data de abertura e dias de funcionamento',
                'dica' => 'O mês da abertura é o "mês 1" das metas e da projeção.',
                'feito' => filled(Configuracao::query()->where('chave', Configuracao::DATA_ABERTURA)->value('valor')),
                'url' => ConfiguracaoFinanceira::getUrl(),
            ],
            [
                'chave' => 'meios',
                'titulo' => 'Meios de pagamento com as taxas reais',
                'dica' => 'Pix, débito, crédito… com a taxa da maquininha; as participações somam 100%.',
                'feito' => $meios->isNotEmpty() && BigDecimal::sum(...$meios->map(fn ($p) => (string) $p)->all())->isEqualTo(1),
                'url' => MeioPagamentoResource::getUrl('index'),
            ],
            [
                'chave' => 'contas',
                'titulo' => 'Contas fixas com dia de vencimento',
                'dica' => 'Aluguel, energia, internet, DAS, pró-labore…',
                'feito' => $contas->isNotEmpty() && $contas->every(fn (ContaFixa $conta) => $conta->recorrencia === Recorrencia::Eventual || $conta->dia_vencimento !== null),
                'url' => ContaFixaResource::getUrl('index'),
            ],
            [
                'chave' => 'insumos',
                'titulo' => 'Insumos com compra registrada',
                'dica' => 'Sem compra, o insumo entra como R$ 0 nas fichas.',
                'feito' => (clone $insumos)->exists() && ! (clone $insumos)->whereNull('custo_unitario_atual')->exists(),
                'url' => InsumoResource::getUrl('index'),
            ],
            [
                'chave' => 'produtos',
                'titulo' => 'Fichas técnicas com preço de venda',
                'dica' => 'Cada produto do cardápio com a ficha completa e o preço.',
                'feito' => (clone $produtos)->exists() && ! (clone $produtos)->whereNull('preco_venda')->exists(),
                'url' => ProdutoResource::getUrl('index'),
            ],
            [
                'chave' => 'inventario',
                'titulo' => 'Inventário inicial fechado',
                'dica' => 'Contagem do estoque antes de abrir: é o ponto de partida do CMV real.',
                'feito' => Inventario::query()->where('status', StatusInventario::Fechado)->exists(),
                'url' => InventarioResource::getUrl('create'),
            ],
            [
                'chave' => 'backup',
                'titulo' => 'Primeiro backup',
                'dica' => 'Depois, baixe um de vez em quando e guarde fora do computador.',
                'feito' => $this->backups->listar() !== [],
                'url' => Backups::getUrl(),
            ],
        ];
    }

    public function concluido(): bool
    {
        return collect($this->itens())->every('feito');
    }
}
