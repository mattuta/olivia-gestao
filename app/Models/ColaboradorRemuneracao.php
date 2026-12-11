<?php

namespace App\Models;

use App\Domain\Equipe\DadosRemuneracao;
use App\Domain\Equipe\FormaRemuneracao;
use App\Models\Concerns\RegistraAtividade;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('colaborador_remuneracoes')]
#[Fillable(['colaborador_id', 'forma', 'valor', 'encargos_percentual', 'vigencia_inicio', 'vigencia_fim'])]
class ColaboradorRemuneracao extends Model
{
    use RegistraAtividade;

    protected $attributes = [
        'encargos_percentual' => '0',
    ];

    protected function casts(): array
    {
        return [
            'forma' => FormaRemuneracao::class,
            'valor' => 'decimal:2',
            'encargos_percentual' => 'decimal:4',
            'vigencia_inicio' => 'date',
            'vigencia_fim' => 'date',
        ];
    }

    /** @return BelongsTo<Colaborador, $this> */
    public function colaborador(): BelongsTo
    {
        return $this->belongsTo(Colaborador::class);
    }

    /** Como aparece no registro de ações. */
    public function descricaoNoRegistro(): string
    {
        return 'Remuneração de “'.($this->colaborador?->nome ?? 'colaborador '.$this->colaborador_id).'”';
    }

    public function paraDados(): DadosRemuneracao
    {
        return new DadosRemuneracao(
            forma: $this->forma,
            valor: (string) $this->valor,
            encargos: (string) $this->encargos_percentual,
            vigenciaInicio: $this->vigencia_inicio->toDateTimeImmutable(),
            vigenciaFim: $this->vigencia_fim?->toDateTimeImmutable(),
        );
    }
}
