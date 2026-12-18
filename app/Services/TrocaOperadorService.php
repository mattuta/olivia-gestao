<?php

namespace App\Services;

use App\Domain\Equipe\Acesso;
use App\Models\RegistroAtividade;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use LogicException;

/**
 * Troca de operador no PDV com PIN (fase 21b): só num aparelho já logado; 5 tentativas por minuto na sessão
 * e 10 a cada 15 minutos por operador (em qualquer sessão: abrir sessões novas não dá mais chances contra um PIN).
 */
class TrocaOperadorService
{
    public const TENTATIVAS = 5;

    public const TENTATIVAS_POR_OPERADOR = 10;

    public const BLOQUEIO_OPERADOR_SEGUNDOS = 900;

    /** @return Collection<int, User> ativos com PIN, menos quem está logado */
    public function operadores(User $atual): Collection
    {
        return User::query()
            ->with('colaborador')
            ->where('ativo', true)
            ->whereNotNull('pin')
            ->whereKeyNot($atual->getKey())
            ->orderBy('name')
            ->get();
    }

    public function trocar(int $userId, string $pin): User
    {
        $chave = 'troca-operador:'.session()->getId();
        $chaveOperador = 'troca-operador-alvo:'.$userId;

        foreach ([$chave => self::TENTATIVAS, $chaveOperador => self::TENTATIVAS_POR_OPERADOR] as $limite => $tentativas) {
            if (RateLimiter::tooManyAttempts($limite, $tentativas)) {
                throw new LogicException('Muitas tentativas. Espere '.RateLimiter::availableIn($limite).' segundos.');
            }
        }

        $operador = User::query()->where('ativo', true)->whereNotNull('pin')->find($userId);

        if ($operador === null || ! Acesso::pinValido($pin) || ! Hash::check($pin, $operador->pin)) {
            RateLimiter::hit($chave);
            RateLimiter::hit($chaveOperador, self::BLOQUEIO_OPERADOR_SEGUNDOS);
            RegistroAtividade::registrar('falha_login', 'PIN errado na troca de operador para “'.($operador?->name ?? '?').'”', userId: $operador?->getKey());

            throw new LogicException('PIN errado.');
        }

        RateLimiter::clear($chave);
        RateLimiter::clear($chaveOperador);

        Filament::auth()->login($operador);
        session()->regenerate();
        // O AuthenticateSession compara a senha guardada na sessão com a do usuário logado: atualiza para o novo operador
        session()->put('password_hash_'.Auth::getDefaultDriver(), Filament::auth()->hashPasswordForCookie($operador->getAuthPassword()));

        return $operador;
    }
}
