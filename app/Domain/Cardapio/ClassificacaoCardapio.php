<?php

namespace App\Domain\Cardapio;

/**
 * Quadrantes da matriz de engenharia de cardápio (popularidade × margem unitária).
 */
enum ClassificacaoCardapio: string
{
    case Estrela = 'estrela';
    case BurroDeCarga = 'burro_de_carga';
    case QuebraCabeca = 'quebra_cabeca';
    case Abacaxi = 'abacaxi';

    public static function de(bool $popular, bool $lucrativo): self
    {
        return match (true) {
            $popular && $lucrativo => self::Estrela,
            $popular => self::BurroDeCarga,
            $lucrativo => self::QuebraCabeca,
            default => self::Abacaxi,
        };
    }

    public function rotulo(): string
    {
        return match ($this) {
            self::Estrela => 'Estrela',
            self::BurroDeCarga => 'Burro de carga',
            self::QuebraCabeca => 'Quebra-cabeça',
            self::Abacaxi => 'Abacaxi',
        };
    }

    public function descricao(): string
    {
        return match ($this) {
            self::Estrela => 'Vende muito e dá boa margem. Manter a qualidade e destacar no cardápio.',
            self::BurroDeCarga => 'Vende muito, margem baixa. Rever porção/custo ou subir o preço com cuidado.',
            self::QuebraCabeca => 'Boa margem, vende pouco. Divulgar, sugerir no balcão, reposicionar.',
            self::Abacaxi => 'Vende pouco e dá pouca margem. Rever a receita ou tirar do cardápio.',
        };
    }

    public function cor(): string
    {
        return match ($this) {
            self::Estrela => 'success',
            self::BurroDeCarga => 'warning',
            self::QuebraCabeca => 'info',
            self::Abacaxi => 'danger',
        };
    }
}
