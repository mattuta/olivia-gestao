<?php

namespace App\Filament\Pdv\Pages;

use App\Domain\Estoque\AvisoValidade;
use App\Domain\Vendas\CalculadoraVenda;
use App\Domain\Vendas\VendaInvalida;
use App\Filament\Pdv\Concerns\ImprimeComandas;
use App\Filament\Pdv\Concerns\MontaPedido;
use App\Filament\Pdv\Concerns\RecebePagamentos;
use App\Filament\Support\SoComPdv;
use App\Models\Caixa;
use App\Models\Configuracao;
use App\Services\ValidadeService;
use App\Services\VendaService;
use App\Support\Formato;
use BackedEnum;
use Brick\Math\BigDecimal;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Tela de venda do balcão: grade de produtos e combos, pedido, desconto, cortesia e recebimento com troco.
 * O pedido fica na tela; a venda só é gravada ao receber (já paga).
 */
class VenderPdv extends Page
{
    use ImprimeComandas;
    use MontaPedido;
    use RecebePagamentos;
    use SoComPdv;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static ?string $navigationLabel = 'Vender';

    protected static ?string $title = 'Vender';

    protected static ?string $slug = 'vender';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.vender-pdv';

    public string $descontoVenda = '';

    /** 'valor' (R$) ou 'percentual' (% do subtotal) */
    public string $tipoDescontoVenda = 'valor';

    /** @var list<string> "Leite (vence amanhã)": calculado ao abrir a tela, não a cada toque */
    public array $avisosValidade = [];

    public function mount(): void
    {
        $this->avisosValidade = array_map(
            fn (AvisoValidade $aviso) => $aviso->nome.' ('.mb_strtolower($aviso->situacao->rotulo($aviso->dias)).')',
            app(ValidadeService::class)->avisos(),
        );
    }

    public function getTitle(): string|Htmlable
    {
        return Caixa::aberto() ? 'Vender' : 'Vender — caixa fechado';
    }

    public function updatedDescontoVenda(): void
    {
        $this->limparPagamentos();
    }

    public function updatedTipoDescontoVenda(): void
    {
        $this->limparPagamentos();
    }

    public function limpar(): void
    {
        $this->reset(['carrinho', 'descontoVenda', 'tipoDescontoVenda', 'pagamentos', 'dividir', 'linhaAberta', 'avulsoAberto', 'avulsoDescricao', 'avulsoPreco']);
    }

    public function receber(VendaService $vendas): void
    {
        // toque repetido depois de a venda já ter sido gravada (o pedido foi limpo): nada a fazer
        if ($this->carrinho === []) {
            return;
        }

        $caixa = Caixa::aberto();

        if ($caixa === null) {
            Notification::make()->danger()->title(VendaInvalida::semCaixaAberto()->getMessage())->send();

            return;
        }

        try {
            ['venda' => $venda, 'troco' => $troco] = $vendas->registrar($caixa, $this->carrinho, $this->descontoDoPedido(), $this->pagamentosParaRegistro());
        } catch (VendaInvalida $erro) {
            Notification::make()->danger()->title($erro->getMessage())->send();

            return;
        }

        Notification::make()->success()
            ->title("Venda nº {$venda->numero}: ".Formato::moeda($venda->total))
            ->body($troco->isPositive() ? 'Troco: '.Formato::moeda($troco) : null)
            ->persistent(fn () => $troco->isPositive())
            ->actions([
                Action::make('comprovante')->label('Comprovante')->icon(Heroicon::OutlinedPrinter)->url(route('pdv.imprimir.comprovante', ['venda' => $venda, 'auto' => 1]), shouldOpenInNewTab: true),
                Action::make('pedido')->label('Comandas de novo')->icon(Heroicon::OutlinedPrinter)->url(route('pdv.imprimir.pedido', ['venda' => $venda, 'auto' => 1]), shouldOpenInNewTab: true),
            ])
            ->send();

        $this->imprimirComandas($venda);
        $this->limpar();
    }

    protected function pedidoMudou(): void
    {
        $this->limparPagamentos();
    }

    /** Desconto da venda digitado, em R$ (o % é sobre o subtotal). */
    protected function descontoDoPedido(): string
    {
        if (! is_numeric($this->descontoVenda)) {
            return '0';
        }

        if ($this->tipoDescontoVenda !== 'percentual') {
            return $this->descontoVenda;
        }

        $subtotal = app(VendaService::class)->calcular($this->carrinho)->subtotal;

        return CalculadoraVenda::descontoPercentual((string) $subtotal, (string) BigDecimal::of($this->descontoVenda)->dividedBy(100, 6));
    }

    protected function valorAReceber(): ?BigDecimal
    {
        return $this->resultadoDoPedido()?->total;
    }

    protected function getViewData(): array
    {
        $resultado = $this->resultadoDoPedido();
        $limite = (string) Configuracao::valor(Configuracao::PDV_DESCONTO_MAX_COLABORADOR);

        return [
            'caixa' => Caixa::aberto(),
            ...$this->dadosDoPedido($resultado),
            ...$this->dadosDoRecebimento($resultado?->total),
            'acimaDoLimite' => $resultado !== null && ! auth()->user()->ehDono() && CalculadoraVenda::excedeLimiteDesconto($resultado, $limite),
            'limite' => $limite,
        ];
    }
}
