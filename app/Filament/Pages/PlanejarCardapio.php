<?php

namespace App\Filament\Pages;

use App\Domain\Custos\CalculoInvalido;
use App\Filament\Support\SoDono;
use App\Models\Produto;
use App\Services\PlanejamentoCardapioService;
use App\Support\Formato;
use BackedEnum;
use Brick\Math\Exception\MathException;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use LogicException;

/**
 * Rascunho do próximo cardápio: seções, produtos e preços planejados, com CMV e margem ao vivo.
 * Nada muda nos produtos até "Aplicar no cardápio".
 */
class PlanejarCardapio extends Page
{
    use SoDono;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static ?string $navigationLabel = 'Planejar cardápio';

    protected static ?string $title = 'Planejar cardápio';

    protected static ?string $slug = 'cardapio/planejar';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.planejar-cardapio';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(['secoes' => app(PlanejamentoCardapioService::class)->estado()]);
    }

    public function form(Schema $schema): Schema
    {
        $produtos = Produto::query()->orderBy('nome')->get();

        return $schema
            ->statePath('data')
            ->components([
                Repeater::make('secoes')
                    ->hiddenLabel()
                    ->live()
                    ->reorderableWithButtons()
                    ->collapsible()
                    ->itemLabel(fn (array $state) => $state['nome'] ?? null)
                    ->addActionLabel('Adicionar seção')
                    ->schema([
                        TextInput::make('nome')
                            ->label('Seção')
                            ->placeholder('Bebidas quentes')
                            ->required()
                            ->live(onBlur: true),
                        Repeater::make('itens')
                            ->label('Produtos')
                            ->live()
                            ->reorderableWithButtons()
                            ->addActionLabel('Adicionar produto')
                            ->columns(3)
                            ->schema([
                                Select::make('produto_id')
                                    ->label('Produto')
                                    ->options($produtos->mapWithKeys(fn (Produto $produto) => [$produto->id => $produto->nome.($produto->ativo ? '' : ' (inativo)')]))
                                    ->searchable()
                                    ->required()
                                    ->live()
                                    ->columnSpan(2),
                                TextInput::make('preco_planejado')
                                    ->label('Preço planejado')
                                    ->prefix('R$')
                                    ->numeric()
                                    ->minValue(0)
                                    ->placeholder(fn (Get $get) => ($preco = $produtos->firstWhere('id', $get('produto_id'))?->preco_venda) ? Formato::numero($preco).' (atual)' : null)
                                    ->helperText('Em branco = mantém o preço atual.')
                                    ->live(onBlur: true),
                            ]),
                    ]),
            ]);
    }

    public function salvar(): void
    {
        $this->form->validate();

        try {
            app(PlanejamentoCardapioService::class)->salvar($this->data['secoes'] ?? []);
        } catch (CalculoInvalido $erro) {
            Notification::make()->danger()->title($erro->getMessage())->send();

            return;
        }

        Notification::make()->success()->title('Rascunho salvo')->send();
    }

    protected function getHeaderActions(): array
    {
        $servico = app(PlanejamentoCardapioService::class);

        return [
            Action::make('copiarAtual')
                ->label('Começar do cardápio atual')
                ->icon(Heroicon::OutlinedDocumentDuplicate)
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription('Substitui o rascunho pelos produtos ativos de hoje, agrupados pela categoria.')
                ->action(function () use ($servico) {
                    $servico->copiarAtual();
                    $this->mount();
                    Notification::make()->success()->title('Rascunho criado a partir do cardápio atual')->send();
                }),
            Action::make('imprimir')
                ->label('Imprimir')
                ->icon(Heroicon::OutlinedPrinter)
                ->color('gray')
                ->url(ImprimirCardapio::getUrl()),
            Action::make('aplicar')
                ->label('Aplicar no cardápio')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->requiresConfirmation()
                ->modalHeading('Aplicar o rascunho nos produtos?')
                ->modalDescription(fn () => $this->descricaoAplicar())
                ->modalSubmitActionLabel('Aplicar')
                ->action(function () use ($servico) {
                    $this->form->validate();

                    try {
                        $servico->salvar($this->data['secoes'] ?? []);
                        $feito = $servico->aplicar();
                    } catch (CalculoInvalido|LogicException $erro) {
                        Notification::make()->danger()->title($erro->getMessage())->send();

                        return;
                    }

                    $this->mount();
                    Notification::make()->success()
                        ->title('Cardápio aplicado')
                        ->body("{$feito['precos']} preço(s) alterado(s), {$feito['ativados']} produto(s) ativado(s), {$feito['desativados']} desativado(s).")
                        ->send();
                }),
        ];
    }

    private function descricaoAplicar(): string
    {
        try {
            $resultado = app(PlanejamentoCardapioService::class)->calcular($this->data['secoes'] ?? []);
        } catch (CalculoInvalido|MathException $erro) {
            return 'Corrija o rascunho antes: '.$erro->getMessage();
        }

        return count($resultado->precosAlterados()).' preço(s) alterado(s), '
            .count($resultado->entram()).' produto(s) ativado(s), '
            .count($resultado->saem).' desativado(s) (fora do rascunho). '
            .'A categoria dos produtos não muda. O rascunho é salvo antes.';
    }

    protected function getViewData(): array
    {
        try {
            return ['resultado' => app(PlanejamentoCardapioService::class)->calcular($this->data['secoes'] ?? []), 'erro' => null];
        } catch (CalculoInvalido|MathException $erro) {
            return ['resultado' => null, 'erro' => $erro instanceof CalculoInvalido ? $erro->getMessage() : 'Preço inválido.'];
        }
    }
}
