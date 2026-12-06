<?php

namespace App\Filament\Pages;

use App\Models\CompraItem;
use App\Models\LoteProducao;
use App\Services\ValidadeService;
use App\Support\Formato;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use LogicException;
use UnitEnum;

/**
 * Compras com validade que ainda têm saldo (o mais antigo sai primeiro) e lotes feitos na casa, com os avisos de vencimento.
 * Dono e colaborador: sem custos na tela.
 */
class Validades extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Estoque';

    protected static ?string $navigationLabel = 'Validades';

    protected static ?string $title = 'Validades';

    protected static ?string $slug = 'estoque/validades';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.validades';

    /** Atalho da Produção do dia: abre "Registrar produção" já com a ficha ("produto:ID"). */
    public static function urlRegistrar(string $item): string
    {
        return static::getUrl(['action' => 'registrarProducao', 'actionArguments' => ['item' => $item]]);
    }

    public static function getNavigationBadge(): ?string
    {
        $avisos = count(app(ValidadeService::class)->avisos());

        return $avisos > 0 ? (string) $avisos : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    protected function getHeaderActions(): array
    {
        return [$this->registrarProducaoAction()];
    }

    protected function getViewData(): array
    {
        $servico = app(ValidadeService::class);

        return [
            'linhas' => $servico->lotes(),
            'feitos' => $servico->feitos(),
            'diasAviso' => ValidadeService::diasAviso(),
        ];
    }

    public function registrarProducaoAction(): Action
    {
        return Action::make('registrarProducao')
            ->label('Registrar produção')
            ->icon(Heroicon::OutlinedPlus)
            ->modalHeading('Registrar produção')
            ->modalDescription('O que foi feito na casa e até quando vale. Depois dá para imprimir a etiqueta.')
            ->modalSubmitActionLabel('Registrar')
            ->fillForm(function (array $arguments) {
                $hoje = today()->toDateString();
                $item = $arguments['item'] ?? null;

                return [
                    'item' => $item,
                    'feito_em' => $hoje,
                    'validade' => ValidadeService::validadePadrao(ValidadeService::ficha($item), $hoje),
                ];
            })
            ->schema([
                Select::make('item')
                    ->label('O que foi feito')
                    ->options(fn () => ValidadeService::opcoesProducao())
                    ->searchable()
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn (Get $get, Set $set, ?string $state) => $set('validade', ValidadeService::validadePadrao(ValidadeService::ficha($state), $get('feito_em')) ?? $get('validade')))
                    ->helperText('Entre parênteses, o prazo da ficha. Sem prazo, informe a validade.'),
                TextInput::make('quantidade')
                    ->label('Quantidade')
                    ->helperText('Opcional, só para informação (ex.: 12 fatias).')
                    ->numeric()
                    ->rules(['nullable', 'gt:0'])
                    ->suffix(fn (Get $get) => ($ficha = ValidadeService::ficha($get('item'))) ? ValidadeService::unidade($ficha) : null),
                DatePicker::make('feito_em')
                    ->label('Feito em')
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn (Get $get, Set $set, ?string $state) => $set('validade', ValidadeService::validadePadrao(ValidadeService::ficha($get('item')), $state) ?? $get('validade'))),
                DatePicker::make('validade')
                    ->label('Validade')
                    ->required()
                    ->afterOrEqual('feito_em')
                    ->validationMessages(['after_or_equal' => 'A validade não pode ser antes do dia em que foi feito.']),
                TextInput::make('observacao')
                    ->label('Observação')
                    ->placeholder('ex.: congelado, sem lactose')
                    ->maxLength(120),
            ])
            ->action(function (array $data) {
                try {
                    $lote = app(ValidadeService::class)->registrar($data['item'], $data['quantidade'] ?? null, $data['feito_em'], $data['validade'], $data['observacao'] ?? null);
                } catch (LogicException $erro) {
                    Notification::make()->danger()->title($erro->getMessage())->send();

                    return;
                }

                Notification::make()->success()
                    ->title("Registrado: {$lote->nome}, validade ".$lote->validade->format('d/m/Y'))
                    ->actions([
                        Action::make('etiqueta')
                            ->label('Imprimir etiqueta')
                            ->button()
                            ->url(route('etiqueta', ['lote' => $lote, 'auto' => 1]), shouldOpenInNewTab: true),
                    ])
                    ->send();
            });
    }

    public function acabouAction(): Action
    {
        return Action::make('acabou')
            ->label('Já acabou')
            ->icon(Heroicon::OutlinedCheck)
            ->color('gray')
            ->size('sm')
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments) => 'Já acabou: '.$this->nome($arguments))
            ->modalDescription('Sai da lista e dos avisos. O estoque não muda (use quando o que sobrou já foi usado).')
            ->modalSubmitActionLabel('Já acabou')
            ->action(function (array $arguments) {
                app(ValidadeService::class)->encerrar($this->item($arguments));

                Notification::make()->success()->title('Saiu da lista')->send();
            });
    }

    public function descartarAction(): Action
    {
        return Action::make('descartar')
            ->label('Descartar')
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->size('sm')
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments) => 'Descartar: '.$this->nome($arguments))
            ->modalDescription('Lança uma saída avulsa (perda / vencimento) do que resta desta compra e tira da lista. Entra no estoque e no CMV real.')
            ->modalSubmitActionLabel('Descartar')
            ->action(function (array $arguments) {
                $item = $this->item($arguments);

                try {
                    $quantidade = app(ValidadeService::class)->descartar($item);
                } catch (LogicException $erro) {
                    Notification::make()->danger()->title($erro->getMessage())->send();

                    return;
                }

                Notification::make()->success()
                    ->title('Descartado: '.Formato::quantidade($quantidade).' '.$item->insumo->unidade_base->value.' de '.$item->insumo->nome)
                    ->send();
            });
    }

    public function acabouLoteAction(): Action
    {
        return Action::make('acabouLote')
            ->label('Acabou')
            ->icon(Heroicon::OutlinedCheck)
            ->color('gray')
            ->size('sm')
            ->action(function (array $arguments) {
                app(ValidadeService::class)->encerrarLote($this->lote($arguments));

                Notification::make()->success()->title('Saiu da lista')->send();
            });
    }

    public function descartadoLoteAction(): Action
    {
        return Action::make('descartadoLote')
            ->label('Descartado')
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->size('sm')
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments) => 'Descartado: '.LoteProducao::find($arguments['lote'] ?? null)?->nome)
            ->modalDescription('Sai da lista. A perda do produto continua sendo lançada no fechamento do dia, na sobra com destino descarte.')
            ->modalSubmitActionLabel('Descartado')
            ->action(function (array $arguments) {
                app(ValidadeService::class)->encerrarLote($this->lote($arguments), descartado: true);

                Notification::make()->success()->title('Marcado como descartado')->send();
            });
    }

    private function item(array $arguments): CompraItem
    {
        return CompraItem::query()->with('insumo')->findOrFail($arguments['item'] ?? null);
    }

    private function nome(array $arguments): string
    {
        return CompraItem::query()->with('insumo')->find($arguments['item'] ?? null)?->insumo->nome ?? '';
    }

    private function lote(array $arguments): LoteProducao
    {
        return LoteProducao::query()->whereNull('encerrado_em')->findOrFail($arguments['lote'] ?? null);
    }
}
