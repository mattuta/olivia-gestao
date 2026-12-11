<?php

namespace App\Domain\Equipe;

/**
 * Regras do login simples (fase 21b): usuário ou e-mail no mesmo campo, e o PIN do PDV.
 */
final class Acesso
{
    /** Usuário: 3 a 30 caracteres, letras minúsculas sem acento, números, ponto, hífen ou sublinhado. */
    public const FORMATO_USUARIO = '/^[a-z0-9._-]{3,30}$/';

    /** PIN: 4 a 6 dígitos. */
    public const FORMATO_PIN = '/^\d{4,6}$/';

    /** " Ana.Souza " → "ana.souza" */
    public static function normalizarUsuario(string $usuario): string
    {
        return mb_strtolower(trim($usuario));
    }

    /**
     * Com "@" é e-mail; senão, usuário.
     *
     * @return array{string, string} [coluna, valor]
     */
    public static function identificar(string $login): array
    {
        $login = trim($login);

        return str_contains($login, '@')
            ? ['email', $login]
            : ['usuario', self::normalizarUsuario($login)];
    }

    public static function usuarioValido(string $usuario): bool
    {
        return preg_match(self::FORMATO_USUARIO, self::normalizarUsuario($usuario)) === 1;
    }

    public static function pinValido(string $pin): bool
    {
        return preg_match(self::FORMATO_PIN, $pin) === 1;
    }
}
