<?php

namespace App\Filament\Pdv\Pages;

use App\Domain\Vendas\CalculadoraVenda;
use App\Domain\Vendas\DivisaoConta;
use App\Domain\Vendas\StatusVenda;
use App\Domain\Vendas\VendaInvalida;
use App\Filament\Pdv\Concerns\ImprimeComandas;
use App\Filament\Pdv\Concerns\MontaPedido;
use App\Filament\Pdv\Concerns\RecebePagamentos;
use App\Filament\Support\SoComPdv;
use App\Models\Venda;
use App\Models\VendaItem;
use App\Services\MesaService;
use App\Services\SalaoService;
use App\Services\VendaService;
use App\Support\Formato;
use Brick\Math\BigDecimal;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Url;

/**
 * Conta de uma mesa: lançar itens aos poucos, desconto, e receber tudo, em partes iguais ou por itens.
 * Fecha (vira venda paga) quando a soma dos pagamentos bate com o total.
 */
class ContaMesaPdv extends Page
{
    use ImprimeComandas;
    use MontaPedido;
    use RecebePagamentos;
    use SoComPdv;

    public const TUDO = 'tudo';

    public const IGUAIS = 'iguais';

    public const ITENS = 'itens';

    protected static ?string $slug = 'mesa';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.conta-mesa-pdv';

    /** Id da venda aberta da mesa. */
    #[Url]
    public ?int $conta = null;

    /** Como a próxima parte é recebida: tudo o que falta, partes iguais ou por itens. */
    public string $modo = self::TUDO;

    /** Em quantas partes iguais o que falta é dividido. */
    public int $pessoas = 2;

    /** @var list<int> itens escolhidos para a parte (por itens) */
    public array $selecionados = [];

    public string $descontoConta = '';

    public string $tipoDescontoConta = 'valor';

    public static function urlDa(Venda $conta): string
    {
        return static::getUrl(['conta' => $conta->id], panel: 'pdv');
    }

    public function mount(): void
    {
        if ($this->venda()?->status !== StatusVenda::Aberta) {
            Notification::make()->warning()->title('Esta mesa não está mais aberta.')->send();
            $this->redirect(MesasPdv::getUrl(panel: 'pdv'));
        }
    }

    public function getTitle(): string|Htmlable
    {
        return 'Mesa '.($this->venda()?->mesa ?? '');
    }

    public function lancar(MesaService $mesas): void
    {
        if ($this->carrinho === []) {
            return;
        }

        $this->executar(function () use ($mesas) {
            $conta = $this->vendaAberta();
            $ultimo = (int) $conta->itens()->max('id');
            $mesas->lancar($conta, $this->carrinho);
            $this->reset(['carrinho', 'linhaAberta']);
            $this->limparPagamentos();

            // as comandas levam só o que acabou de ser lançado
            $novos = $conta->itens()->where('id', '>', $ultimo)->pluck('id')->all();

            Notification::make()->success()
                ->title('Lançado na mesa '.$conta->mesa)
                ->actions([
                    Action::make('pedido')->label('Imprimir comandas de novo')->icon(Heroicon::OutlinedPrinter)
                        ->url(route('pdv.imprimir.pedido', ['venda' => $conta, 'itens' => implode(',', $novos), 'auto' => 1]), shouldOpenInNewTab: true),
                ])
                ->send();

            $this->imprimirComandas($conta, $novos);
        });
    }

    public function removerItem(int $item, MesaService $mesas): void
    {
        $this->executar(function () use ($item, $mesas) {
            $mesas->removerItem(VendaItem::query()->where('venda_id', $this->conta)->findOrFail($item));
            $this->selecionados = array_values(array_diff($this->selecionados, [$item]));
            $this->limparPagamentos();
        });
    }

    public function aplicarDesconto(MesaService $mesas): void
    {
        $this->executar(function () use ($mesas) {
            $conta = $this->vendaAberta();
            $valor = is_numeric($this->descontoConta) ? $this->descontoConta : '0';

            if ($this->tipoDescontoConta === 'percentual') {
                $valor = CalculadoraVenda::descontoPercentual((string) $conta->subtotal, (string) BigDecimal::of($valor)->dividedBy(100, 6));
            }

            $mesas->definirDesconto($conta, $valor);
            $this->descontoConta = '';
            $this->limparPagamentos();
        });
    }

    public function escolherModo(string $modo): void
    {
        $this->modo = in_array($modo, [self::TUDO, self::IGUAIS, self::ITENS], true) ? $modo : self::TUDO;
        $this->selecionados = [];
        $this->limparPagamentos();
    }

    public function alterarPessoas(int $delta): void
    {
        $this->pessoas = max(1, $this->pessoas + $delta);
        $this->limparPagamentos();
    }

    public function alternarItem(int $item): void
    {
        $this->selecionados = in_array($item, $this->selecionados, true)
            ? array_values(array_diff($this->selecionados, [$item]))
            : [...$this->selecionados, $item];
        $this->limparPagamentos();
    }

    public function receber(MesaService $mesas): void
    {
        $parte = $this->valorAReceber();

        // toque repetido depois de a conta já ter sido paga, ou nada escolhido
        if ($parte === null || $this->venda()?->status !== StatusVenda::Aberta) {
            return;
        }

        $this->executar(function () use ($mesas, $parte) {
            ['troco' => $troco, 'quitada' => $quitada, 'conta' => $conta] = $mesas->receber(
                $this->vendaAberta(),
                $this->pagamentosParaRegistro(),
                $this->modo === self::ITENS ? null : (string) $parte,
                $this->modo === self::ITENS ? $this->selecionados : [],
            );

            Notification::make()->success()
                ->title($quitada ? "Mesa {$conta->mesa} paga: ".Formato::moeda($conta->total) : 'Parte recebida: '.Formato::moeda($parte))
                ->body($troco->isPositive() ? 'Troco: '.Formato::moeda($troco) : null)
                ->persistent(fn () => $troco->isPositive() || $quitada)
                ->actions($quitada ? [
                    Action::make('comprovante')->label('Comprovante')->icon(Heroicon::OutlinedPrinter)
                        ->url(route('pdv.imprimir.comprovante', ['venda' => $conta, 'auto' => 1]), shouldOpenInNewTab: true),
                ] : [])
                ->send();

            if ($quitada) {
                $this->redirect(MesasPdv::getUrl(panel: 'pdv'));

                return;
            }

            $this->limparPagamentos();
            $this->selecionados = [];

            // partes iguais: quem pagou sai da divisão
            if ($this->modo === self::IGUAIS) {
                $this->pessoas = max(1, $this->pessoas - 1);
            }
        });
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('voltar')
                ->label('Mesas')
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('gray')
                ->url(fn () => MesasPdv::getUrl(panel: 'pdv')),
            Action::make('imprimirConta')
                ->label('Imprimir conta')
                ->icon(Heroicon::OutlinedPrinter)
                ->color('gray')
                // em partes iguais, a conta já sai dividida
                ->url(fn () => route('pdv.imprimir.conta', array_filter([
                    'venda' => $this->conta,
                    'pessoas' => $this->modo === self::IGUAIS ? $this->pessoas : null,
                    'auto' => 1,
                ])), shouldOpenInNewTab: true),
            ActionGroup::make([
                Action::make('transferir')
                    ->label('Trocar de mesa')
                    ->icon(Heroicon::OutlinedArrowsRightLeft)
                    ->color('gray')
                    ->modalWidth('sm')
                    ->schema([
                        TextInput::make('mesa')
                            ->label('Nova mesa')
                            ->required()
                            ->maxLength(30)
                            // sugestões: mesas do mapa sem conta aberta (dá para digitar outro número)
                            ->datalist(fn (SalaoService $salao) => collect($salao->mapa()['areas'])->pluck('mesas')->flatten(1)
                                ->reject(fn (array $item) => $item['conta'] !== null)->map(fn (array $item) => $item['mesa']->numero)->values()->all()),
                    ])
                    ->action(function (array $data, Action $action, MesaService $mesas) {
                        $this->executar(fn () => $mesas->transferir($this->vendaAberta(), $data['mesa']), $action);
                        Notification::make()->success()->title('A conta agora é da mesa '.$this->venda()->mesa)->send();
                    }),
                Action::make('juntar')
                    ->label('Juntar com outra mesa')
                    ->icon(Heroicon::OutlinedSquare2Stack)
                    ->color('gray')
                    ->modalWidth('sm')
                    ->modalDescription('Os itens e o que já foi pago desta mesa passam para a mesa escolhida.')
                    ->schema([
                        Select::make('destino')
                            ->label('Juntar na mesa')
                            ->options(fn (MesaService $mesas) => $mesas->abertas()->reject(fn (Venda $venda) => $venda->id === $this->conta)->mapWithKeys(fn (Venda $venda) => [$venda->id => 'Mesa '.$venda->mesa]))
                            ->required(),
                    ])
                    ->action(function (array $data, Action $action, MesaService $mesas) {
                        $destino = null;
                        $this->executar(function () use ($data, $mesas, &$destino) {
                            $destino = $mesas->juntar($this->vendaAberta(), Venda::findOrFail($data['destino']));
                        }, $action);

                        Notification::make()->success()->title('Juntada na mesa '.$destino->mesa)->send();
                        $this->redirect(static::urlDa($destino));
                    }),
                Action::make('cancelarConta')
                    ->label('Cancelar conta')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn () => auth()->user()->ehDono())
                    ->modalDescription('A conta sai do caixa e do fechamento do dia. O que já foi pago precisa ser devolvido.')
                    ->schema([
                        TextInput::make('motivo')
                            ->required()
                            ->maxLength(255),
                    ])
                    ->modalSubmitActionLabel('Cancelar conta')
                    ->action(function (array $data, Action $action, VendaService $vendas) {
                        $this->executar(fn () => $vendas->cancelar($this->vendaAberta(), $data['motivo']), $action);
                        Notification::make()->success()->title('Conta cancelada')->send();
                        $this->redirect(MesasPdv::getUrl(panel: 'pdv'));
                    }),
            ])
                ->label('Mesa')
                ->icon(Heroicon::OutlinedEllipsisVertical)
                ->color('gray')
                ->button(),
        ];
    }

    /** Erro de regra vira aviso (e, num modal, ele continua aberto). */
    private function executar(callable $operacao, ?Action $action = null): void
    {
        try {
            $operacao();
        } catch (VendaInvalida $erro) {
            Notification::make()->danger()->title($erro->getMessage())->send();
            $action?->halt();
        }
    }

    private function venda(): ?Venda
    {
        return $this->conta === null ? null : Venda::with(['itens.produto', 'itens.combo', 'pagamentos.meio'])->find($this->conta);
    }

    private function vendaAberta(): Venda
    {
        $venda = $this->venda();

        if ($venda?->status !== StatusVenda::Aberta) {
            throw VendaInvalida::mesaFechada();
        }

        return $venda;
    }

    /** O pedido novo não mexe nos pagamentos da conta. */
    protected function pedidoMudou(): void {}

    /** A parte que será recebida agora, pelo modo escolhido. */
    protected function valorAReceber(): ?BigDecimal
    {
        $conta = $this->venda();

        if ($conta === null || $conta->status !== StatusVenda::Aberta) {
            return null;
        }

        $restante = $conta->restante();

        $parte = match ($this->modo) {
            self::IGUAIS => BigDecimal::of(DivisaoConta::partesIguais((string) $restante, $this->pessoas)[0]),
            self::ITENS => BigDecimal::sum(BigDecimal::zero()->toScale(2), ...$conta->itens->whereIn('id', $this->selecionados)->pluck('valor')->map(fn ($v) => (string) $v)->all()),
            default => $restante,
        };

        return $parte->isPositive() ? $parte : null;
    }

    protected function getViewData(): array
    {
        $conta = $this->venda();
        $parte = $this->valorAReceber();

        return [
            'contaMesa' => $conta,
            'resumo' => $conta ? MesaService::resumo($conta) : null,
            'tempo' => $conta ? MesaService::tempoAberta($conta) : '',
            'parte' => $parte,
            'partes' => $conta && $this->modo === self::IGUAIS && $conta->restante()->isPositive()
                ? DivisaoConta::partesIguais((string) $conta->restante(), $this->pessoas)
                : [],
            ...$this->dadosDoPedido($this->resultadoDoPedido()),
            ...$this->dadosDoRecebimento($parte),
        ];
    }
}
