<?php

namespace App\Models;

use App\Models\Concerns\RegistraAtividade;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Dinheiro que sai (sangria) ou entra (suprimento) na gaveta do caixa, fora das vendas.
 */
#[Table('caixa_movimentos')]
#[Fillable(['caixa_id', 'tipo', 'valor', 'motivo', 'user_id'])]
class CaixaMovimento extends Model
{
    use RegistraAtividade;

    public const SANGRIA = 'sangria';

    public const SUPRIMENTO = 'suprimento';

    public const TIPOS = [
        self::SANGRIA => 'Sangria',
        self::SUPRIMENTO => 'Suprimento',
    ];

    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
        ];
    }

    public function descricaoNoRegistro(): string
    {
        return (self::TIPOS[$this->tipo] ?? 'Movimento').' do caixa';
    }

    /** @return BelongsTo<Caixa, $this> */
    public function caixa(): BelongsTo
    {
        return $this->belongsTo(Caixa::class);
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
