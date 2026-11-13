<?php

namespace App\Models;

use App\Domain\Indices\DadosPagamentoConta;
use App\Models\Concerns\RegistraAtividade;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pagamento de uma conta fixa numa competência ("2026-11"); um por conta e mês.
 */
#[Table('pagamentos_contas')]
#[Fillable(['conta_fixa_id', 'competencia', 'data', 'valor', 'observacoes'])]
class PagamentoConta extends Model
{
    use RegistraAtividade;

    protected function casts(): array
    {
        return [
            'data' => 'date',
            'valor' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<ContaFixa, $this> */
    public function contaFixa(): BelongsTo
    {
        return $this->belongsTo(ContaFixa::class);
    }

    public function paraDados(): DadosPagamentoConta
    {
        return new DadosPagamentoConta($this->conta_fixa_id, $this->competencia, $this->data->toDateString(), (string) $this->valor);
    }

    /** Como aparece no registro de ações. */
    public function descricaoNoRegistro(): string
    {
        return 'Pagamento de '.($this->contaFixa?->nome ?? 'conta '.$this->conta_fixa_id).' ('.$this->competencia.')';
    }
}
