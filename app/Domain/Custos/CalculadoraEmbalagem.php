<?php

namespace App\Domain\Custos;

use App\Support\Formato;
use Brick\Math\BigDecimal;

final class CalculadoraEmbalagem
{
    public const PROFUNDIDADE_MAXIMA = 3;

    /**
     * Conteúdo da embalagem em unidade base, ou null se ela (ou alguma filha) estiver pendente.
     *
     * @param  array<int|string, DadosEmbalagem>  $embalagens  todas as embalagens do insumo, indexadas por id
     */
    public static function conteudoBase(int|string $id, array $embalagens, Unidade $unidadeBase): ?BigDecimal
    {
        $cadeia = self::cadeia($id, $embalagens, $unidadeBase);

        $conteudo = BigDecimal::one();

        foreach ($cadeia as $embalagem) {
            if (! self::temQuantidade($embalagem)) {
                return null;
            }

            $conteudo = $conteudo->multipliedBy($embalagem->quantidadeContida);
        }

        return ConversorUnidade::paraBase($conteudo, end($cadeia)->unidadeContida, $unidadeBase);
    }

    /**
     * Frase de conferência para o formulário: "1 Caixa = 400 Sachês = 400 un".
     *
     * @param  array<int|string, DadosEmbalagem>  $embalagens
     */
    public static function fraseConferencia(int|string $id, array $embalagens, Unidade $unidadeBase): string
    {
        $embalagem = $embalagens[$id];
        $partes = ['1 '.$embalagem->nome];

        if (! self::temQuantidade($embalagem)) {
            return $partes[0].' = ? (conteúdo pendente)';
        }

        $quantidade = Formato::quantidade($embalagem->quantidadeContida);

        if ($embalagem->filhaId !== null) {
            $filha = $embalagens[$embalagem->filhaId];
            $partes[] = $quantidade.' '.(BigDecimal::of($embalagem->quantidadeContida)->isEqualTo(1) ? $filha->nome : self::plural($filha->nome));
        } elseif ($embalagem->unidadeContida !== $unidadeBase) {
            $partes[] = $quantidade.' '.$embalagem->unidadeContida->value;
        }

        $conteudo = self::conteudoBase($id, $embalagens, $unidadeBase);
        $partes[] = $conteudo === null
            ? '? (conteúdo pendente)'
            : Formato::quantidade($conteudo).' '.$unidadeBase->value;

        return implode(' = ', $partes);
    }

    /**
     * Valida a estrutura e devolve a cadeia da embalagem até a que contém a unidade base.
     *
     * @param  array<int|string, DadosEmbalagem>  $embalagens
     * @return non-empty-list<DadosEmbalagem>
     */
    private static function cadeia(int|string $id, array $embalagens, Unidade $unidadeBase): array
    {
        $cadeia = [];
        $visitados = [];
        $atual = $embalagens[$id] ?? throw new \InvalidArgumentException("Embalagem {$id} não informada.");

        while (true) {
            if (isset($visitados[$atual->id])) {
                throw CalculoInvalido::cicloEmbalagens($atual->nome);
            }

            if (($atual->unidadeContida === null) === ($atual->filhaId === null)) {
                throw CalculoInvalido::conteudoAmbiguo($atual->nome);
            }

            $visitados[$atual->id] = true;
            $cadeia[] = $atual;

            if ($atual->filhaId === null) {
                break;
            }

            $anterior = $atual;
            $atual = $embalagens[$atual->filhaId] ?? throw CalculoInvalido::embalagemDeOutroInsumo($anterior->nome);
        }

        if (count($cadeia) > self::PROFUNDIDADE_MAXIMA) {
            throw CalculoInvalido::profundidadeEmbalagens(self::PROFUNDIDADE_MAXIMA);
        }

        if ($atual->unidadeContida->base() !== $unidadeBase->base()) {
            throw CalculoInvalido::unidadeIncompativel($atual->unidadeContida, $unidadeBase);
        }

        return $cadeia;
    }

    private static function temQuantidade(DadosEmbalagem $embalagem): bool
    {
        return $embalagem->quantidadeContida !== null
            && $embalagem->quantidadeContida !== ''
            && BigDecimal::of($embalagem->quantidadeContida)->isPositive();
    }

    /** Plural simples da primeira palavra: "Sachê" → "Sachês", "Caixa (milheiro)" → "Caixas (milheiro)". */
    private static function plural(string $nome): string
    {
        [$primeira, $resto] = array_pad(explode(' ', $nome, 2), 2, null);

        $primeira = match (true) {
            (bool) preg_match('/[sxz]$/iu', $primeira) => $primeira,
            (bool) preg_match('/r$/iu', $primeira) => $primeira.'es',
            (bool) preg_match('/l$/iu', $primeira) => mb_substr($primeira, 0, -1).'is',
            default => $primeira.'s',
        };

        return $resto === null ? $primeira : $primeira.' '.$resto;
    }
}
