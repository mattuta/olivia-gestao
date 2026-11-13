<?php

namespace App\Models;

use App\Domain\Indices\DadosEquipamento;
use App\Models\Concerns\RegistraAtividade;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Equipamento depreciado mês a mês durante a vida útil (entra nos custos fixos).
 */
#[Table('equipamentos')]
#[Fillable(['nome', 'valor_compra', 'data_aquisicao', 'vida_util_meses', 'entra_no_pe', 'observacoes'])]
class Equipamento extends Model
{
    use RegistraAtividade;

    protected function casts(): array
    {
        return [
            'valor_compra' => 'decimal:2',
            'data_aquisicao' => 'date',
            'vida_util_meses' => 'integer',
            'entra_no_pe' => 'boolean',
        ];
    }

    public function paraDados(): DadosEquipamento
    {
        return new DadosEquipamento(
            nome: $this->nome,
            valorCompra: (string) $this->valor_compra,
            dataAquisicao: $this->data_aquisicao->toDateTimeImmutable(),
            vidaUtilMeses: $this->vida_util_meses,
            entraNoPe: $this->entra_no_pe,
        );
    }
}
