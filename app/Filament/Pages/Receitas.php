<?php

namespace App\Filament\Pages;

use App\Models\Componente;
use App\Models\Preparacao;
use App\Models\Produto;
use App\Support\Formato;
use BackedEnum;
use Brick\Math\BigDecimal;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Fichas técnicas para a cozinha: ingredientes, quantidades e modo de preparo, sem custo nem preço.
 * Aberta ao colaborador (que não vê o cadastro de produtos).
 */
class Receitas extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Dia a dia';

    protected static ?string $title = 'Receitas';

    protected static ?string $slug = 'receitas';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.receitas';

    /** "produto:5" ou "preparacao:2". */
    #[Url]
    public ?string $ficha = null;

    public function abrir(string $ficha): void
    {
        $this->ficha = $ficha;
    }

    protected function getViewData(): array
    {
        [$tipo, $id] = array_pad(explode(':', (string) $this->ficha, 2), 2, null);

        $aberta = match ($tipo) {
            'produto' => Produto::query()->where('ativo', true)->with('componentes.item')->find($id),
            'preparacao' => Preparacao::query()->where('ativo', true)->with('componentes.item')->find($id),
            default => null,
        };

        return [
            'produtos' => Produto::query()->where('ativo', true)->orderBy('categoria')->orderBy('nome')->get()->groupBy(fn (Produto $p) => $p->categoria ?: 'Outros'),
            'preparacoes' => Preparacao::query()->where('ativo', true)->orderBy('nome')->get(),
            'aberta' => $aberta,
            'tipo' => $tipo,
            'linhas' => $aberta ? $aberta->componentes->map(fn (Componente $componente) => [
                'nome' => $componente->item?->nome ?? '—',
                'preparacao' => $componente->item instanceof Preparacao ? 'preparacao:'.$componente->item->id : null,
                'quantidade' => Formato::quantidade($componente->quantidade).' '.$componente->unidade->value,
                'fc' => $componente->fator_correcao !== null && ! BigDecimal::of($componente->fator_correcao)->isEqualTo(1)
                    ? Formato::quantidade($componente->fator_correcao) : null,
                'observacao' => $componente->observacao,
            ])->all() : [],
        ];
    }
}
