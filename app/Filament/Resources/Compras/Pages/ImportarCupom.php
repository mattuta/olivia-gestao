<?php

namespace App\Filament\Resources\Compras\Pages;

use App\Domain\Compras\ChaveAcesso;
use App\Domain\Compras\CupomInvalido;
use App\Domain\Compras\SugestorInsumoCupom;
use App\Domain\Custos\Unidade;
use App\Filament\Resources\Compras\CompraResource;
use App\Filament\Resources\Compras\Schemas\CompraForm;
use App\Models\CategoriaInsumo;
use App\Services\ImportacaoCupomService;
use App\Support\Formato;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

/**
 * Importa uma compra do cupom fiscal (NFC-e) em três etapas: o link do QR code (confere a chave),
 * a página do cupom colada (a SEFAZ-DF exige captcha, então quem abre e copia é a pessoa)
 * e a revisão dos itens com o de-para sugerido. Ao registrar, o de-para fica gravado para o próximo cupom.
 */
class ImportarCupom extends Page
{
    use AvisaAltaDeCusto;

    protected static string $resource = CompraResource::class;

    protected static ?string $title = 'Importar cupom fiscal';

    /** `link` → `pagina` → `revisao` */
    public string $etapa = 'link';

    /** @var array<string, mixed> */
    public ?array $leitura = [];

    /** @var array<string, mixed> */
    public ?array $pagina = [];

    /** @var array<string, mixed> */
    public ?array $data = [];

    /** Chave do QR code (etapa do link); null = página colada sem o link. */
    public ?string $chaveLink = null;

    /** Onde abrir o cupom no navegador. */
    public ?string $enderecoSefaz = null;

    /** Chave do cupom lido (etapa da revisão). */
    public ?string $chave = null;

    public string $emitente = '';

    public string $valorAPagar = '0';

    public function mount(): void
    {
        $this->leituraForm->fill();
        $this->paginaForm->fill();
    }

    public function leituraForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('leitura')
            ->components([
                TextInput::make('link')
                    ->label('Link do QR code')
                    ->placeholder('http://www.fazenda.df.gov.br/nfce/qrcode?p=…')
                    ->helperText('Passe o QR code do cupom no leitor (ele digita o link aqui), cole o link lido pelo celular ou digite os 44 números da chave de acesso.')
                    ->autofocus()
                    ->required(),
            ]);
    }

    public function paginaForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('pagina')
            ->components([
                Text::make('1. Abra o cupom no site da SEFAZ e passe pela verificação "não sou robô".'),
                Actions::make([
                    Action::make('abrirSefaz')
                        ->label('Abrir cupom no site da SEFAZ')
                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->url(fn () => $this->enderecoSefaz, shouldOpenInNewTab: true),
                ])->visible(fn () => $this->enderecoSefaz !== null),
                Text::make('2. Quando aparecerem os itens, aperte Ctrl+A e depois Ctrl+C na página do cupom.'),
                Textarea::make('conteudo')
                    ->label('3. Cole aqui (Ctrl+V)')
                    ->rows(8)
                    ->required(),
            ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Cupom')
                    ->columns(2)
                    ->schema([
                        Text::make(fn () => $this->resumo())
                            ->columnSpanFull(),
                        DatePicker::make('data')
                            ->required()
                            ->maxDate(now()->endOfDay()),
                        Textarea::make('observacoes')
                            ->label('Observações'),
                    ]),
                Section::make('Itens do cupom')
                    ->description('Desligue o que não é insumo. O que você escolher aqui fica gravado: no próximo cupom deste fornecedor, os mesmos itens já vêm preenchidos.')
                    ->schema([
                        Repeater::make('itens')
                            ->hiddenLabel()
                            ->addable(false)
                            ->deletable(false)
                            ->reorderable(false)
                            ->itemLabel(fn (array $state) => self::rotuloItem($state))
                            ->columns(12)
                            ->schema([
                                Hidden::make('codigo'),
                                Hidden::make('descricao'),
                                Hidden::make('quantidade_cupom'),
                                Hidden::make('unidade_cupom'),
                                Hidden::make('valor_cupom'),
                                Toggle::make('importar')
                                    ->label('Importar este item')
                                    ->live()
                                    ->columnSpanFull(),
                                Grid::make(12)
                                    ->columnSpanFull()
                                    ->visible(fn (Get $get) => (bool) $get('importar'))
                                    ->schema(self::camposItem()),
                            ]),
                        Text::make(fn (Get $get) => $this->totais($get('itens') ?? []))
                            ->weight('bold'),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('leituraForm')])
                ->id('leitura')
                ->visible(fn () => $this->etapa === 'link')
                ->livewireSubmitHandler('continuar')
                ->footer([
                    Actions::make([
                        Action::make('continuar')->label('Continuar')->submit('continuar'),
                        Action::make('semLink')
                            ->label('Já copiei a página do cupom')
                            ->color('gray')
                            ->action(fn () => $this->irParaPagina()),
                    ]),
                ]),
            Form::make([EmbeddedSchema::make('paginaForm')])
                ->id('pagina')
                ->visible(fn () => $this->etapa === 'pagina')
                ->livewireSubmitHandler('lerCupom')
                ->footer([
                    Actions::make([
                        Action::make('lerCupom')->label('Ler cupom')->submit('lerCupom'),
                        Action::make('voltar')
                            ->label('Ler outro cupom')
                            ->color('gray')
                            ->action(fn () => $this->recomecar()),
                    ]),
                ]),
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->visible(fn () => $this->etapa === 'revisao')
                ->livewireSubmitHandler('registrar')
                ->footer([
                    Actions::make([
                        Action::make('registrar')->label('Registrar compra')->submit('registrar'),
                        Action::make('outro')
                            ->label('Ler outro cupom')
                            ->color('gray')
                            ->action(fn () => $this->recomecar()),
                    ]),
                ]),
        ]);
    }

    public function continuar(ImportacaoCupomService $importacao): void
    {
        $link = $this->leituraForm->getState()['link'];

        try {
            $chave = $importacao->verificarLink($link);
        } catch (CupomInvalido $erro) {
            Notification::make()->danger()->title('Não deu para usar este QR code')->body($erro->getMessage())->persistent()->send();

            return;
        }

        $this->chaveLink = $chave->valor;
        $this->enderecoSefaz = ImportacaoCupomService::enderecoConsulta($chave, $link);
        $this->irParaPagina();
    }

    public function irParaPagina(): void
    {
        $this->etapa = 'pagina';
        $this->paginaForm->fill();
    }

    public function lerCupom(ImportacaoCupomService $importacao): void
    {
        $conteudo = $this->paginaForm->getState()['conteudo'];

        try {
            $cupom = $importacao->lerPagina($conteudo, $this->chaveLink === null ? null : ChaveAcesso::de($this->chaveLink));
        } catch (CupomInvalido $erro) {
            Notification::make()->danger()->title('Não deu para ler o cupom')->body($erro->getMessage())->persistent()->send();

            return;
        }

        $this->etapa = 'revisao';
        $this->chave = $cupom->chave->valor;
        $this->emitente = $cupom->emitente;
        $this->valorAPagar = $cupom->valorAPagar;

        $this->form->fill([
            'data' => ($cupom->emissao ?? now())->format('Y-m-d'),
            'observacoes' => "NFC-e nº {$cupom->chave->numero()} série {$cupom->chave->serie()}",
            'itens' => $importacao->linhas($cupom),
        ]);
    }

    public function registrar(ImportacaoCupomService $importacao): void
    {
        $estado = $this->form->getState();
        $linhas = array_map(
            fn (array $linha) => ($linha['importar'] ?? false) ? CompraForm::normalizarItem($linha) : $linha,
            array_values($estado['itens'] ?? []),
        );

        try {
            $compra = $importacao->registrar(
                ChaveAcesso::de($this->chave),
                ['data' => $estado['data'], 'observacoes' => $estado['observacoes'] ?? null, 'emitente' => $this->emitente],
                $linhas,
            );
        } catch (CupomInvalido $erro) {
            Notification::make()->danger()->title('Compra não registrada')->body($erro->getMessage())->send();

            return;
        }

        Notification::make()->success()->title('Compra registrada')->body("Compra nº {$compra->id} com {$compra->itens()->count()} itens do cupom.")->send();
        $this->avisarAltas($compra);

        $this->redirect(CompraResource::getUrl('edit', ['record' => $compra]));
    }

    public function recomecar(): void
    {
        $this->etapa = 'link';
        $this->chaveLink = null;
        $this->enderecoSefaz = null;
        $this->chave = null;
        $this->emitente = '';
        $this->valorAPagar = '0';
        $this->data = [];
        $this->leituraForm->fill();
        $this->paginaForm->fill();
    }

    /** Campos do item de compra, com o "+" no insumo para cadastrar o que ainda não existe (só o dono). */
    private static function camposItem(): array
    {
        return array_map(
            fn ($campo) => $campo instanceof Select && $campo->getName() === 'insumo_id' ? self::comNovoInsumo($campo) : $campo,
            CompraForm::camposItem(),
        );
    }

    private static function comNovoInsumo(Select $insumo): Select
    {
        return $insumo
            ->createOptionForm([
                TextInput::make('nome')
                    ->required()
                    ->maxLength(255)
                    ->unique('insumos', 'nome'),
                Grid::make(2)->schema([
                    Select::make('categoria_insumo_id')
                        ->label('Categoria')
                        ->options(fn () => CategoriaInsumo::query()->orderBy('nome')->pluck('nome', 'id'))
                        ->required(),
                    Select::make('unidade_base')
                        ->label('Unidade base')
                        ->options(collect(Unidade::bases())->mapWithKeys(fn (Unidade $unidade) => [$unidade->value => $unidade->value]))
                        ->helperText('Unidade de todos os cálculos de custo (g, ml ou un).')
                        ->required()
                        ->live(),
                ]),
                Grid::make(3)->schema([
                    TextInput::make('embalagem_nome')
                        ->label('Embalagem')
                        ->helperText('Como vem: Pacote, Caixa…')
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true),
                    TextInput::make('quantidade_contida')
                        ->label('Contém')
                        ->numeric()
                        ->required()
                        ->rules(['gt:0'])
                        ->live(onBlur: true),
                    Select::make('unidade_contida')
                        ->label('Unidade')
                        ->options(collect(Unidade::cases())->mapWithKeys(fn (Unidade $unidade) => [$unidade->value => $unidade->value]))
                        ->required()
                        ->live()
                        ->rules([
                            fn (Get $get) => function (string $attribute, mixed $value, Closure $fail) use ($get) {
                                if (Unidade::tryFrom((string) $value)?->base()->value !== $get('unidade_base')) {
                                    $fail("A unidade da embalagem não combina com a unidade base ({$get('unidade_base')}).");
                                }
                            },
                        ]),
                ]),
                Text::make(fn (Get $get) => filled($get('embalagem_nome')) && filled($get('quantidade_contida')) && filled($get('unidade_contida'))
                    ? 'Conferência: 1 '.$get('embalagem_nome').' = '.Formato::quantidade((string) $get('quantidade_contida')).' '.$get('unidade_contida')
                    : null),
            ])
            ->createOptionModalHeading('Cadastrar insumo novo')
            ->createOptionAction(fn (Action $action) => $action
                ->tooltip('Cadastrar como insumo novo')
                ->visible(fn () => auth()->user()?->ehDono() ?? false)
                ->fillForm(fn (Select $component) => self::dadosNovoInsumo($component)))
            ->createOptionUsing(fn (array $data) => app(ImportacaoCupomService::class)->criarInsumo($data)->getKey());
    }

    /** Cadastro sugerido pela linha do cupom: nome, categoria Ingrediente, unidade e embalagem lidas da descrição. */
    private static function dadosNovoInsumo(Select $insumo): array
    {
        $linha = data_get($insumo->getLivewire(), Str::beforeLast($insumo->getStatePath(), '.'), []);
        $sugestao = SugestorInsumoCupom::sugerir((string) ($linha['descricao'] ?? ''), (string) ($linha['unidade_cupom'] ?? ''));

        return [
            'nome' => mb_substr((string) ($linha['descricao'] ?? ''), 0, 255),
            'categoria_insumo_id' => CategoriaInsumo::query()->where('nome', 'Ingrediente')->value('id'),
            'unidade_base' => $sugestao->unidadeBase->value,
            'embalagem_nome' => $sugestao->embalagem,
            'quantidade_contida' => $sugestao->quantidade,
            'unidade_contida' => $sugestao->unidade->value,
        ];
    }

    private function resumo(): string
    {
        if ($this->chave === null) {
            return '';
        }

        $chave = ChaveAcesso::de($this->chave);

        return ($this->emitente ?: 'Emitente sem nome').' — CNPJ '.ImportacaoCupomService::cnpjFormatado($chave->cnpj())
            .' — NFC-e nº '.$chave->numero().' — valor pago '.Formato::moeda($this->valorAPagar);
    }

    /** "CAFE 500G — 3 UN — R$ 65,97 no cupom" */
    private static function rotuloItem(array $state): string
    {
        return ($state['descricao'] ?? '')
            .' — '.Formato::quantidade($state['quantidade_cupom'] ?? '0').' '.($state['unidade_cupom'] ?? '')
            .' — '.Formato::moeda($state['valor_cupom'] ?? '0').' no cupom';
    }

    /** @param  array<array-key, array<string, mixed>>  $itens */
    private function totais(array $itens): string
    {
        $importados = array_filter($itens, fn ($item) => (bool) ($item['importar'] ?? false));
        $fora = count($itens) - count($importados);

        return 'Total importado: '.Formato::moeda(CompraForm::totalCompra($importados))
            .' de '.Formato::moeda($this->valorAPagar).' pagos no cupom'
            .($fora > 0 ? " ({$fora} ".($fora === 1 ? 'item fora' : 'itens fora').')' : '');
    }
}
