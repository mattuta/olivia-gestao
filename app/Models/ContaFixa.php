<?php

namespace App\Models;

use App\Domain\Indices\DadosContaFixa;
use App\Domain\Indices\Recorrencia;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Conta fixa com vigência (valores que mudam ao longo do tempo viram linhas com vigências diferentes).
 */
#[Table('contas_fixas')]
#[Fillable(['nome', 'categoria', 'valor', 'recorrencia', 'vigencia_inicio', 'vigencia_fim', 'ativo', 'observacoes'])]
class ContaFixa extends Model
{
    public const CATEGORIAS = ['Ocupação', 'Impostos', 'Utilidades', 'Pessoas', 'Serviços', 'Marketing', 'Manutenção', 'Outros'];

    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'recorrencia' => Recorrencia::class,
            'vigencia_inicio' => 'date',
            'vigencia_fim' => 'date',
            'ativo' => 'boolean',
        ];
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
}
