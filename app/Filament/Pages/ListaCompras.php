<?php

namespace App\Filament\Pages;

use App\Models\Produto;
use App\Services\ListaComprasService;
use App\Support\Formato;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * Lista de compras com quantidades (fase 17): quanto vai vender de cada produto (pela média dos fechamentos, editável)
 * → quanto precisa de cada insumo → menos o estoque (opcional) → embalagens de compra, para cima. O colaborador usa sem custos.
 */
class ListaCompras extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static ?string $title = 'Lista de compras';

    protected static ?string $slug = 'lista-compras';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.lista-compras';

    /** Dias que a compra precisa cobrir. */
    public int $dias = 7;

    public bool $descontarEstoque = false;

    /** @var array<int|string, string|int|null> produto_id → quantidade */
    public array $quantidades = [];

    public int $fechamentos = 0;

    public function mount(): void
    {
        $this->sugerir();
    }

    /** Preenche as quantidades pela média de vendas (apaga o que foi digitado). */
    public function sugerir(): void
    {
        $this->dias = max(1, min(90, $this->dias));
        $sugestao = app(ListaComprasService::class)->sugestao($this->dias);

        $this->quantidades = array_map('strval', $sugestao['quantidades']);
        $this->fechamentos = $sugestao['fechamentos'];
    }

    public function updatedDias(): void
    {
        $this->sugerir();
    }

    public function zerar(): void
    {
        $this->quantidades = array_map(fn () => '0', $this->quantidades);
    }

    /** "3 × Pacote de 500 g" */
    public static function rotuloEmbalagens(array $item): string
    {
        $linha = $item['linha'];
        $unidade = $item['insumo']->unidade_base->value;

        if ($item['embalagem'] === null) {
            return Formato::quantidade($linha->aComprar).' '.$unidade;
        }

        return $linha->embalagens.' × '.$item['embalagem']->nome.' de '.Formato::quantidade($item['embalagem']->conteudo_base).' '.$unidade;
    }

    /** Texto para colar no WhatsApp ou num bloco de notas (só o que falta comprar). */
    public static function texto(array $lista, int $dias): string
    {
        $linhas = ['Lista de compras — '.today()->format('d/m/Y')." ({$dias} dias)"];

        foreach ($lista['grupos'] as $categoria => $itens) {
            $itens = array_filter($itens, fn (array $item) => $item['linha']->aComprar->isPositive());
            if ($itens === []) {
                continue;
            }

            $linhas[] = '';
            $linhas[] = "*{$categoria}*";
            foreach ($itens as $item) {
                $linhas[] = '- '.$item['insumo']->nome.($item['marca'] ? " ({$item['marca']})" : '').': '.self::rotuloEmbalagens($item);
            }
        }

        return implode("\n", $linhas);
    }

    protected function getViewData(): array
    {
        $lista = app(ListaComprasService::class)->montar($this->quantidades, $this->descontarEstoque);

        return [
            'produtos' => Produto::query()->where('ativo', true)->orderBy('categoria')->orderBy('nome')->get(['id', 'nome', 'categoria', 'porcao_descricao']),
            'lista' => $lista,
            'dono' => auth()->user()?->ehDono() ?? false,
            'texto' => self::texto($lista, $this->dias),
        ];
    }
}
