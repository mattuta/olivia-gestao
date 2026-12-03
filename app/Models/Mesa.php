<?php

namespace App\Models;

use App\Domain\Vendas\MapaSalao;
use App\Domain\Vendas\StatusVenda;
use App\Domain\Vendas\VendaInvalida;
use App\Models\Concerns\RegistraAtividade;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Mesa do mapa do salão (fase 19d). Só cadastro e reserva do dia: a conta continua ligada
 * pelo número (`vendas.mesa`), então mesa avulsa (fora do cadastro) também funciona.
 */
#[Table('mesas')]
#[Fillable(['numero', 'area', 'lugares', 'ordem', 'ativo', 'reserva_nome', 'reserva_em', 'reserva_obs'])]
class Mesa extends Model
{
    use RegistraAtividade;

    protected function casts(): array
    {
        return [
            'lugares' => 'integer',
            'ordem' => 'integer',
            'ativo' => 'boolean',
            'reserva_em' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Mesa $mesa) {
            $mesa->numero = MapaSalao::normalizarNumero((string) $mesa->numero);
            $mesa->area = filled($mesa->area) ? trim(preg_replace('/\s+/', ' ', $mesa->area)) : null;

            if (static::numeroEmUso($mesa->numero, $mesa->exists ? $mesa->id : null)) {
                throw VendaInvalida::mesaJaCadastrada($mesa->numero);
            }

            // mesa com conta aberta não muda de número (a conta ficaria fora do mapa)
            if ($mesa->exists && $mesa->isDirty('numero') && static::temContaAberta($mesa->getOriginal('numero'))) {
                throw VendaInvalida::mesaOcupada($mesa->getOriginal('numero'));
            }
        });

        static::creating(function (Mesa $mesa) {
            if (! $mesa->ordem) {
                $mesa->ordem = (int) static::query()->max('ordem') + 1;
            }
        });

        static::deleting(function (Mesa $mesa) {
            if (static::temContaAberta($mesa->getOriginal('numero'))) {
                throw VendaInvalida::mesaOcupada($mesa->getOriginal('numero'));
            }
        });
    }

    /** @param  Builder<Mesa>  $query */
    public function scopeDoNumero(Builder $query, string $numero): void
    {
        $query->whereRaw('lower(numero) = ?', [mb_strtolower(MapaSalao::normalizarNumero($numero))]);
    }

    public static function numeroEmUso(string $numero, ?int $exceto = null): bool
    {
        return static::query()->doNumero($numero)->when($exceto, fn ($query) => $query->whereKeyNot($exceto))->exists();
    }

    public static function temContaAberta(string $numero): bool
    {
        return Venda::query()
            ->where('status', StatusVenda::Aberta)
            ->whereRaw('lower(mesa) = ?', [mb_strtolower($numero)])
            ->exists();
    }

    public function reservaDeHoje(): bool
    {
        return MapaSalao::reservaValida($this->reserva_em, now());
    }

    public function descricaoNoRegistro(): string
    {
        return "Mesa {$this->numero}";
    }
}
