<?php

namespace App\Models;

use App\Models\Concerns\RegistraAtividade;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Item de cupom já associado: no próximo cupom do mesmo fornecedor (CNPJ) com o mesmo código,
 * a importação sugere a embalagem e a quantidade (qtd do cupom × fator), ou deixa o item de fora.
 */
#[Table('cupom_mapeamentos')]
#[Fillable(['cnpj', 'codigo', 'descricao', 'embalagem_id', 'fator', 'ignorar'])]
class CupomMapeamento extends Model
{
    use RegistraAtividade;

    protected function casts(): array
    {
        return [
            'fator' => 'decimal:6',
            'ignorar' => 'boolean',
        ];
    }

    /** @return BelongsTo<Embalagem, $this> */
    public function embalagem(): BelongsTo
    {
        return $this->belongsTo(Embalagem::class);
    }

    public function descricaoNoRegistro(): string
    {
        return 'De-para do cupom: '.$this->descricao;
    }
}
