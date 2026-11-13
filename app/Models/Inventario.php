<?php

namespace App\Models;

use App\Domain\Estoque\StatusInventario;
use App\Models\Concerns\RegistraAtividade;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * Contagem física do estoque no fim do dia. Fechar/reabrir passa pelo EstoqueService.
 */
#[Fillable(['data', 'observacoes'])]
class Inventario extends Model
{
    use RegistraAtividade;

    protected $attributes = [
        'status' => 'aberto',
    ];

    protected static function booted(): void
    {
        static::updating(function (Inventario $inventario) {
            if ($inventario->getRawOriginal('status') === StatusInventario::Fechado->value && $inventario->isDirty('data')) {
                throw new LogicException('Inventário fechado não pode mudar de data; reabra-o antes.');
            }
        });

        static::deleting(function (Inventario $inventario) {
            if ($inventario->fechado()) {
                throw new LogicException('Inventário fechado não pode ser excluído; reabra-o antes.');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'data' => 'date',
            'status' => StatusInventario::class,
            'fechado_em' => 'datetime',
        ];
    }

    /** @return HasMany<InventarioItem, $this> */
    public function itens(): HasMany
    {
        return $this->hasMany(InventarioItem::class);
    }

    public function fechado(): bool
    {
        return $this->status === StatusInventario::Fechado;
    }

    public function rotulo(): string
    {
        return 'Inventário de '.$this->data->format('d/m/Y');
    }
}
