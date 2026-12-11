<?php

namespace App\Models;

use App\Models\Concerns\RegistraAtividade;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Café especial do mês (`mes` = "Y-m"), servido nos métodos das experiências. Só texto para o livreto.
 */
#[Table('cafes_especiais')]
#[Fillable(['mes', 'nome', 'produtor', 'regiao', 'variedade', 'processo', 'altitude', 'torra', 'notas', 'pontuacao', 'descricao', 'ordem'])]
class CafeEspecial extends Model
{
    use RegistraAtividade;

    /** Ficha do café: coluna => rótulo, na ordem do livreto. */
    public const FICHA = [
        'produtor' => 'Produtor',
        'regiao' => 'Região',
        'variedade' => 'Variedade',
        'processo' => 'Processo',
        'altitude' => 'Altitude',
        'torra' => 'Torra',
    ];

    protected function casts(): array
    {
        return [
            'pontuacao' => 'decimal:1',
            'ordem' => 'integer',
        ];
    }

    /** @return HasMany<CafeExperiencia, $this> */
    public function experiencias(): HasMany
    {
        return $this->hasMany(CafeExperiencia::class)->orderBy('ordem');
    }

    /** @return array<string, string> rótulo => valor, só os campos preenchidos */
    public function ficha(): array
    {
        return collect(self::FICHA)
            ->filter(fn (string $rotulo, string $coluna) => filled($this->{$coluna}))
            ->mapWithKeys(fn (string $rotulo, string $coluna) => [$rotulo => $this->{$coluna}])
            ->all();
    }
}
