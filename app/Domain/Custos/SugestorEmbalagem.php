<?php

namespace App\Domain\Custos;

/**
 * Lê a embalagem descrita no nome do insumo ("… CX 400 UN" → Caixa = 400 un). Só sugere; o usuário confirma.
 */
final class SugestorEmbalagem
{
    private const PADRAO = '/(?<![\p{L}\d])(CX|CAIXA|PT|PCT|PC|PACOTE|FD|FARDO)\s*(?:C\/\s*|COM\s+)?(\d+(?:[.,]\d+)?)\s*(UN|UND|UNID|FL|FLS|KG|G|ML|L)(?![\p{L}\d])/iu';

    private const EMBALAGENS = [
        'CX' => 'Caixa', 'CAIXA' => 'Caixa',
        'PT' => 'Pacote', 'PCT' => 'Pacote', 'PC' => 'Pacote', 'PACOTE' => 'Pacote',
        'FD' => 'Fardo', 'FARDO' => 'Fardo',
    ];

    private const UNIDADES = [
        'UN' => Unidade::Un, 'UND' => Unidade::Un, 'UNID' => Unidade::Un, 'FL' => Unidade::Un, 'FLS' => Unidade::Un,
        'G' => Unidade::G, 'KG' => Unidade::Kg, 'ML' => Unidade::Ml, 'L' => Unidade::L,
    ];

    public static function sugerir(string $nome): ?SugestaoEmbalagem
    {
        if (! preg_match(self::PADRAO, $nome, $m)) {
            return null;
        }

        return new SugestaoEmbalagem(
            nome: self::EMBALAGENS[mb_strtoupper($m[1])],
            quantidade: str_replace(',', '.', $m[2]),
            unidade: self::UNIDADES[mb_strtoupper($m[3])],
        );
    }
}
