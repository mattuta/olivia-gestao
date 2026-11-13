<?php

namespace App\Models;

use App\Domain\Indices\DadosContaFixa;
use App\Domain\Indices\DadosVencimentoConta;
use App\Domain\Indices\Recorrencia;
use App\Models\Concerns\RegistraAtividade;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * Conta fixa com vigência (valores que mudam ao longo do tempo viram linhas com vigências diferentes).
 */
#[Table('contas_fixas')]
#[Fillable(['nome', 'categoria', 'valor', 'recorrencia', 'vigencia_inicio', 'vigencia_fim', 'ativo', 'observacoes', 'dia_vencimento', 'mes_vencimento', 'dia_desconto', 'valor_com_desconto'])]
class ContaFixa extends Model
{
    use RegistraAtividade;

    public const CATEGORIAS = ['Ocupação', 'Impostos', 'Utilidades', 'Pessoas', 'Serviços', 'Marketing', 'Manutenção', 'Outros'];

    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'recorrencia' => Recorrencia::class,
            'vigencia_inicio' => 'date',
            'vigencia_fim' => 'date',
            'ativo' => 'boolean',
            'dia_vencimento' => 'integer',
            'mes_vencimento' => 'integer',
            'dia_desconto' => 'integer',
            'valor_com_desconto' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (ContaFixa $conta) {
            if ($conta->pagamentos()->exists()) {
                throw new LogicException('Conta com pagamento registrado não pode ser excluída: encerre a vigência ou desative.');
            }
        });
    }

    /** @return HasMany<PagamentoConta, $this> */
    public function pagamentos(): HasMany
    {
        return $this->hasMany(PagamentoConta::class);
    }

    public function paraDados(): DadosContaFixa
    {
        return new DadosContaFixa(
            nome: $this->nome,
            categoria: $this->categoria,
            valor: (string) $this->valor,
            recorrencia: $this->recorrencia,
            vigenciaInicio: $this->vigencia_inicio->toDateTimeImmutable(),
            vigenciaFim: $this->vigencia_fim?->toDateTimeImmutable(),
        );
    }

    public function paraVencimento(): DadosVencimentoConta
    {
        return new DadosVencimentoConta(
            id: $this->id,
            conta: $this->paraDados(),
            diaVencimento: $this->dia_vencimento,
            mesVencimento: $this->mes_vencimento,
            diaDesconto: $this->dia_desconto,
            valorComDesconto: $this->valor_com_desconto === null ? null : (string) $this->valor_com_desconto,
        );
    }
}
