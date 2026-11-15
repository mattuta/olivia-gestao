<?php

namespace App\Domain\Custos;

use DomainException;

/**
 * Erro de regra de custo. A mensagem é exibida ao usuário, por isso fica em português.
 */
final class CalculoInvalido extends DomainException
{
    public static function unidadeIncompativel(Unidade $de, Unidade $para): self
    {
        return new self("unidade incompatível: não dá para converter {$de->value} em {$para->value} sem densidade.");
    }

    public static function cicloEmbalagens(string $nome): self
    {
        return new self("ciclo de embalagens: \"{$nome}\" acaba contendo a si mesma.");
    }

    public static function profundidadeEmbalagens(int $maxima): self
    {
        return new self("Embalagens aninhadas em profundidade maior que {$maxima} níveis.");
    }

    public static function embalagemDeOutroInsumo(string $nome): self
    {
        return new self("A embalagem \"{$nome}\" só pode conter embalagens do mesmo insumo.");
    }

    public static function conteudoAmbiguo(string $nome): self
    {
        return new self("A embalagem \"{$nome}\" deve conter uma unidade ou outra embalagem (exatamente um dos dois).");
    }

    public static function embalagemSemConteudo(): self
    {
        return new self('embalagem sem conteúdo: informe quanto vem na embalagem antes de registrar a compra.');
    }

    public static function quantidadeInvalida(): self
    {
        return new self('A quantidade de embalagens deve ser maior que zero.');
    }

    public static function precoInvalido(): self
    {
        return new self('O preço não pode ser negativo.');
    }

    public static function valorNegativoNoCardapio(string $nome): self
    {
        return new self("\"{$nome}\": custo estimado e quantidade por dia não podem ser negativos.");
    }

    public static function produtoRepetidoNoCardapio(string $nome): self
    {
        return new self("\"{$nome}\" aparece mais de uma vez no cardápio.");
    }

    public static function cicloSubReceitas(string $nome): self
    {
        return new self("ciclo de sub-receitas: \"{$nome}\" acaba usando a si mesma.");
    }

    public static function rendimentoInvalido(string $nome): self
    {
        return new self("O rendimento de \"{$nome}\" deve ser maior que zero.");
    }

    public static function quantidadeComponenteInvalida(): self
    {
        return new self('A quantidade do componente deve ser maior que zero.');
    }

    public static function fatorCorrecaoInvalido(): self
    {
        return new self('O fator de correção deve ser maior ou igual a 1.');
    }
}
