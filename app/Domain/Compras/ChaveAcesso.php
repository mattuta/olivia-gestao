<?php

namespace App\Domain\Compras;

/**
 * Chave de acesso de 44 dígitos da NF-e/NFC-e:
 * cUF(2) AAMM(4) CNPJ(14) modelo(2) série(3) número(9) tpEmis(1) código(8) DV(1).
 */
final readonly class ChaveAcesso
{
    private function __construct(public string $valor) {}

    public static function de(string $chave): self
    {
        $chave = preg_replace('/\D/', '', $chave);

        if (strlen($chave) !== 44 || self::digitoVerificador(substr($chave, 0, 43)) !== (int) $chave[43]) {
            throw CupomInvalido::chaveInvalida();
        }

        return new self($chave);
    }

    /** Lê a chave do link do QR code ("…/qrcode?p=CHAVE|2|1|1|HASH", "…/Captcha?Chave=CHAVE") ou da chave digitada. */
    public static function doLink(string $link): self
    {
        if (! preg_match('/(?<!\d)\d{44}(?!\d)/', preg_replace('/(?<=\d) (?=\d)/', '', $link), $encontrado)) {
            throw CupomInvalido::linkSemChave();
        }

        return self::de($encontrado[0]);
    }

    /** Módulo 11 com pesos 2 a 9 da direita para a esquerda; resto 0 ou 1 → 0. */
    public static function digitoVerificador(string $chave43): int
    {
        $soma = 0;
        $peso = 2;

        for ($i = strlen($chave43) - 1; $i >= 0; $i--) {
            $soma += (int) $chave43[$i] * $peso;
            $peso = $peso === 9 ? 2 : $peso + 1;
        }

        $resto = $soma % 11;

        return $resto < 2 ? 0 : 11 - $resto;
    }

    /** Código IBGE da UF do emitente (53 = DF). */
    public function uf(): string
    {
        return substr($this->valor, 0, 2);
    }

    public function cnpj(): string
    {
        return substr($this->valor, 6, 14);
    }

    public function modelo(): string
    {
        return substr($this->valor, 20, 2);
    }

    public function serie(): int
    {
        return (int) substr($this->valor, 22, 3);
    }

    public function numero(): int
    {
        return (int) substr($this->valor, 25, 9);
    }
}
