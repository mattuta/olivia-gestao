<?php

namespace App\Models;

use App\Domain\Indices\DadosMeioPagamento;
use App\Models\Concerns\RegistraAtividade;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Meio de pagamento com taxa e participação estimada no faturamento (frações).
 */
#[Table('meios_pagamento')]
#[Fillable(['nome', 'taxa_percentual', 'participacao_estimada', 'ativo'])]
class MeioPagamento extends Model
{
    use RegistraAtividade;

    protected function casts(): array
    {
        return [
            'taxa_percentual' => 'decimal:4',
            'participacao_estimada' => 'decimal:4',
            'ativo' => 'boolean',
        ];
    }

    public function paraDados(): DadosMeioPagamento
    {
        return new DadosMeioPagamento($this->nome, (string) $this->taxa_percentual, (string) $this->participacao_estimada);
    }
}
