<?php

namespace App\Support;

/**
 * Perfil de acesso. Dono vê tudo; colaborador só o dia a dia, sem custo, CMV, margem nem financeiro.
 */
enum Perfil: string
{
    case Dono = 'dono';
    case Colaborador = 'colaborador';

    public function rotulo(): string
    {
        return match ($this) {
            self::Dono => 'Dono',
            self::Colaborador => 'Colaborador',
        };
    }

    public function descricao(): string
    {
        return match ($this) {
            self::Dono => 'Acesso completo.',
            self::Colaborador => 'Dia a dia: fechamento (hoje e ontem), produção, receitas, compras, contagem de inventário e perdas; com o PDV ligado, vende e opera o caixa. Não vê custos nem financeiro.',
        };
    }
}
