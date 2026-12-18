<?php

namespace App\Models;

use App\Domain\Indices\DadosMeioPagamento;
use App\Domain\Indices\ModalidadePagamento;
use App\Models\Concerns\RegistraAtividade;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Meio de pagamento com taxa e participação estimada no faturamento (frações).
 * A modalidade diz por onde entra (débito, crédito, Pix… ou fora da maquininha), para o comparador de maquininhas.
 */
#[Table('meios_pagamento')]
#[Fillable(['nome', 'taxa_percentual', 'participacao_estimada', 'ativo', 'modalidade'])]
class MeioPagamento extends Model
{
    use RegistraAtividade;

    protected static function booted(): void
    {
        static::creating(function (MeioPagamento $meio) {
            $meio->modalidade ??= ModalidadePagamento::pelaNome((string) $meio->nome);
        });
    }

    protected function casts(): array
    {
        return [
            'modalidade' => ModalidadePagamento::class,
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
