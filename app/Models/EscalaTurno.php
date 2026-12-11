<?php

namespace App\Models;

use App\Domain\Equipe\DadosTurno;
use App\Domain\Equipe\Presenca;
use App\Domain\Equipe\Turnos;
use App\Models\Concerns\RegistraAtividade;
use App\Models\Concerns\TravaMesPago;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Turno da escala com o ponto: presença null = a conferir; horas reais null = as da escala.
 */
#[Table('escala_turnos')]
#[Fillable(['colaborador_id', 'data', 'inicio', 'fim', 'intervalo_minutos', 'presenca', 'horas_reais', 'observacao'])]
class EscalaTurno extends Model
{
    use RegistraAtividade;
    use TravaMesPago;

    protected $attributes = [
        'intervalo_minutos' => 0,
    ];

    protected function casts(): array
    {
        return [
            'data' => 'date',
            'intervalo_minutos' => 'integer',
            'horas' => 'decimal:2',
            'presenca' => Presenca::class,
            'horas_reais' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        // horas da escala sempre calculadas do horário (o ponto corrige em horas reais)
        static::saving(function (EscalaTurno $turno) {
            $turno->horas = (string) Turnos::horas($turno->inicio, $turno->fim, (int) $turno->intervalo_minutos);
        });
    }

    /** @return BelongsTo<Colaborador, $this> */
    public function colaborador(): BelongsTo
    {
        return $this->belongsTo(Colaborador::class);
    }

    public function horasTrabalhadas(): string
    {
        return (string) ($this->horas_reais ?? $this->horas);
    }

    public function paraDados(): DadosTurno
    {
        return new DadosTurno($this->data->toDateTimeImmutable(), $this->presenca, $this->horasTrabalhadas());
    }

    /** "08:00–14:00" */
    public function horario(): string
    {
        return $this->inicio.'–'.$this->fim;
    }

    /** Como aparece no registro de ações. */
    public function descricaoNoRegistro(): string
    {
        return 'Turno de “'.($this->colaborador?->nome ?? 'colaborador '.$this->colaborador_id).'” em '.$this->data?->format('d/m/Y');
    }
}
