<?php

namespace App\Models\Concerns;

use App\Models\ColaboradorPagamento;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Turno ou lançamento de um mês com pagamento fechado não muda: reabra o pagamento antes (fase 21c).
 */
trait TravaMesPago
{
    public static function bootTravaMesPago(): void
    {
        static::saving(function (Model $model) {
            self::conferirMesAberto($model->colaborador_id, $model->data);

            if ($model->exists && ($model->isDirty('data') || $model->isDirty('colaborador_id'))) {
                self::conferirMesAberto($model->getOriginal('colaborador_id'), $model->getOriginal('data'));
            }
        });

        static::deleting(fn (Model $model) => self::conferirMesAberto($model->getOriginal('colaborador_id'), $model->getOriginal('data')));
    }

    private static function conferirMesAberto(?int $colaboradorId, mixed $data): void
    {
        if ($colaboradorId === null || $data === null) {
            return;
        }

        $competencia = substr(is_string($data) ? $data : $data->format('Y-m-d'), 0, 7);

        if (ColaboradorPagamento::query()->where('colaborador_id', $colaboradorId)->where('competencia', $competencia)->exists()) {
            [$ano, $mes] = explode('-', $competencia);

            throw new LogicException("O pagamento de {$mes}/{$ano} já foi fechado: reabra o pagamento para mudar.");
        }
    }
}
