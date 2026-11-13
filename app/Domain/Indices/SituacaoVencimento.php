<?php

namespace App\Domain\Indices;

enum SituacaoVencimento: string
{
    case Paga = 'paga';
    case ComDesconto = 'com_desconto';
    case VenceHoje = 'vence_hoje';
    case Vencida = 'vencida';
    case AVencer = 'a_vencer';
    case SemDia = 'sem_dia';

    public function rotulo(): string
    {
        return match ($this) {
            self::Paga => 'paga',
            self::ComDesconto => 'desconto disponível',
            self::VenceHoje => 'vence hoje',
            self::Vencida => 'vencida',
            self::AVencer => 'a vencer',
            self::SemDia => 'sem dia de vencimento',
        };
    }

    public function cor(): string
    {
        return match ($this) {
            self::Paga => 'success',
            self::ComDesconto => 'info',
            self::VenceHoje => 'warning',
            self::Vencida => 'danger',
            self::AVencer, self::SemDia => 'gray',
        };
    }
}
