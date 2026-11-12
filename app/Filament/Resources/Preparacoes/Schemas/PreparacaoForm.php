<?php

namespace App\Filament\Resources\Preparacoes\Schemas;

use App\Domain\Custos\DadosComponente;
use App\Domain\Custos\DadosPreparacao;
use App\Domain\Custos\ResultadoFicha;
use App\Domain\Custos\TipoItem;
use App\Domain\Custos\Unidade;
use App\Models\Componente;
use App\Models\Insumo;
use App\Models\Preparacao;
use App\Services\CustoFichaService;
use App\Support\Formato;
use Closure;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Livewire\Component as Livewire;

class PreparacaoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(4)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('nome')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->columnSpan(2),
                        TextInput::make('rendimento_qtd')
                            ->label('Rendimento')
                            ->numeric()
                            ->required()
                            ->rules(['gt:0'])
                            ->live(onBlur: true),
                        Select::make('rendimento_unidade')
                            ->label('Unidade do rendimento')
                            ->options(collect(Unidade::cases())->mapWithKeys(fn (Unidade $u) => [$u->value => $u->value]))
                            ->required()
                            ->live(),
                        Textarea::make('descricao')
                            ->label('Descrição')
                            ->columnSpan(2),
                        Toggle::make('ativo')
                            ->default(true)
                            ->inline(false),
                    ]),
                Section::make('Componentes')
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('componentes')
                            ->hiddenLabel()
                            ->relationship()
                            ->orderColumn('ordem')
                            ->defaultItems(0)
                            ->addActionLabel('Adicionar componente')
                            ->columns(12)
                            ->mutateRelationshipDataBeforeCreateUsing(fn (array $data) => self::normalizarComponente($data))
                            ->mutateRelationshipDataBeforeSaveUsing(fn (array $data) => self::normalizarComponente($data))
                            ->rules([fn (Get $get, Livewire $livewire) => self::regraFicha($get, $livewire)])
                            ->schema(self::camposComponente()),
                    ]),
                Section::make('Resultado')
                    ->columnSpanFull()
                    ->schema([
                        Text::make(fn (Get $get, Livewire $livewire) => self::resumo($get, $livewire))
                            ->weight('bold'),
                        Text::make(fn (Get $get, Livewire $livewire) => self::aviso($get, $livewire))
                            ->color('warning'),
                    ]),
                Section::make('Modo de preparo')
                    ->columnSpanFull()
                    ->collapsible()
                    ->schema([
                        Textarea::make('modo_preparo')
                            ->hiddenLabel()
                            ->rows(5),
                    ]),
            ]);
    }

    /** @return array<int, mixed> */
    private static function camposComponente(): array
    {
        return [
            Select::make('item')
                ->label('Insumo ou preparação')
                ->options(fn (Livewire $livewire) => self::opcoesItem(self::preparacaoAtual($livewire)))
                ->searchable()
                ->required()
                ->live()
                ->afterStateHydrated(fn (Select $component, ?Componente $record) => $record
                    ? $component->state("{$record->item_type}:{$record->item_id}")
                    : null)
                ->afterStateUpdated(fn (Set $set, ?string $state) => $set('unidade', $state
                    ? app(CustoFichaService::class)->unidadeBaseDoItem($state)?->value
                    : null))
                ->columnSpan(5),
            TextInput::make('quantidade')
                ->numeric()
                ->required()
                ->rules(['gt:0'])
                ->live(onBlur: true)
                ->columnSpan(2),
            Select::make('unidade')
                ->options(function (Get $get) {
                    $base = filled($get('item')) ? app(CustoFichaService::class)->unidadeBaseDoItem($get('item')) : null;

                    return collect($base ? Unidade::compativeisCom($base) : Unidade::cases())
                        ->mapWithKeys(fn (Unidade $u) => [$u->value => $u->value]);
                })
                ->required()
                ->live()
                ->columnSpan(2),
            TextInput::make('fator_correcao')
                ->label('FC')
                ->numeric()
                ->default('1')
                ->minValue(1)
                ->live(onBlur: true)
                ->hintIcon('heroicon-o-question-mark-circle', tooltip: 'Fator de correção: cobre perdas de limpeza/preparo (ex.: casca, 1,25). Padrão 1.')
                ->columnSpan(1),
            Text::make(fn (Get $get) => self::custoLinha($get))
                ->columnSpan(2),
            TextInput::make('observacao')
                ->label('Observação')
                ->maxLength(255)
                ->columnSpanFull(),
        ];
    }

    /** @return array<string, array<string, string>> */
    public static function opcoesItem(?Preparacao $atual): array
    {
        $rotulo = fn (string $nome, Unidade $unidade, bool $ativo) => "{$nome} ({$unidade->value})".($ativo ? '' : ' — inativo');

        return [
            'Insumos' => Insumo::query()->orderBy('nome')->get()
                ->mapWithKeys(fn (Insumo $insumo) => ["insumo:{$insumo->id}" => $rotulo($insumo->nome, $insumo->unidade_base, $insumo->ativo)])
                ->all(),
            'Preparações' => Preparacao::query()->orderBy('nome')
                ->when($atual, fn ($query) => $query->whereKeyNot($atual->id))
                ->get()
                ->mapWithKeys(fn (Preparacao $preparacao) => ["preparacao:{$preparacao->id}" => $rotulo($preparacao->nome, $preparacao->rendimento_unidade->base(), $preparacao->ativo)])
                ->all(),
        ];
    }

    /** Separa "insumo:3" em item_type / item_id e aplica o FC padrão. */
    public static function normalizarComponente(array $data): array
    {
        [$data['item_type'], $data['item_id']] = explode(':', $data['item'], 2);
        unset($data['item']);

        $data['fator_correcao'] = blank($data['fator_correcao'] ?? null) ? '1' : $data['fator_correcao'];

        return $data;
    }

    /** @param  array<string, mixed>  $estado */
    public static function componenteDoEstado(array $estado): ?DadosComponente
    {
        $tipo = TipoItem::tryFrom(explode(':', (string) ($estado['item'] ?? ''))[0]);
        $unidade = Unidade::tryFrom((string) ($estado['unidade'] ?? ''));

        if ($tipo === null || $unidade === null || ! is_numeric($estado['quantidade'] ?? null)) {
            return null;
        }

        return new DadosComponente(
            tipo: $tipo,
            itemId: explode(':', $estado['item'], 2)[1],
            quantidade: (string) $estado['quantidade'],
            unidade: $unidade,
            fatorCorrecao: is_numeric($estado['fator_correcao'] ?? null) ? (string) $estado['fator_correcao'] : '1',
        );
    }

    private static function custoLinha(Get $get): ?string
    {
        $componente = self::componenteDoEstado([
            'item' => $get('item'),
            'quantidade' => $get('quantidade'),
            'unidade' => $get('unidade'),
            'fator_correcao' => $get('fator_correcao'),
        ]);

        if ($componente === null) {
            return null;
        }

        $linha = app(CustoFichaService::class)->simularLinha($componente);

        if (is_string($linha)) {
            return $linha;
        }

        return Formato::moeda($linha->custoLinha, 4).($linha->incompleto ? ' (sem custo)' : '');
    }

    /** Estado do formulário inteiro como preparação do domínio (componentes incompletos ficam de fora). */
    private static function candidata(Get $get, Livewire $livewire): ?DadosPreparacao
    {
        $unidade = Unidade::tryFrom((string) $get('rendimento_unidade'));

        if ($unidade === null || ! is_numeric($get('rendimento_qtd'))) {
            return null;
        }

        $atual = self::preparacaoAtual($livewire);

        return new DadosPreparacao(
            id: $atual?->id ?? 'nova',
            nome: (string) ($get('nome') ?: 'Nova preparação'),
            rendimentoQtd: (string) $get('rendimento_qtd'),
            rendimentoUnidade: $unidade,
            componentes: collect($get('componentes') ?? [])
                ->map(fn (array $estado) => self::componenteDoEstado($estado))
                ->filter()
                ->values()
                ->all(),
        );
    }

    private static function simular(Get $get, Livewire $livewire): ResultadoFicha|string|null
    {
        $candidata = self::candidata($get, $livewire);

        return $candidata === null ? null : app(CustoFichaService::class)->simular($candidata);
    }

    private static function resumo(Get $get, Livewire $livewire): string
    {
        $resultado = self::simular($get, $livewire);

        if ($resultado === null) {
            return 'Informe o rendimento para calcular o custo.';
        }

        if (is_string($resultado)) {
            return "Não foi possível calcular: {$resultado}";
        }

        $unidade = $resultado->unidadeBase->value;

        return 'Custo do lote: '.Formato::moeda($resultado->custoLote)
            .' · Rende '.Formato::quantidade($resultado->rendimentoBase)." {$unidade}"
            .' · Custo por '.$unidade.': '.Formato::moeda($resultado->custoUnitarioBase(), 6);
    }

    private static function aviso(Get $get, Livewire $livewire): ?string
    {
        $resultado = self::simular($get, $livewire);

        if (! $resultado instanceof ResultadoFicha || ! $resultado->incompleto) {
            return null;
        }

        return 'Custo incompleto: '.implode(', ', $resultado->itensSemCusto).' sem compra registrada (entra como R$ 0).';
    }

    /** Ciclo de sub-receitas e unidade incompatível, validados pelo domínio. */
    private static function regraFicha(Get $get, Livewire $livewire): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($get, $livewire) {
            if (is_string($erro = self::simular($get, $livewire))) {
                $fail($erro);
            }
        };
    }

    private static function preparacaoAtual(Livewire $livewire): ?Preparacao
    {
        return $livewire instanceof EditRecord ? $livewire->getRecord() : null;
    }
}
