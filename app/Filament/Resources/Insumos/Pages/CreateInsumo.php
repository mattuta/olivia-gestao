<?php

namespace App\Filament\Resources\Insumos\Pages;

use App\Domain\Custos\SugestorEmbalagem;
use App\Filament\Resources\Insumos\InsumoResource;
use Filament\Resources\Pages\CreateRecord;

class CreateInsumo extends CreateRecord
{
    protected static string $resource = InsumoResource::class;

    protected function afterCreate(): void
    {
        $sugestao = SugestorEmbalagem::sugerir($this->record->nome);

        if (! ($this->data['criar_embalagem_sugerida'] ?? false) || $sugestao === null
            || $sugestao->unidade->base() !== $this->record->unidade_base) {
            return;
        }

        $this->record->embalagens()->create([
            'nome' => $sugestao->nome,
            'marca' => filled($this->data['marca_embalagem'] ?? null) ? trim($this->data['marca_embalagem']) : null,
            'quantidade_contida' => $sugestao->quantidade,
            'unidade_contida' => $sugestao->unidade,
            'padrao_compra' => true,
        ]);
    }

    protected function getRedirectUrl(): string
    {
        // Volta para a edição, onde ficam as embalagens
        return $this->getResource()::getUrl('edit', ['record' => $this->record]);
    }
}
