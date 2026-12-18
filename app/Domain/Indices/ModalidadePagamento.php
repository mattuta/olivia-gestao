<?php

namespace App\Domain\Indices;

/**
 * Como o dinheiro entra: pelas modalidades da maquininha (cada uma com a sua taxa) ou fora dela (dinheiro, Pix na chave).
 */
enum ModalidadePagamento: string
{
    case Debito = 'debito';
    case Credito = 'credito';
    case Parcelado = 'parcelado';
    case Pix = 'pix';
    case Fora = 'fora';

    public function rotulo(): string
    {
        return match ($this) {
            self::Debito => 'Débito',
            self::Credito => 'Crédito à vista',
            self::Parcelado => 'Crédito parcelado',
            self::Pix => 'Pix na maquininha',
            self::Fora => 'Fora da maquininha (dinheiro, Pix na chave)',
        };
    }

    /** @return list<self> as que têm taxa na maquininha */
    public static function daMaquininha(): array
    {
        return [self::Debito, self::Credito, self::Parcelado, self::Pix];
    }

    /** Palpite pelo nome do meio de pagamento ("Cartão de débito" → débito; "Dinheiro" → fora). */
    public static function pelaNome(string $nome): self
    {
        $nome = mb_strtolower($nome);

        return match (true) {
            str_contains($nome, 'débito') || str_contains($nome, 'debito') => self::Debito,
            str_contains($nome, 'parcel') => self::Parcelado,
            str_contains($nome, 'crédito') || str_contains($nome, 'credito') => self::Credito,
            str_contains($nome, 'pix') => self::Pix,
            default => self::Fora,
        };
    }
}
