<?php

namespace App\Filament\Pages;

use App\Domain\Custos\CalculoInvalido;
use App\Filament\Resources\Produtos\ProdutoResource;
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
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use LogicException;

/**
 * Rascunho do próximo cardápio: seções, produtos e ideias (sem ficha), preços planejados e mix estimado, com CMV e margem ao vivo.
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
                            ->label('Produtos e ideias')
                            ->live()
                            ->reorderableWithButtons()
                            ->addActionLabel('Adicionar item')
                            ->extraItemActions([$this->acaoCriarFicha()])
                            ->columns(['default' => 1, 'md' => 4])
                            ->schema([
                                ToggleButtons::make('tipo')
                                    ->hiddenLabel()
                                    ->options([PlanejamentoCardapioService::PRODUTO => 'Produto', PlanejamentoCardapioService::IDEIA => 'Ideia (sem ficha)'])
                                    ->default(PlanejamentoCardapioService::PRODUTO)
                                    ->inline()
                                    ->grouped()
                                    ->live()
                                    ->columnSpanFull(),
                                Select::make('produto_id')
                                    ->label('Produto')
                                    ->options(fn () => Produto::query()->orderBy('nome')->get()->mapWithKeys(fn (Produto $produto) => [$produto->id => $produto->nome.($produto->ativo ? '' : ' (inativo)')]))
                                    ->searchable()
                                    ->required()
                                    ->live()
                                    ->visible(fn (Get $get) => ! self::ideia($get))
                                    ->columnSpan(2),
                                TextInput::make('nome_ideia')
                                    ->label('Ideia')
                                    ->placeholder('Torta de limão')
                                    ->required()
                                    ->live(onBlur: true)
                                    ->visible(fn (Get $get) => self::ideia($get)),
                                TextInput::make('custo_estimado')
                                    ->label('Custo estimado')
                                    ->prefix('R$')
                                    ->numeric()
                                    ->minValue(0)
                                    ->helperText('Por unidade. Em branco = a definir.')
                                    ->live(onBlur: true)
                                    ->visible(fn (Get $get) => self::ideia($get)),
                                TextInput::make('preco_planejado')
                                    ->label('Preço planejado')
                                    ->prefix('R$')
                                    ->numeric()
                                    ->minValue(0)
                                    ->placeholder(fn (Get $get) => ! self::ideia($get) && ($preco = Produto::find($get('produto_id'))?->preco_venda) ? Formato::numero($preco).' (atual)' : null)
                                    ->helperText(fn (Get $get) => self::ideia($get) ? null : 'Em branco = mantém o preço atual.')
                                    ->live(onBlur: true),
                                TextInput::make('quantidade_dia')
                                    ->label('Vendas por dia')
                                    ->numeric()
                                    ->minValue(0)
                                    ->helperText('Estimativa para o mix (opcional).')
                                    ->live(onBlur: true),
                            ]),
                    ]),
            ]);
    }

    private static function ideia(Get $get): bool
    {
        return $get('tipo') === PlanejamentoCardapioService::IDEIA;
    }

    /** "Criar ficha": a ideia vira produto inativo e o rascunho passa a apontar para ele (salvo na hora). */
    private function acaoCriarFicha(): Action
    {
        return Action::make('criarFicha')
            ->label('Criar ficha')
            ->tooltip('Criar ficha')
            ->icon(Heroicon::OutlinedDocumentPlus)
            ->color('success')
            ->visible(fn (array $arguments, Repeater $component) => ($component->getState()[$arguments['item']]['tipo'] ?? null) === PlanejamentoCardapioService::IDEIA)
            ->requiresConfirmation()
            ->modalHeading('Criar a ficha desta ideia?')
            ->modalDescription('Cria um produto inativo com este nome e preço, para você montar a ficha. No rascunho, a ideia passa a ser o produto.')
            ->modalSubmitActionLabel('Criar ficha')
            ->action(function (array $arguments, Repeater $component) {
                $servico = app(PlanejamentoCardapioService::class);
                $itens = $component->getState();
                $secao = data_get($this, Str::beforeLast($component->getStatePath(), '.itens').'.nome');

                try {
                    $itens[$arguments['item']] = $servico->criarFicha($itens[$arguments['item']], (string) $secao);
                    $component->state($itens);
                    $servico->salvar($this->data['secoes'] ?? []);
                } catch (CalculoInvalido|LogicException $erro) {
                    Notification::make()->danger()->title($erro->getMessage())->send();

                    return;
                }

                $produto = Produto::find($itens[$arguments['item']]['produto_id']);

                Notification::make()->success()
                    ->title("Ficha \"{$produto->nome}\" criada")
                    ->body('O produto está inativo: monte os componentes; ele entra no cardápio ao aplicar o rascunho.')
                    ->actions([Action::make('abrir')->label('Montar a ficha')->url(ProdutoResource::getUrl('edit', ['record' => $produto]))])
                    ->send();
            });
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
            .($resultado->ideias() ? count($resultado->ideias()).' ideia(s) não entram no cardápio: crie a ficha delas. ' : '')
            .'A categoria dos produtos não muda. O rascunho é salvo antes.';
    }

    protected function getViewData(): array
    {
        try {
            $servico = app(PlanejamentoCardapioService::class);
            $resultado = $servico->calcular($this->data['secoes'] ?? []);

            return [
                'resultado' => $resultado,
                'projecao' => $servico->projecao($resultado),
                'mesReferencia' => $servico->mesDeReferencia(),
                'erro' => null,
            ];
        } catch (CalculoInvalido|MathException $erro) {
            return ['resultado' => null, 'projecao' => null, 'mesReferencia' => null, 'erro' => $erro instanceof CalculoInvalido ? $erro->getMessage() : 'Preço inválido.'];
        }
    }
}
