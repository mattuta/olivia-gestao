<?php

namespace App\Models;

use App\Domain\Equipe\DadosLancamento;
use App\Domain\Equipe\TipoLancamento;
use App\Models\Concerns\RegistraAtividade;
use App\Models\Concerns\TravaMesPago;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Extra (+) ou desconto (−) avulso no pagamento do mês: bônus, transporte, adiantamento, vale.
 */
#[Table('colaborador_lancamentos')]
#[Fillable(['colaborador_id', 'data', 'tipo', 'descricao', 'valor'])]
class ColaboradorLancamento extends Model
{
    use RegistraAtividade;
    use TravaMesPago;

    protected function casts(): array
    {
        return [
            'data' => 'date',
            'tipo' => TipoLancamento::class,
            'valor' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Colaborador, $this> */
    public function colaborador(): BelongsTo
    {
        return $this->belongsTo(Colaborador::class);
    }

    public function paraDados(): DadosLancamento
    {
        return new DadosLancamento($this->tipo, $this->descricao, (string) $this->valor);
    }

    /** Como aparece no registro de ações. */
    public function descricaoNoRegistro(): string
    {
        return 'Lançamento “'.$this->descricao.'” de '.($this->colaborador?->nome ?? 'colaborador '.$this->colaborador_id);
    }
}
