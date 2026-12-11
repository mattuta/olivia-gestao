<?php

namespace App\Filament\Pages;

use App\Domain\Equipe\TipoLancamento;
use App\Filament\Support\SoDono;
use App\Models\Colaborador;
use App\Models\ColaboradorLancamento;
use App\Models\ColaboradorPagamento;
use App\Models\Configuracao;
use App\Services\EquipeService;
use App\Support\Formato;
use BackedEnum;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use LogicException;
use UnitEnum;

/**
 * Pagamento da equipe no mês (fase 21c): calculado pela escala conferida e pela remuneração vigente,
 * com extras e descontos; fechar grava uma cópia e trava o mês da pessoa.
 */
class PagamentosEquipe extends Page
{
    use SoDono;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWallet;

    protected static string|UnitEnum|null $navigationGroup = 'Equipe';

    protected static ?string $title = 'Pagamento da equipe';

    protected static ?string $navigationLabel = 'Pagamentos';

    protected static ?string $slug = 'equipe/pagamentos';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.pagamentos-equipe';

    public const MEIOS = ['Pix', 'Dinheiro', 'Transferência'];

    #[Url]
    public ?string $mes = null;

    public function mount(): void
    {
        $this->mes ??= today()->format('Y-m');
    }

    public function competencia(): string
    {
        return preg_match('/^\d{4}-\d{2}$/', (string) $this->mes) ? $this->mes : today()->format('Y-m');
    }

    public function lancarAction(): Action
    {
        return Action::make('lancar')
            ->label('Lançar')
            ->icon(Heroicon::OutlinedPlusCircle)
            ->color('gray')
            ->size('sm')
            ->modalHeading(fn (array $arguments) => 'Extra ou desconto — '.Colaborador::find($arguments['colaborador'] ?? null)?->nomeCurto())
            ->fillForm(fn () => [
                'tipo' => TipoLancamento::Desconto->value,
                'data' => $this->competencia() === today()->format('Y-m') ? today()->toDateString() : EquipeService::limitesMes($this->competencia())[1],
            ])
            ->schema([
                Select::make('tipo')
                    ->options(collect(TipoLancamento::cases())->mapWithKeys(fn (TipoLancamento $t) => [$t->value => $t->rotulo()]))
                    ->selectablePlaceholder(false)
                    ->required(),
                TextInput::make('descricao')
                    ->label('Descrição')
                    ->placeholder('ex.: adiantamento, vale, bônus, transporte')
                    ->datalist(['Adiantamento', 'Vale', 'Bônus', 'Ajuda de transporte', 'Consumo'])
                    ->required()
                    ->maxLength(255),
                TextInput::make('valor')->numeric()->prefix('R$')->required()->rules(['gt:0']),
                DatePicker::make('data')
                    ->required()
                    ->helperText('Entra no pagamento do mês desta data.'),
            ])
            ->action(function (array $data, array $arguments) {
                try {
                    ColaboradorLancamento::query()->create([...$data, 'colaborador_id' => $arguments['colaborador']]);
                } catch (LogicException $erro) {
                    Notification::make()->danger()->title($erro->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title('Lançado')->send();
            });
    }

    public function excluirLancamentoAction(): Action
    {
        return Action::make('excluirLancamento')
            ->label('Excluir')
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->size('sm')
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments) => 'Excluir “'.ColaboradorLancamento::find($arguments['lancamento'] ?? null)?->descricao.'”?')
            ->action(function (array $arguments) {
                try {
                    ColaboradorLancamento::findOrFail($arguments['lancamento'])->delete();
                } catch (LogicException $erro) {
                    Notification::make()->danger()->title($erro->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title('Lançamento excluído')->send();
            });
    }

    public function fecharAction(): Action
    {
        return Action::make('fechar')
            ->label('Fechar e pagar')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->size('sm')
            ->modalHeading(fn (array $arguments) => 'Pagamento de '.$this->rotuloMes().' — '.Colaborador::find($arguments['colaborador'] ?? null)?->nomeCurto())
            ->modalDescription(fn (array $arguments) => ($c = Colaborador::find($arguments['colaborador'] ?? null))
                ? 'Total: '.Formato::moeda(app(EquipeService::class)->calcular($c, $this->competencia())->total).'. Depois de fechado, a escala e os lançamentos do mês desta pessoa ficam travados (reabra para mudar).'
                : null)
            ->fillForm(['data_pagamento' => today()->toDateString(), 'meio' => 'Pix'])
            ->schema([
                DatePicker::make('data_pagamento')->label('Pago em')->required(),
                TextInput::make('meio')->label('Meio')->datalist(self::MEIOS)->maxLength(40),
                Textarea::make('observacoes')->label('Observações')->rows(2),
            ])
            ->action(function (array $data, array $arguments) {
                try {
                    app(EquipeService::class)->fechar(Colaborador::findOrFail($arguments['colaborador']), $this->competencia(), $data['data_pagamento'], $data['meio'] ?? null, $data['observacoes'] ?? null);
                } catch (LogicException $erro) {
                    Notification::make()->danger()->title($erro->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title('Pagamento fechado')->send();
            });
    }

    public function reabrirAction(): Action
    {
        return Action::make('reabrir')
            ->label('Reabrir')
            ->icon(Heroicon::OutlinedLockOpen)
            ->color('gray')
            ->size('sm')
            ->requiresConfirmation()
            ->modalDescription('Apaga o pagamento fechado (fica no registro de ações) e destrava a escala e os lançamentos do mês desta pessoa.')
            ->action(function (array $arguments) {
                ColaboradorPagamento::findOrFail($arguments['pagamento'])->delete();

                Notification::make()->success()->title('Pagamento reaberto')->send();
            });
    }

    /** "Dezembro/2026" */
    public function rotuloMes(): string
    {
        return Formato::mes(CarbonImmutable::parse($this->competencia().'-01'));
    }

    protected function getViewData(): array
    {
        $competencia = $this->competencia();
        $servico = app(EquipeService::class);
        $nasMetas = Configuracao::equipeNasMetas();

        $linhas = $servico->colaboradoresDoMes($competencia)->map(fn (Colaborador $c) => [
            'colaborador' => $c,
            'pagamento' => $c->pagamentos->first(),
            'calculo' => $servico->calcular($c, $competencia),
            'previsto' => $nasMetas ? $servico->previstoNoMes($c->load('remuneracoes'), $competencia) : null,
        ]);

        return [
            'linhas' => $linhas,
            'total' => $linhas->reduce(fn (BigDecimal $soma, array $l) => $soma->plus($l['pagamento']?->total ?? $l['calculo']->total), BigDecimal::zero()),
            'lancamentos' => ColaboradorLancamento::query()->with('colaborador')
                ->whereBetween('data', EquipeService::limitesMes($competencia))
                ->orderBy('data')->orderBy('id')->get(),
            'nasMetas' => $nasMetas,
            'pagos' => $linhas->filter(fn (array $l) => $l['pagamento'] !== null)->pluck('colaborador.id')->all(),
        ];
    }
}
