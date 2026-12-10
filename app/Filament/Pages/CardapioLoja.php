<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Produtos\ProdutoResource;
use App\Filament\Support\SoDono;
use App\Models\Produto;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * Cardápio para o cliente, em A4: produtos com o sinal Cardápio, por categoria, só com porção e preço.
 */
class CardapioLoja extends Page
{
    use SoDono;

    public const SEM_CATEGORIA = 'Outros';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Cardápio da loja';

    protected static ?string $slug = 'cardapio/loja';

    protected string $view = 'filament.pages.cardapio-loja';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('imprimir')
                ->label('Imprimir')
                ->icon(Heroicon::OutlinedPrinter)
                ->alpineClickHandler('window.print()'),
            Action::make('voltar')
                ->label('Voltar aos produtos')
                ->color('gray')
                ->url(ProdutoResource::getUrl()),
        ];
    }

    protected function getViewData(): array
    {
        // por categoria em ordem alfabética; sem categoria vai para o fim, em "Outros".
        // Dentro da categoria, as unidades antes das porções (Pão de queijo un, depois a porção)
        $secoes = Produto::query()
            ->where('no_cardapio', true)
            ->orderBy('eh_porcao')
            ->orderBy('nome')
            ->get()
            ->groupBy(fn (Produto $produto) => filled($produto->categoria) ? $produto->categoria : self::SEM_CATEGORIA)
            ->sortKeysUsing(fn (string $a, string $b) => [$a === self::SEM_CATEGORIA, mb_strtolower($a)] <=> [$b === self::SEM_CATEGORIA, mb_strtolower($b)])
            ->map(fn ($produtos) => $produtos->groupBy(fn (Produto $produto) => $produto->eh_porcao ? 'Porções' : 'Unidades'));

        return ['secoes' => $secoes];
    }
}
