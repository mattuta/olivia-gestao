<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Produtos\ProdutoResource;
use App\Filament\Support\SoDono;
use App\Models\Produto;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;

/**
 * Cardápio para o cliente: produtos com o sinal Cardápio, por categoria, só com porção e preço.
 * Em A4 (lista contínua) ou em A5 (uma folha por categoria, com abas laterais com o nome de cada categoria).
 */
class CardapioLoja extends Page
{
    use SoDono;

    public const SEM_CATEGORIA = 'Outros';

    /** Linhas (produtos + subtítulos) que cabem numa folha A5; a categoria maior continua na folha seguinte. */
    public const LINHAS_A5 = 18;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Cardápio da loja';

    protected static ?string $slug = 'cardapio/loja';

    protected string $view = 'filament.pages.cardapio-loja';

    /** a4 | a5 */
    #[Url]
    public string $formato = 'a4';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('imprimir')
                ->label('Imprimir')
                ->icon(Heroicon::OutlinedPrinter)
                ->alpineClickHandler('window.print()'),
            Action::make('formato')
                ->label(fn () => $this->formato === 'a5' ? 'Versão A4 (lista)' : 'Versão A5 com abas')
                ->icon(Heroicon::OutlinedDocumentDuplicate)
                ->color('gray')
                ->action(fn () => $this->formato = $this->formato === 'a5' ? 'a4' : 'a5'),
            Action::make('voltar')
                ->label('Voltar aos produtos')
                ->color('gray')
                ->url(ProdutoResource::getUrl()),
        ];
    }

    protected function getViewData(): array
    {
        // por categoria em ordem alfabética; sem categoria vai para o fim, em "Outros".
        // Dentro da categoria: com subcategorias, um grupo por subcategoria (sem subcategoria primeiro, sem subtítulo);
        // senão, as unidades antes das porções (Pão de queijo un, depois a porção)
        $secoes = Produto::query()
            ->where('no_cardapio', true)
            ->orderBy('eh_porcao')
            ->orderBy('nome')
            ->get()
            ->groupBy(fn (Produto $produto) => filled($produto->categoria) ? $produto->categoria : self::SEM_CATEGORIA)
            ->sortKeysUsing(fn (string $a, string $b) => [$a === self::SEM_CATEGORIA, mb_strtolower($a)] <=> [$b === self::SEM_CATEGORIA, mb_strtolower($b)])
            ->map(fn (Collection $produtos) => $produtos->contains(fn (Produto $produto) => filled($produto->subcategoria))
                ? $produtos->groupBy(fn (Produto $produto) => (string) $produto->subcategoria)->sortKeysUsing(fn (string $a, string $b) => mb_strtolower($a) <=> mb_strtolower($b))
                : $produtos->groupBy(fn (Produto $produto) => $produto->eh_porcao ? 'Porções' : 'Unidades'));

        return ['secoes' => $secoes, 'paginas' => $this->formato === 'a5' ? self::paginasA5($secoes) : []];
    }

    /**
     * Folhas A5: uma por categoria (a que passa de LINHAS_A5 continua na seguinte, sem repetir o subtítulo à toa).
     *
     * @param  Collection<string, Collection<string, Collection<int, Produto>>>  $secoes
     * @return list<array{categoria: string, linhas: list<array{tipo: ?string, produto: ?Produto}>, continua: bool}>
     */
    public static function paginasA5(Collection $secoes): array
    {
        $paginas = [];

        foreach ($secoes as $categoria => $grupos) {
            $linhas = [];
            foreach ($grupos as $tipo => $produtos) {
                if ($grupos->count() > 1 && $tipo !== '') {
                    $linhas[] = ['tipo' => $tipo, 'produto' => null];
                }
                foreach ($produtos as $produto) {
                    $linhas[] = ['tipo' => null, 'produto' => $produto];
                }
            }

            foreach (self::quebrarEmFolhas($linhas) as $i => $folha) {
                $paginas[] = ['categoria' => (string) $categoria, 'linhas' => $folha, 'continua' => $i > 0];
            }
        }

        return $paginas;
    }

    /**
     * Até LINHAS_A5 linhas por folha. Subtítulo não fica sozinho no pé da folha, e a folha que continua
     * um grupo começa repetindo o subtítulo dele.
     *
     * @param  list<array{tipo: ?string, produto: ?Produto}>  $linhas
     * @return list<list<array{tipo: ?string, produto: ?Produto}>>
     */
    private static function quebrarEmFolhas(array $linhas): array
    {
        $folhas = [];
        $folha = [];
        $subtitulo = null;

        foreach ($linhas as $linha) {
            $cheia = count($folha) >= self::LINHAS_A5 || ($linha['tipo'] !== null && count($folha) >= self::LINHAS_A5 - 1);

            if ($cheia && $folha !== []) {
                $folhas[] = $folha;
                $folha = $linha['tipo'] === null && $subtitulo !== null ? [['tipo' => $subtitulo, 'produto' => null]] : [];
            }

            if ($linha['tipo'] !== null) {
                $subtitulo = $linha['tipo'];
            }
            $folha[] = $linha;
        }

        if ($folha !== []) {
            $folhas[] = $folha;
        }

        return $folhas;
    }
}
