<?php

namespace App\Domain\Compras;

use App\Domain\Custos\SugestorEmbalagem;
use App\Domain\Custos\Unidade;

/**
 * Sugere o cadastro de um insumo novo a partir da descrição e da unidade do item do cupom. Só sugere; o usuário confirma.
 *
 * 1. Embalagem no nome ("FORMA … PCT 100 UN" → Pacote = 100 un), como no cadastro de insumo.
 * 2. Vendido a peso ou volume (unidade KG, G, L, ML) → Quilo = 1 kg, Litro = 1 l…
 * 3. Medida no nome ("CAFE 500G", "COBERTURA 1,01 KG") → embalagem da unidade do cupom (PCT → Pacote) com essa medida.
 * 4. Sem medida → embalagem da unidade do cupom = 1 un.
 */
final class SugestorInsumoCupom
{
    private const MEDIDA = '/(?<![\p{L}\d])(\d+(?:[.,]\d+)?)\s*(KG|G|GR|GRS|ML|L|LT|LTS)(?![\p{L}\d])/iu';

    private const UNIDADES_MEDIDA = [
        'KG' => Unidade::Kg, 'G' => Unidade::G, 'GR' => Unidade::G, 'GRS' => Unidade::G,
        'ML' => Unidade::Ml, 'L' => Unidade::L, 'LT' => Unidade::L, 'LTS' => Unidade::L,
    ];

    private const A_GRANEL = [
        'KG' => ['Quilo', Unidade::Kg], 'G' => ['Grama', Unidade::G],
        'L' => ['Litro', Unidade::L], 'ML' => ['Mililitro', Unidade::Ml],
    ];

    private const EMBALAGENS = [
        'PCT' => 'Pacote', 'PC' => 'Pacote', 'PT' => 'Pacote', 'PACOTE' => 'Pacote',
        'CX' => 'Caixa', 'CAIXA' => 'Caixa', 'FD' => 'Fardo', 'FDO' => 'Fardo', 'FARDO' => 'Fardo',
        'SC' => 'Saco', 'SACO' => 'Saco', 'LT' => 'Lata', 'LATA' => 'Lata', 'GF' => 'Garrafa', 'GARRAFA' => 'Garrafa',
        'BD' => 'Balde', 'BALDE' => 'Balde', 'POTE' => 'Pote', 'FR' => 'Frasco', 'FRASCO' => 'Frasco',
        'DP' => 'Display', 'BJ' => 'Bandeja', 'ROLO' => 'Rolo', 'RL' => 'Rolo',
    ];

    public static function sugerir(string $descricao, string $unidadeCupom): SugestaoInsumoCupom
    {
        $unidadeCupom = mb_strtoupper(trim($unidadeCupom));

        if ($sugestao = SugestorEmbalagem::sugerir($descricao)) {
            return new SugestaoInsumoCupom($sugestao->unidade->base(), $sugestao->nome, $sugestao->quantidade, $sugestao->unidade);
        }

        if (isset(self::A_GRANEL[$unidadeCupom])) {
            [$nome, $unidade] = self::A_GRANEL[$unidadeCupom];

            return new SugestaoInsumoCupom($unidade->base(), $nome, '1', $unidade);
        }

        $embalagem = self::EMBALAGENS[$unidadeCupom] ?? 'Unidade';

        if (preg_match(self::MEDIDA, $descricao, $medida)) {
            $unidade = self::UNIDADES_MEDIDA[mb_strtoupper($medida[2])];

            return new SugestaoInsumoCupom($unidade->base(), $embalagem, str_replace(',', '.', $medida[1]), $unidade);
        }

        return new SugestaoInsumoCupom(Unidade::Un, $embalagem, '1', Unidade::Un);
    }
}
