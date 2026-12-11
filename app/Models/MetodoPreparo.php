<?php

namespace App\Models;

use App\Models\Concerns\RegistraAtividade;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use LogicException;

/**
 * Método de preparo do livreto de cafés (V60, B75, prensa francesa…): como é feito, características e história.
 * Só texto para o livreto; não entra em cálculo.
 */
#[Table('metodos_preparo')]
#[Fillable(['nome', 'subtitulo', 'descricao', 'historia', 'moagem', 'proporcao', 'tempo', 'temperatura', 'perfil', 'foto', 'ordem', 'ativo'])]
class MetodoPreparo extends Model
{
    use RegistraAtividade;

    /** Disco das fotos (public/uploads). */
    public const DISCO_FOTOS = 'fotos';

    /** Características curtas: coluna => rótulo, na ordem do livreto. */
    public const CARACTERISTICAS = [
        'moagem' => 'Moagem',
        'proporcao' => 'Proporção',
        'tempo' => 'Tempo',
        'temperatura' => 'Água',
        'perfil' => 'Na xícara',
    ];

    protected static function booted(): void
    {
        static::deleting(function (MetodoPreparo $metodo) {
            if ($metodo->experiencias()->exists()) {
                throw new LogicException("O método \"{$metodo->nome}\" está em cafés do mês e não pode ser excluído; desative-o.");
            }
        });

        // foto trocada ou método excluído: o arquivo antigo sai do disco
        static::updated(function (MetodoPreparo $metodo) {
            if ($metodo->wasChanged('foto') && filled($antiga = $metodo->getOriginal('foto'))) {
                Storage::disk(self::DISCO_FOTOS)->delete($antiga);
            }
        });

        static::deleted(function (MetodoPreparo $metodo) {
            if (filled($metodo->foto)) {
                Storage::disk(self::DISCO_FOTOS)->delete($metodo->foto);
            }
        });
    }

    public function urlFoto(): ?string
    {
        return filled($this->foto) ? asset('uploads/'.$this->foto) : null;
    }

    protected function casts(): array
    {
        return [
            'ordem' => 'integer',
            'ativo' => 'boolean',
        ];
    }

    /** @return HasMany<CafeExperiencia, $this> */
    public function experiencias(): HasMany
    {
        return $this->hasMany(CafeExperiencia::class);
    }

    /** @return array<string, string> rótulo => valor, só as características preenchidas */
    public function caracteristicas(): array
    {
        return collect(self::CARACTERISTICAS)
            ->filter(fn (string $rotulo, string $coluna) => filled($this->{$coluna}))
            ->mapWithKeys(fn (string $rotulo, string $coluna) => [$rotulo => $this->{$coluna}])
            ->all();
    }
}
