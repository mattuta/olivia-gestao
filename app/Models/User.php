<?php

namespace App\Models;

use App\Domain\Equipe\Acesso;
use App\Models\Concerns\RegistraAtividade;
use App\Support\Perfil;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use LogicException;

#[Fillable(['name', 'email', 'usuario', 'password', 'pin', 'perfil', 'ativo'])]
#[Hidden(['password', 'pin', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    use RegistraAtividade;

    /** Novo usuário sem perfil informado é dono (o primeiro, criado pelo seeder). */
    protected $attributes = [
        'perfil' => 'dono',
        'ativo' => true,
    ];

    protected static function booted(): void
    {
        // Usuário em minúsculas; vazio vira null (a coluna é única). E-mail vazio também.
        static::saving(function (User $usuario) {
            $usuario->usuario = filled($usuario->usuario) ? Acesso::normalizarUsuario($usuario->usuario) : null;
            $usuario->email = filled($usuario->email) ? $usuario->email : null;
        });

        // Sempre sobra pelo menos um dono ativo (senão ninguém administra o sistema)
        static::updating(function (User $usuario) {
            $deixaDeSerDono = $usuario->getOriginal('perfil') === Perfil::Dono
                && ($usuario->perfil !== Perfil::Dono || ! $usuario->ativo);

            if ($deixaDeSerDono && ! static::outroDonoAtivo($usuario)) {
                throw new LogicException('Precisa haver pelo menos um dono ativo.');
            }
        });

        static::deleting(function (User $usuario) {
            if ($usuario->ehDono() && $usuario->ativo && ! static::outroDonoAtivo($usuario)) {
                throw new LogicException('Precisa haver pelo menos um dono ativo.');
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'pin' => 'hashed',
            'perfil' => Perfil::class,
            'ativo' => 'boolean',
        ];
    }

    /** Usuário desativado não entra (o histórico dele continua no registro de ações). */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->ativo;
    }

    /** Pode trocar de operador no PDV com PIN. */
    public function temPin(): bool
    {
        return filled($this->pin);
    }

    /** @return HasOne<Colaborador, $this> */
    public function colaborador(): HasOne
    {
        return $this->hasOne(Colaborador::class);
    }

    public function ehDono(): bool
    {
        return $this->perfil === Perfil::Dono;
    }

    public static function outroDonoAtivo(User $usuario): bool
    {
        return static::query()->where('perfil', Perfil::Dono)->where('ativo', true)->whereKeyNot($usuario->getKey())->exists();
    }
}
