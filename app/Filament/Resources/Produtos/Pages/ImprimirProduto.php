<?php

namespace App\Filament\Resources\Produtos\Pages;

use App\Domain\Custos\ResultadoProduto;
use App\Domain\Custos\TipoItem;
use App\Filament\Resources\Produtos\ProdutoResource;
use App\Models\Insumo;
use App\Models\Preparacao;
use App\Models\Produto;
use App\Services\CustoFichaService;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Ficha técnica para impressão (layout parecido com a planilha).
 *
 * @property Produto $record
 */
class ImprimirProduto extends Page
{
    use InteractsWithRecord;

    protected static string $resource = ProdutoResource::class;

    protected string $view = 'filament.produtos.ficha-impressao';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }

    public function getTitle(): string|Htmlable
    {
        return 'Ficha técnica — '.$this->record->nome;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('imprimir')
                ->label('Imprimir')
                ->icon('heroicon-o-printer')
                ->alpineClickHandler('window.print()'),
            Action::make('editar')
                ->label('Editar ficha')
                ->color('gray')
                ->url(fn () => ProdutoResource::getUrl('edit', ['record' => $this->record])),
        ];
    }

    protected function getViewData(): array
    {
        $resultado = app(CustoFichaService::class)->calcularProduto($this->record);

        return [
            'produto' => $this->record,
            'resultado' => $resultado instanceof ResultadoProduto ? $resultado : null,
            'erro' => is_string($resultado) ? $resultado : null,
            'unidades' => $resultado instanceof ResultadoProduto ? $this->unidadesBase($resultado) : [],
        ];
    }

    /**
     * Unidade base de cada linha, para exibir "custo por unidade".
     *
     * @return list<string>
     */
    private function unidadesBase(ResultadoProduto $resultado): array
    {
        return array_map(fn ($linha) => match ($linha->componente->tipo) {
            TipoItem::Insumo => Insumo::find($linha->componente->itemId)?->unidade_base->value,
            TipoItem::Preparacao => Preparacao::find($linha->componente->itemId)?->rendimento_unidade->base()->value,
        } ?? '', $resultado->linhas);
    }
}
