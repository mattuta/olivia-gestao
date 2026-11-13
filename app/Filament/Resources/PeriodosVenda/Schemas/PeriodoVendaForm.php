<?php

namespace App\Filament\Resources\PeriodosVenda\Schemas;

use App\Domain\Custos\CalculadoraCmvGeral;
use App\Domain\Custos\ItemMix;
use App\Models\PeriodoVenda;
use App\Models\Produto;
use App\Services\CustoFichaService;
use App\Support\Formato;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class PeriodoVendaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('nome')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Novembro/2026'),
                        DatePicker::make('data_inicio')
                            ->label('Início')
                            ->required(),
                        DatePicker::make('data_fim')
                            ->label('Fim')
                            ->required()
                            ->afterOrEqual('data_inicio'),
                        Textarea::make('observacoes')
                            ->label('Observações')
                            ->columnSpanFull(),
                    ]),
                Section::make('Vendas do período')
                    ->description(fn (?PeriodoVenda $record) => $record?->automatico
                        ? 'Período automático: as quantidades vêm das vendas por produto dos fechamentos do dia e não são editadas aqui.'
                        : 'Quantidade vendida de cada produto. Também dá para importar um CSV (botão no topo da edição).')
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('vendas')
                            ->hiddenLabel()
                            ->relationship()
                            ->disabled(fn (?PeriodoVenda $record) => (bool) $record?->automatico)
                            ->defaultItems(0)
                            ->addActionLabel('Adicionar produto')
                            ->columns(3)
                            ->schema([
                                Select::make('produto_id')
                                    ->label('Produto')
                                    ->options(fn () => Produto::query()->orderBy('nome')->pluck('nome', 'id'))
                                    ->searchable()
                                    ->required()
                                    ->distinct()
                                    ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                    ->live()
                                    ->columnSpan(2),
                                TextInput::make('quantidade')
                                    ->numeric()
                                    ->required()
                                    ->minValue(0)
                                    ->live(onBlur: true),
                            ]),
                        Text::make(fn (Get $get) => self::resumo($get('vendas') ?? []))
                            ->weight('bold'),
                    ]),
            ]);
    }

    /** Prévia ao vivo: faturamento, custo e CMV geral do mix digitado. */
    private static function resumo(array $vendas): ?string
    {
        $produtos = Produto::query()->whereIn('id', array_filter(array_column($vendas, 'produto_id')))->get()->keyBy('id');

        $itens = collect($vendas)
            ->filter(fn (array $venda) => isset($produtos[$venda['produto_id'] ?? null]) && is_numeric($venda['quantidade'] ?? null))
            ->map(fn (array $venda) => new ItemMix(
                produtoId: $venda['produto_id'],
                nome: $produtos[$venda['produto_id']]->nome,
                custoUnitario: $produtos[$venda['produto_id']]->custo_unitario,
                precoVenda: $produtos[$venda['produto_id']]->preco_venda,
                quantidade: (string) $venda['quantidade'],
            ));

        if ($itens->isEmpty()) {
            return null;
        }

        $resultado = CalculadoraCmvGeral::doMix($itens, app(CustoFichaService::class)->taxasVenda());

        return 'Faturamento: '.Formato::moeda($resultado->faturamentoTotal)
            .' · Custo: '.Formato::moeda($resultado->custoTotal)
            .' · CMV geral: '.($resultado->cmvGeral ? Formato::percentual($resultado->cmvGeral) : '—');
    }
}
