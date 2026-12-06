<?php

namespace App\Filament\Resources\Compras\Schemas;

use App\Domain\Custos\CalculadoraCustoInsumo;
use App\Domain\Custos\CalculoInvalido;
use App\Filament\Support\CadastroRapido;
use App\Models\Embalagem;
use App\Models\Insumo;
use App\Support\Formato;
use Brick\Math\BigDecimal;
use Brick\Math\Exception\MathException;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class CompraForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        DatePicker::make('data')
                            ->required()
                            ->default(now())
                            ->maxDate(now()->endOfDay()),
                        Select::make('fornecedor_id')
                            ->label('Fornecedor')
                            ->relationship('fornecedor', 'nome')
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                TextInput::make('nome')->required()->unique('fornecedores', 'nome'),
                                TextInput::make('contato'),
                            ]),
                        Textarea::make('observacoes')
                            ->label('Observações')
                            ->columnSpanFull(),
                    ]),
                Section::make('Itens')
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('itens')
                            ->hiddenLabel()
                            ->relationship()
                            ->minItems(1)
                            ->defaultItems(1)
                            ->addActionLabel('Adicionar item')
                            ->columns(12)
                            ->mutateRelationshipDataBeforeCreateUsing(fn (array $data) => self::normalizarItem($data))
                            ->mutateRelationshipDataBeforeSaveUsing(fn (array $data) => self::normalizarItem($data))
                            ->schema(self::camposItem()),
                        Text::make(fn (Get $get) => 'Total da compra: '.Formato::moeda(self::totalCompra($get('itens') ?? [])))
                            ->weight('bold'),
                    ]),
            ]);
    }

    /** @return array<int, mixed> */
    public static function camposItem(): array
    {
        return [
            // "+" (só o dono): insumo novo com a embalagem em que veio, ou embalagem nova (outra marca ou tamanho)
            CadastroRapido::insumo(Select::make('insumo_id')
                ->label('Insumo')
                ->options(fn () => Insumo::query()->where('ativo', true)->orderBy('nome')->pluck('nome', 'id'))
                ->searchable()
                ->required()
                ->live()
                ->afterStateUpdated(function (Set $set, $state) {
                    $embalagens = Embalagem::query()->where('insumo_id', $state)->where('ativo', true)->whereNotNull('conteudo_base');
                    $padrao = (clone $embalagens)->where('padrao_compra', true)->first() ?? $embalagens->first();

                    $set('embalagem_id', $padrao?->id);
                    $set('conteudo_base_snapshot', null);
                })
                ->columnSpan(4)),
            CadastroRapido::embalagem(Select::make('embalagem_id')
                ->label('Embalagem')
                ->options(fn (Get $get) => Embalagem::query()
                    ->where('insumo_id', $get('insumo_id'))
                    ->where(fn ($query) => $query->where('ativo', true)->orWhere('id', $get('embalagem_id')))
                    ->get()
                    ->mapWithKeys(fn (Embalagem $embalagem) => [$embalagem->id => $embalagem->pendente()
                        ? $embalagem->nome.($embalagem->marca ? " · {$embalagem->marca}" : '').' (conteúdo pendente)'
                        : $embalagem->rotulo()]))
                ->disableOptionWhen(fn (string $value) => Embalagem::find($value)?->pendente() ?? false)
                ->required()
                ->live()
                ->afterStateUpdated(fn (Set $set) => $set('conteudo_base_snapshot', null))
                ->rules([
                    fn () => function (string $attribute, mixed $value, Closure $fail) {
                        if (Embalagem::find($value)?->pendente()) {
                            $fail(CalculoInvalido::embalagemSemConteudo()->getMessage());
                        }
                    },
                ])
                ->helperText(fn (Get $get) => filled($get('insumo_id')) && ! Embalagem::query()->where('insumo_id', $get('insumo_id'))->whereNotNull('conteudo_base')->exists()
                    ? 'Este insumo não tem embalagem com conteúdo informado. '.(auth()->user()?->ehDono() ? 'Cadastre pelo + ao lado.' : 'Avise o dono.')
                    : null)
                ->columnSpan(4)),
            TextInput::make('qtd_embalagens')
                ->label('Qtd. embalagens')
                ->numeric()
                ->required()
                ->default(1)
                ->rules(['gt:0'])
                ->live(onBlur: true)
                ->columnSpan(2),
            ToggleButtons::make('modo_preco')
                ->label('Preço informado')
                ->options(['total' => 'Total', 'embalagem' => 'Por embalagem'])
                ->default('total')
                ->afterStateHydrated(fn (ToggleButtons $component, ?string $state) => $component->state($state ?? 'total'))
                ->inline()
                ->grouped()
                ->live()
                ->columnSpan(2),
            TextInput::make('preco_total')
                ->label(fn (Get $get) => $get('modo_preco') === 'embalagem' ? 'Preço por embalagem' : 'Preço total')
                ->prefix('R$')
                ->numeric()
                ->required()
                ->minValue(0)
                ->live(onBlur: true)
                ->columnSpan(3),
            // Opcional: com validade, o item entra nos avisos de vencimento (Estoque → Validades)
            DatePicker::make('validade')
                ->label('Validade')
                ->helperText('Opcional. Avisa antes de vencer.')
                ->columnSpan(3),
            // Conteúdo da embalagem no momento da compra (só exibição; o model grava o snapshot)
            Hidden::make('conteudo_base_snapshot')
                ->dehydrated(false),
            Text::make(fn (Get $get) => self::previa($get))
                ->columnSpan(6),
        ];
    }

    /** Converte "preço por embalagem" em preço total, que é o que se grava. */
    public static function normalizarItem(array $data): array
    {
        if (($data['modo_preco'] ?? 'total') === 'embalagem') {
            $data['preco_total'] = (string) CalculadoraCustoInsumo::precoTotal($data['qtd_embalagens'], (string) $data['preco_total'], true);
        }

        unset($data['modo_preco']);

        return $data;
    }

    /** "= 800 un a R$ 0,049500/un" */
    public static function previa(Get $get): ?string
    {
        $embalagem = Embalagem::with('insumo')->find($get('embalagem_id'));

        if ($embalagem === null || blank($get('qtd_embalagens')) || blank($get('preco_total'))) {
            return null;
        }

        try {
            $item = CalculadoraCustoInsumo::calcularItem(
                (string) $get('qtd_embalagens'),
                $get('conteudo_base_snapshot') ?: $embalagem->conteudo_base,
                (string) $get('preco_total'),
                $get('modo_preco') === 'embalagem',
            );
        } catch (CalculoInvalido|MathException) {
            return null;
        }

        $unidade = $embalagem->insumo->unidade_base->value;
        $previa = '= '.Formato::quantidade($item->quantidadeTotalBase)." {$unidade} a ".Formato::moeda($item->custoUnitarioBase, 6)."/{$unidade}";

        return $get('modo_preco') === 'embalagem'
            ? $previa.' (total '.Formato::moeda($item->precoTotal).')'
            : $previa;
    }

    /** @param  array<array-key, array<string, mixed>>  $itens */
    public static function totalCompra(array $itens): BigDecimal
    {
        $total = BigDecimal::zero();

        foreach ($itens as $item) {
            try {
                $total = $total->plus(CalculadoraCustoInsumo::precoTotal(
                    (string) ($item['qtd_embalagens'] ?: 0),
                    (string) ($item['preco_total'] ?: 0),
                    ($item['modo_preco'] ?? 'total') === 'embalagem',
                ));
            } catch (MathException) {
                continue;
            }
        }

        return $total;
    }
}
