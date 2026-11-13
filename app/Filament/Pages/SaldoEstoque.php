<?php

namespace App\Filament\Pages;

use App\Filament\Support\SoDono;
use App\Models\Configuracao;
use App\Models\Insumo;
use App\Services\EstoqueService;
use BackedEnum;
use Brick\Math\BigDecimal;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Saldo esperado de hoje por insumo (último inventário + compras + entradas − saídas avulsas − baixa pelas vendas) e extrato.
 */
class SaldoEstoque extends Page
{
    use SoDono;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|UnitEnum|null $navigationGroup = 'Estoque';

    protected static ?string $navigationLabel = 'Saldo do estoque';

    protected static ?string $title = 'Saldo do estoque';

    protected static ?string $slug = 'estoque/saldo';

    protected static ?int $navigationSort = 0;

    protected string $view = 'filament.pages.saldo-estoque';

    #[Url]
    public ?string $insumo = null;

    protected function getViewData(): array
    {
        $servico = app(EstoqueService::class);
        $saldos = $servico->saldos();
        $insumo = $this->insumo ? Insumo::find($this->insumo) : null;

        return [
            'saldos' => $saldos,
            'total' => BigDecimal::sum('0', ...array_column($saldos, 'valor')),
            'negativos' => array_values(array_filter($saldos, fn (array $linha) => $linha['posicao']->negativo())),
            'semContagem' => count(array_filter($saldos, fn (array $linha) => $linha['posicao']->ultimaContagem === null)),
            'politica' => Configuracao::politicaCusto(),
            'fichasComErro' => $servico->explosoes()['erros'],
            'insumoAtual' => $insumo,
            'extrato' => $insumo ? array_reverse($servico->posicao($insumo)->extrato) : [],
        ];
    }
}
