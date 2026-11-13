<?php

namespace App\Models;

use App\Domain\Custos\DadosCustoAdicional;
use App\Models\Concerns\RegistraAtividade;
use App\Services\CustoFichaService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('custos_adicionais')]
#[Fillable(['produto_id', 'descricao', 'valor', 'entra_no_cmv'])]
class CustoAdicional extends Model
{
    use RegistraAtividade;

    protected static function booted(): void
    {
        static::saved(fn () => app(CustoFichaService::class)->recalcularProdutos());
        static::deleted(fn () => app(CustoFichaService::class)->recalcularProdutos());
    }

    protected function casts(): array
    {
        return [
            'valor' => 'decimal:4',
            'entra_no_cmv' => 'boolean',
        ];
    }

    /** @return BelongsTo<Produto, $this> */
    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class);
    }

    public function paraDados(): DadosCustoAdicional
    {
        return new DadosCustoAdicional($this->descricao, $this->valor, $this->entra_no_cmv ?? true);
    }

    /** Como aparece no registro de ações. */
    public function descricaoNoRegistro(): string
    {
        return 'Custo adicional “'.$this->descricao.'” de '.($this->produto?->nome ?? 'produto '.$this->produto_id);
    }
}
