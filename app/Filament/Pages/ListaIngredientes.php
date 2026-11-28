<?php

namespace App\Filament\Pages;

use App\Domain\Compras\ListaIngredientes as Lista;
use App\Models\Embalagem;
use App\Models\Insumo;
use App\Models\Produto;
use App\Services\CustoFichaService;
use App\Services\CustoInsumoService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

/**
 * Todos os insumos que as fichas ativas usam (direto ou dentro de preparações), por categoria: base da lista de compras.
 * Sem custos, aberta ao colaborador. Próxima versão: quantidades (ver docs/04-roadmap.md).
 */
class ListaIngredientes extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $title = 'Lista de ingredientes';

    protected static ?string $slug = 'lista-ingredientes';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.lista-ingredientes';

    protected function getViewData(): array
    {
        [$preparacoes, $insumos] = app(CustoFichaService::class)->dados();
        $produtos = Produto::query()->where('ativo', true)->with(['componentes', 'custosAdicionais'])->get();

        $lista = Lista::dasFichas($produtos->map(fn (Produto $produto) => $produto->paraDados())->all(), $preparacoes, $insumos);
        $marcas = app(CustoInsumoService::class)->marcasEmUso(array_keys($lista->usos));

        $grupos = Insumo::query()
            ->whereKey(array_keys($lista->usos))
            ->with(['categoria', 'embalagens'])
            ->get()
            // Ordem do dicionário: o SQLite põe "Óleo" depois do "Z" e maiúsculas antes das minúsculas
            ->sortBy(fn (Insumo $insumo) => Str::lower(Str::ascii($insumo->nome)))
            ->groupBy(fn (Insumo $insumo) => $insumo->categoria?->nome ?? 'Sem categoria')
            ->sortKeys()
            ->map(fn ($insumosDaCategoria) => $insumosDaCategoria->map(fn (Insumo $insumo) => [
                'nome' => $insumo->nome,
                'marca' => $marcas[$insumo->id] ?? null,
                'inativo' => ! $insumo->ativo,
                'embalagem' => self::embalagemDeCompra($insumo)?->rotulo(),
                'produtos' => $lista->usos[$insumo->id],
            ])->all());

        return [
            'grupos' => $grupos,
            'total' => count($lista->usos),
            'produtos' => $produtos->count(),
            'erros' => $lista->erros,
        ];
    }

    /** A padrão de compra; sem ela, a primeira ativa com conteúdo informado. */
    private static function embalagemDeCompra(Insumo $insumo): ?Embalagem
    {
        $ativas = $insumo->embalagens->where('ativo', true);

        return $ativas->firstWhere('padrao_compra', true) ?? $ativas->first(fn (Embalagem $embalagem) => ! $embalagem->pendente());
    }
}
