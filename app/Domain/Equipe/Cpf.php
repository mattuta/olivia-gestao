<?php

namespace App\Domain\Equipe;

final class Cpf
{
    /** Só os dígitos: "123.456.789-09" → "12345678909". */
    public static function digitos(string $cpf): string
    {
        return preg_replace('/\D/', '', $cpf);
    }

    /** 11 dígitos, não todos iguais, e os dois dígitos verificadores (módulo 11) conferem. */
    public static function valido(string $cpf): bool
    {
        $cpf = self::digitos($cpf);

        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }

        foreach ([9, 10] as $posicao) {
            $soma = 0;
            for ($i = 0; $i < $posicao; $i++) {
                $soma += (int) $cpf[$i] * ($posicao + 1 - $i);
            }

            $digito = ($soma * 10) % 11 % 10;
            if ($digito !== (int) $cpf[$posicao]) {
                return false;
            }
        }

        return true;
    }

    /** "12345678909" → "123.456.789-09" */
    public static function formatado(string $cpf): string
    {
        $cpf = self::digitos($cpf);

        return strlen($cpf) === 11
            ? substr($cpf, 0, 3).'.'.substr($cpf, 3, 3).'.'.substr($cpf, 6, 3).'-'.substr($cpf, 9)
            : $cpf;
    }
}
