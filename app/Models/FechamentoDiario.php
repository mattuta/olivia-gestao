<?php

namespace App\Models;

use App\Domain\Indices\DadosFechamento;
use App\Models\Concerns\RegistraAtividade;
use App\Services\AcompanhamentoService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lançamento do fim do dia: faturamento, atendimentos, meios de pagamento, vendas por produto e sobras.
 */
#[Table('fechamentos_diarios')]
#[Fillable(['data', 'faturamento_total', 'num_vendas', 'horas_abertas', 'observacoes'])]
class FechamentoDiario extends Model
{
    use RegistraAtividade;

    protected static function booted(): void
    {
        // Mudou a data: refaz o mix do mês antigo e do novo
        static::updated(function (FechamentoDiario $fechamento) {
            if ($fechamento->wasChanged('data')) {
                app(AcompanhamentoService::class)->sincronizarMix($fechamento->getOriginal('data'));
                app(AcompanhamentoService::class)->sincronizarMix($fechamento->data);
            }
        });

        static::deleted(fn (FechamentoDiario $fechamento) => app(AcompanhamentoService::class)->sincronizarMix($fechamento->data));
    }

    protected function casts(): array
    {
        return [
            'data' => 'date',
            'faturamento_total' => 'decimal:2',
            'num_vendas' => 'integer',
            'horas_abertas' => 'decimal:2',
        ];
    }

    /** @return HasMany<FechamentoPagamento, $this> */
    public function pagamentos(): HasMany
    {
        return $this->hasMany(FechamentoPagamento::class);
    }

    /** @return HasMany<FechamentoVenda, $this> */
    public function vendas(): HasMany
    {
        return $this->hasMany(FechamentoVenda::class);
    }

    /** @return HasMany<ProducaoSobra, $this> */
    public function sobras(): HasMany
    {
        return $this->hasMany(ProducaoSobra::class);
    }

    public function paraDados(): DadosFechamento
    {
        return new DadosFechamento(
            data: $this->data->toDateTimeImmutable(),
            faturamento: (string) $this->faturamento_total,
            numVendas: $this->num_vendas,
            horasAbertas: $this->horas_abertas === null ? null : (string) $this->horas_abertas,
        );
    }
}
