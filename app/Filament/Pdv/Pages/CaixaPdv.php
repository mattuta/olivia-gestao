<?php

namespace App\Filament\Pdv\Pages;

use App\Domain\Vendas\StatusVenda;
use App\Domain\Vendas\VendaInvalida;
use App\Filament\Support\SoComPdv;
use App\Models\Caixa;
use App\Models\CaixaMovimento;
use App\Models\Venda;
use App\Models\VendaPagamento;
use App\Services\CaixaService;
use App\Services\FechamentoPdvService;
use App\Services\VendaService;
use App\Support\Formato;
use BackedEnum;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

/**
 * Caixa do PDV: abrir com fundo de troco, sangria e suprimento, fechar contando o dinheiro da gaveta.
 */
class CaixaPdv extends Page
{
    use SoComPdv;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $navigationLabel = 'Caixa';

    protected static ?string $title = 'Caixa';

    protected static ?string $slug = 'caixa';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.caixa-pdv';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('abrir')
                ->label('Abrir caixa')
                ->icon(Heroicon::OutlinedLockOpen)
                ->visible(fn () => Caixa::aberto() === null)
                ->fillForm(fn (CaixaService $caixas) => ['fundo_troco' => $caixas->fundoSugerido()])
                ->schema([
                    TextInput::make('fundo_troco')
                        ->label('Fundo de troco')
                        ->helperText('Dinheiro que já está na gaveta ao abrir.')
                        ->prefix('R$')
                        ->numeric()
                        ->required()
                        ->rules(['gte:0']),
                    Textarea::make('observacoes')
                        ->label('Observações'),
                ])
                ->action(function (array $data, Action $action, CaixaService $caixas) {
                    $this->executar($action, fn () => $caixas->abrir((string) $data['fundo_troco'], $data['observacoes'] ?? null));
                    Notification::make()->success()->title('Caixa aberto')->send();
                }),
            $this->acaoMovimento(CaixaMovimento::SUPRIMENTO, Heroicon::OutlinedPlusCircle, 'Dinheiro colocado na gaveta (ex.: mais troco).'),
            $this->acaoMovimento(CaixaMovimento::SANGRIA, Heroicon::OutlinedMinusCircle, 'Dinheiro tirado da gaveta (ex.: depósito, pagamento de fornecedor).'),
            Action::make('fechar')
                ->label('Fechar caixa')
                ->icon(Heroicon::OutlinedLockClosed)
                ->color('danger')
                ->visible(fn () => Caixa::aberto() !== null)
                ->modalDescription('Conte o dinheiro da gaveta (com o fundo de troco).')
                ->schema([
                    TextInput::make('dinheiro_contado')
                        ->label('Dinheiro contado na gaveta')
                        ->prefix('R$')
                        ->numeric()
                        ->required()
                        ->rules(['gte:0'])
                        ->live(debounce: 400),
                    Text::make(fn (Get $get) => $this->previaFechamento($get('dinheiro_contado'))),
                    Textarea::make('observacoes')
                        ->label('Observações'),
                ])
                ->modalSubmitActionLabel('Fechar caixa')
                ->action(function (array $data, Action $action, CaixaService $caixas) {
                    $caixa = null;
                    $this->executar($action, function () use (&$caixa, $caixas, $data) {
                        $caixa = $caixas->fechar(self::caixaAberto(), (string) $data['dinheiro_contado'], $data['observacoes'] ?? null);
                    });

                    $diferenca = $caixa->conferencia()->diferenca;
                    ['fechamento' => $fechamento, 'pendente' => $pendente] = app(FechamentoPdvService::class)->aoFecharCaixa($caixa);

                    Notification::make()->success()
                        ->title('Caixa fechado')
                        ->body('Diferença: '.self::textoDiferenca($diferenca).'. '.($pendente
                            ? 'Já havia fechamento lançado neste dia: confira a diferença e decida abaixo.'
                            : 'Fechamento do dia lançado: '.Formato::moeda($fechamento->faturamento_total).'.'))
                        ->send();
                }),
        ];
    }

    /** Fechamento do dia já existia: substitui pelo que o PDV vendeu (sobras, horas e observações ficam). */
    public function atualizarFechamentoAction(): Action
    {
        return Action::make('atualizarFechamento')
            ->label('Atualizar com o PDV')
            ->color('warning')
            ->modalHeading(fn (array $arguments) => 'Atualizar o fechamento de '.CarbonImmutable::parse($arguments['data'])->format('d/m/Y'))
            ->modalDescription('Pagamentos, vendas por produto, faturamento e atendimentos passam a ser os do PDV. Sobras, horas abertas e observações ficam como estão.')
            ->modalContent(fn (array $arguments, FechamentoPdvService $fechamentos) => view('filament.partials.diferencas-fechamento', [
                'diferencas' => $fechamentos->diferencas($arguments['data']),
            ]))
            ->modalSubmitActionLabel('Atualizar fechamento')
            ->action(function (array $arguments, FechamentoPdvService $fechamentos) {
                $fechamento = $fechamentos->aplicar($arguments['data']);
                Notification::make()->success()->title('Fechamento atualizado: '.Formato::moeda($fechamento->faturamento_total))->send();
            });
    }

    public function manterFechamentoAction(): Action
    {
        return Action::make('manterFechamento')
            ->label('Manter o fechamento atual')
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading('Manter o fechamento como está?')
            ->modalDescription('As vendas do PDV deste dia continuam guardadas, mas não entram no fechamento.')
            ->action(function (array $arguments, FechamentoPdvService $fechamentos) {
                $fechamentos->manter($arguments['data']);
                Notification::make()->success()->title('Fechamento mantido')->send();
            });
    }

    /** Corrigir o dinheiro contado de um caixa já fechado: só o dono, com justificativa. */
    public function corrigirContagemAction(): Action
    {
        return Action::make('corrigirContagem')
            ->label('Corrigir contagem')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->size('sm')
            ->link()
            ->visible(fn () => auth()->user()->ehDono())
            ->modalHeading(fn (array $arguments) => 'Corrigir a contagem do caixa de '.Caixa::find($arguments['caixa'] ?? null)?->aberto_em->format('d/m/Y H:i'))
            ->modalDescription('Muda só a conferência da gaveta: vendas e fechamento do dia ficam como estão. A correção fica nas observações do caixa e no registro de ações.')
            ->fillForm(fn (array $arguments) => ['dinheiro_contado' => (string) Caixa::find($arguments['caixa'] ?? null)?->dinheiro_contado])
            ->schema(fn (array $arguments) => [
                TextInput::make('dinheiro_contado')
                    ->label('Dinheiro contado na gaveta')
                    ->prefix('R$')
                    ->numeric()
                    ->required()
                    ->rules(['gte:0'])
                    ->live(debounce: 400),
                Text::make(fn (Get $get) => $this->previaCorrecao((int) ($arguments['caixa'] ?? 0), $get('dinheiro_contado'))),
                Textarea::make('justificativa')
                    ->label('Justificativa')
                    ->placeholder('ex.: o fundo de troco ficou de fora da contagem')
                    ->required()
                    ->maxLength(255),
            ])
            ->modalSubmitActionLabel('Corrigir')
            ->action(function (array $data, array $arguments, Action $action, CaixaService $caixas) {
                $caixa = null;
                $this->executar($action, function () use (&$caixa, $caixas, $data, $arguments) {
                    $caixa = $caixas->corrigirContagem(Caixa::findOrFail($arguments['caixa']), (string) $data['dinheiro_contado'], (string) $data['justificativa']);
                });

                Notification::make()->success()
                    ->title('Contagem corrigida')
                    ->body('Diferença: '.self::textoDiferenca($caixa->conferencia()->diferenca).'.')
                    ->send();
            });
    }

    /** Cancelar venda do caixa aberto: só o dono, com motivo. */
    public function cancelarAction(): Action
    {
        return Action::make('cancelar')
            ->label('Cancelar')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->size('sm')
            ->link()
            ->visible(fn () => auth()->user()->ehDono())
            ->modalHeading(fn (array $arguments) => 'Cancelar a venda nº '.Venda::find($arguments['venda'] ?? null)?->numero)
            ->modalDescription('A venda sai do caixa e do fechamento do dia. Fica no registro de ações.')
            ->schema([
                TextInput::make('motivo')
                    ->required()
                    ->maxLength(255),
            ])
            ->modalSubmitActionLabel('Cancelar venda')
            ->action(function (array $data, array $arguments, Action $action, VendaService $vendas) {
                $this->executar($action, fn () => $vendas->cancelar(Venda::findOrFail($arguments['venda']), $data['motivo']));
                Notification::make()->success()->title('Venda cancelada')->send();
            });
    }

    private function acaoMovimento(string $tipo, Heroicon $icone, string $ajuda): Action
    {
        return Action::make($tipo)
            ->label(CaixaMovimento::TIPOS[$tipo])
            ->icon($icone)
            ->color('gray')
            ->visible(fn () => Caixa::aberto() !== null)
            ->schema([
                TextInput::make('valor')
                    ->prefix('R$')
                    ->numeric()
                    ->required()
                    ->rules(['gt:0'])
                    ->helperText($ajuda),
                TextInput::make('motivo'),
            ])
            ->action(function (array $data, Action $action, CaixaService $caixas) use ($tipo) {
                $this->executar($action, fn () => $caixas->movimentar(self::caixaAberto(), $tipo, (string) $data['valor'], $data['motivo'] ?? null));
                Notification::make()->success()->title(CaixaMovimento::TIPOS[$tipo].' lançada: '.Formato::moeda($data['valor']))->send();
            });
    }

    /** O caixa aberto, ou erro de regra se outro aparelho já o fechou. */
    private static function caixaAberto(): Caixa
    {
        return Caixa::aberto() ?? throw VendaInvalida::semCaixaAberto();
    }

    /** Erro de regra vira aviso e o modal continua aberto. */
    private function executar(Action $action, callable $operacao): void
    {
        try {
            $operacao();
        } catch (VendaInvalida $erro) {
            Notification::make()->danger()->title($erro->getMessage())->send();
            $action->halt();
        }
    }

    private function previaFechamento(mixed $contado): string
    {
        $caixa = Caixa::aberto();

        if ($caixa === null) {
            return '';
        }

        $valido = is_numeric($contado) && BigDecimal::of((string) $contado)->isGreaterThanOrEqualTo(0);
        $conferencia = $caixa->conferencia($valido ? (string) $contado : null);

        return 'Esperado na gaveta: '.Formato::moeda($conferencia->esperado)
            .($conferencia->diferenca !== null ? ' · Diferença: '.self::textoDiferenca($conferencia->diferenca) : '');
    }

    private function previaCorrecao(int $caixaId, mixed $contado): string
    {
        $caixa = Caixa::find($caixaId);

        if ($caixa === null) {
            return '';
        }

        $valido = is_numeric($contado) && BigDecimal::of((string) $contado)->isGreaterThanOrEqualTo(0);
        $conferencia = $caixa->conferencia($valido ? (string) $contado : null);

        return 'Esperado na gaveta: '.Formato::moeda($conferencia->esperado)
            .($conferencia->diferenca !== null ? ' · Diferença: '.self::textoDiferenca($conferencia->diferenca) : '');
    }

    public static function textoDiferenca(?BigDecimal $diferenca): string
    {
        return match (true) {
            $diferenca === null => '—',
            $diferenca->isZero() => 'confere',
            $diferenca->isPositive() => 'sobra de '.Formato::moeda($diferenca),
            default => 'falta de '.Formato::moeda($diferenca->abs()),
        };
    }

    protected function getViewData(): array
    {
        $caixa = Caixa::aberto();

        return [
            'caixa' => $caixa,
            'conferencia' => $caixa?->conferencia(),
            'resumo' => $caixa ? self::resumoVendas($caixa) : null,
            'movimentos' => $caixa?->movimentos()->with('usuario')->latest()->get() ?? collect(),
            'pendentes' => app(FechamentoPdvService::class)->pendentes(),
            'vendas' => $caixa?->vendas()->with(['itens.produto', 'itens.combo', 'pagamentos.meio', 'usuario'])->latest('id')->get() ?? collect(),
            'anteriores' => Caixa::query()->whereNotNull('fechado_em')->with(['abertoPor', 'fechadoPor'])->latest('aberto_em')->limit(10)->get(),
        ];
    }

    /** @return array{quantidade: int, total: BigDecimal, porMeio: array<string, BigDecimal>} */
    public static function resumoVendas(Caixa $caixa): array
    {
        $pagas = $caixa->vendas()->where('status', StatusVenda::Paga);
        $porMeio = [];

        $pagamentos = VendaPagamento::query()
            ->with('meio')
            ->whereHas('venda', fn (Builder $venda) => $venda->where('caixa_id', $caixa->id)->where('status', StatusVenda::Paga))
            ->get();

        foreach ($pagamentos as $pagamento) {
            $nome = $pagamento->meio->nome;
            $porMeio[$nome] = ($porMeio[$nome] ?? BigDecimal::zero())->plus($pagamento->valor);
        }

        ksort($porMeio);

        return [
            'quantidade' => (clone $pagas)->count(),
            'total' => BigDecimal::sum(BigDecimal::zero(), ...array_map('strval', (clone $pagas)->pluck('total')->all())),
            'porMeio' => $porMeio,
        ];
    }
}
