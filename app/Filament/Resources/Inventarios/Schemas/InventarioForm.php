<?php

namespace App\Filament\Resources\Inventarios\Schemas;

use App\Domain\Custos\CalculoInvalido;
use App\Domain\Estoque\CalculadoraEstoque;
use App\Models\Embalagem;
use App\Models\Insumo;
use App\Models\Inventario;
use App\Support\Formato;
use Brick\Math\BigDecimal;
use Brick\Math\Exception\MathException;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class InventarioForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->disabled(fn (?Inventario $record) => $record?->fechado() ?? false)
            ->components([
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        DatePicker::make('data')
                            ->label('Data da contagem')
                            ->helperText('Conte no fim do dia, depois das compras e do movimento do dia.')
                            ->required()
                            ->default(now())
                            ->maxDate(now()->endOfDay())
                            ->rules([fn (?Inventario $record) => function (string $atributo, mixed $valor, Closure $falha) use ($record) {
                                $existe = Inventario::query()
                                    ->whereDate('data', $valor)
                                    ->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))
                                    ->exists();

                                if ($existe) {
                                    $falha('Já existe um inventário nesta data.');
                                }
                            }]),
                        Textarea::make('observacoes')
                            ->label('Observações'),
                    ]),
                Section::make('Contagem')
                    ->description('Conte por embalagem ("2 Caixas") e some as sobras soltas numa linha sem embalagem ("37 un"). Quantidade em branco = não contado; 0 = contado e zerado.')
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('itens')
                            ->hiddenLabel()
                            ->relationship()
                            ->addActionLabel('Adicionar linha')
                            ->default(fn () => self::linhasIniciais())
                            ->columns(12)
                            ->mutateRelationshipDataBeforeCreateUsing(fn (array $data) => blank($data['quantidade'] ?? null) ? null : $data)
                            ->mutateRelationshipDataBeforeSaveUsing(function (array $data, Model $record) {
                                // Quantidade apagada: a linha deixa de ser contada
                                if (blank($data['quantidade'] ?? null)) {
                                    $record->delete();

                                    return null;
                                }

                                return $data;
                            })
                            ->schema(self::camposItem()),
                        Text::make(fn (Get $get) => self::resumo($get('itens') ?? []))
                            ->weight('bold'),
                    ]),
            ]);
    }

    /**
     * Inventário novo: uma linha por insumo ativo, na embalagem padrão de compra; o que ficar em branco não é contado.
     *
     * @return list<array{insumo_id: int, embalagem_id: ?int, quantidade: null}>
     */
    public static function linhasIniciais(): array
    {
        return Insumo::query()->where('ativo', true)->orderBy('nome')->get()
            ->map(fn (Insumo $insumo) => [
                'insumo_id' => $insumo->id,
                'embalagem_id' => Embalagem::query()->where('insumo_id', $insumo->id)->where('ativo', true)
                    ->whereNotNull('conteudo_base')->where('padrao_compra', true)->value('id'),
                'quantidade' => null,
            ])
            ->all();
    }

    /** @return array<int, mixed> */
    private static function camposItem(): array
    {
        return [
            Select::make('insumo_id')
                ->label('Insumo')
                ->options(fn (?Model $record) => Insumo::query()
                    ->where(fn ($query) => $query->where('ativo', true)->orWhere('id', $record?->getAttribute('insumo_id')))
                    ->orderBy('nome')
                    ->pluck('nome', 'id'))
                ->searchable()
                ->required()
                ->live()
                ->afterStateUpdated(fn (Set $set) => $set('embalagem_id', null))
                ->columnSpan(['default' => 12, 'md' => 5]),
            Select::make('embalagem_id')
                ->label('Embalagem')
                ->placeholder(fn (Get $get) => 'Solta ('.(Insumo::find($get('insumo_id'))?->unidade_base->value ?? 'unidade base').')')
                ->options(fn (Get $get) => Embalagem::query()
                    ->where('insumo_id', $get('insumo_id'))
                    ->whereNotNull('conteudo_base')
                    ->where(fn ($query) => $query->where('ativo', true)->orWhere('id', $get('embalagem_id')))
                    ->get()
                    ->mapWithKeys(fn (Embalagem $embalagem) => [$embalagem->id => $embalagem->fraseConferencia()]))
                ->live()
                ->columnSpan(['default' => 7, 'md' => 4]),
            TextInput::make('quantidade')
                ->numeric()
                ->minValue(0)
                ->inputMode('decimal')
                ->live(onBlur: true)
                ->columnSpan(['default' => 5, 'md' => 3]),
            Text::make(fn (Get $get) => self::previa($get))
                ->columnSpanFull(),
        ];
    }

    /** "= 800 un" */
    public static function previa(Get $get): ?string
    {
        $base = self::quantidadeBase($get('insumo_id'), $get('embalagem_id'), $get('quantidade'));

        return $base === null || blank($get('embalagem_id'))
            ? null
            : '= '.Formato::quantidade($base).' '.Insumo::find($get('insumo_id'))?->unidade_base->value;
    }

    /**
     * Total contado por insumo: "Açúcar sachê: 837 un · Café: 700 g".
     *
     * @param  array<array-key, array<string, mixed>>  $itens
     */
    public static function resumo(array $itens): string
    {
        $totais = [];

        foreach ($itens as $item) {
            $base = self::quantidadeBase($item['insumo_id'] ?? null, $item['embalagem_id'] ?? null, $item['quantidade'] ?? null);

            if ($base !== null) {
                $totais[$item['insumo_id']] = ($totais[$item['insumo_id']] ?? BigDecimal::zero())->plus($base);
            }
        }

        if ($totais === []) {
            return 'Nenhum insumo contado ainda.';
        }

        $insumos = Insumo::query()->whereIn('id', array_keys($totais))->orderBy('nome')->get();

        return count($totais).' insumo(s) contado(s): '.$insumos
            ->map(fn (Insumo $insumo) => "{$insumo->nome} ".Formato::quantidade($totais[$insumo->id])." {$insumo->unidade_base->value}")
            ->join(' · ');
    }

    private static function quantidadeBase(mixed $insumoId, mixed $embalagemId, mixed $quantidade): ?BigDecimal
    {
        if (blank($insumoId) || blank($quantidade)) {
            return null;
        }

        try {
            return CalculadoraEstoque::quantidadeBase(
                (string) $quantidade,
                blank($embalagemId) ? null : Embalagem::find($embalagemId)?->conteudo_base,
            );
        } catch (CalculoInvalido|MathException) {
            return null;
        }
    }
}
