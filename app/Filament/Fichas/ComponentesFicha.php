<?php

namespace App\Filament\Fichas;

use App\Domain\Custos\DadosComponente;
use App\Domain\Custos\TipoItem;
use App\Domain\Custos\Unidade;
use App\Filament\Support\CadastroRapido;
use App\Models\Componente;
use App\Models\Insumo;
use App\Models\Preparacao;
use App\Services\CustoFichaService;
use App\Support\Formato;
use Closure;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Livewire\Component as Livewire;

/**
 * Repeater de componentes (insumo ou preparação) usado nas fichas de preparação e de produto.
 */
class ComponentesFicha
{
    /**
     * @param  Closure(Get, Livewire): Closure  $regra  validação da ficha inteira (ciclo, unidade incompatível…)
     */
    public static function repeater(Closure $regra): Repeater
    {
        return Repeater::make('componentes')
            ->hiddenLabel()
            ->relationship()
            ->orderColumn('ordem')
            ->defaultItems(0)
            ->addActionLabel('Adicionar componente')
            ->columns(12)
            ->mutateRelationshipDataBeforeCreateUsing(fn (array $data) => self::normalizar($data))
            ->mutateRelationshipDataBeforeSaveUsing(fn (array $data) => self::normalizar($data))
            ->rules([$regra])
            ->schema(self::campos());
    }

    /**
     * Componentes do estado do formulário no formato do domínio (linhas incompletas ficam de fora).
     *
     * @return list<DadosComponente>
     */
    public static function doEstado(Get $get): array
    {
        return collect($get('componentes') ?? [])
            ->map(fn (array $estado) => self::componente($estado))
            ->filter()
            ->values()
            ->all();
    }

    /** @return array<int, mixed> */
    private static function campos(): array
    {
        return [
            // "+" (só o dono): insumo novo; a embalagem é opcional (dá para montar a ficha antes de comprar)
            CadastroRapido::insumo(Select::make('item')
                ->label('Insumo ou preparação')
                ->options(fn (Livewire $livewire) => self::opcoes(self::preparacaoAtual($livewire)))
                ->searchable()
                ->required()
                ->live()
                ->afterStateHydrated(fn (Select $component, ?Componente $record) => $record
                    ? $component->state("{$record->item_type}:{$record->item_id}")
                    : null)
                ->afterStateUpdated(fn (Set $set, ?string $state) => $set('unidade', $state
                    ? app(CustoFichaService::class)->unidadeBaseDoItem($state)?->value
                    : null))
                ->columnSpan(5), embalagemObrigatoria: false, chave: fn (Insumo $insumo) => "insumo:{$insumo->id}"),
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

    /**
     * Insumos e preparações, agrupados. Numa preparação, ela mesma fica de fora.
     *
     * @return array<string, array<string, string>>
     */
    private static function opcoes(?Preparacao $atual): array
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
    private static function normalizar(array $data): array
    {
        [$data['item_type'], $data['item_id']] = explode(':', $data['item'], 2);
        unset($data['item']);

        $data['fator_correcao'] = blank($data['fator_correcao'] ?? null) ? '1' : $data['fator_correcao'];

        return $data;
    }

    /** @param  array<string, mixed>  $estado */
    private static function componente(array $estado): ?DadosComponente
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
        $componente = self::componente([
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

        return Formato::moeda($linha->custoLinha).($linha->incompleto ? ' (sem custo)' : '').($linha->projetado ? ' (projetado)' : '');
    }

    private static function preparacaoAtual(Livewire $livewire): ?Preparacao
    {
        $registro = $livewire instanceof EditRecord ? $livewire->getRecord() : null;

        return $registro instanceof Preparacao ? $registro : null;
    }
}
