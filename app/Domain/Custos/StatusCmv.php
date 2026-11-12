<?php

namespace App\Domain\Custos;

enum StatusCmv: string
{
    case Ok = 'ok';
    case AcimaDoAlvo = 'acima_do_alvo';
    case SemPreco = 'sem_preco';

    public function rotulo(): string
    {
        return match ($this) {
            self::Ok => 'ok',
            self::AcimaDoAlvo => 'acima do alvo',
            self::SemPreco => 'sem preço',
        };
    }

    public function cor(): string
    {
        return match ($this) {
            self::Ok => 'success',
            self::AcimaDoAlvo => 'danger',
            self::SemPreco => 'gray',
        };
    }
}
