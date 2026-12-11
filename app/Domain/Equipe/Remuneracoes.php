<?php

namespace App\Domain\Equipe;

use DateTimeInterface;

/**
 * Remunerações de um colaborador ao longo do tempo: uma linha por vigência, sem sobreposição.
 */
final class Remuneracoes
{
    /** @param  list<DadosRemuneracao>  $linhas */
    public static function vigente(array $linhas, DateTimeInterface $data): ?DadosRemuneracao
    {
        foreach ($linhas as $linha) {
            if ($linha->vigenteEm($data)) {
                return $linha;
            }
        }

        return null;
    }

    /**
     * Primeiro par de linhas com vigências que se cruzam (índices na ordem recebida), ou null.
     *
     * @param  list<DadosRemuneracao>  $linhas
     * @return ?array{int, int}
     */
    public static function sobreposicao(array $linhas): ?array
    {
        foreach ($linhas as $i => $a) {
            foreach ($linhas as $j => $b) {
                if ($j <= $i) {
                    continue;
                }

                // [início, fim] se cruzam quando cada um começa antes do fim do outro (fim null = sem fim)
                $aComecaAntes = $b->vigenciaFim === null || $a->vigenciaInicio->format('Y-m-d') <= $b->vigenciaFim->format('Y-m-d');
                $bComecaAntes = $a->vigenciaFim === null || $b->vigenciaInicio->format('Y-m-d') <= $a->vigenciaFim->format('Y-m-d');

                if ($aComecaAntes && $bComecaAntes) {
                    return [$i, $j];
                }
            }
        }

        return null;
    }
}
