<?php

namespace App\Domain\Compras;

use DomainException;

/**
 * Erro ao ler um cupom fiscal (NFC-e). A mensagem é exibida ao usuário, por isso fica em português.
 */
final class CupomInvalido extends DomainException
{
    public static function linkSemChave(): self
    {
        return new self('Não achei a chave de acesso. Leia o QR code do cupom de novo ou digite os 44 números da chave.');
    }

    public static function chaveInvalida(): self
    {
        return new self('A chave de acesso do cupom é inválida (dígito verificador não confere).');
    }

    public static function semChaveNaPagina(): self
    {
        return new self('Não achei a chave de acesso no que foi colado. Copie a página inteira do cupom (Ctrl+A e Ctrl+C).');
    }

    public static function semItens(): self
    {
        return new self('Não achei os itens no que foi colado. Abra o cupom no site da SEFAZ, passe pela verificação e copie a página inteira (Ctrl+A e Ctrl+C).');
    }

    public static function paginaDeErro(string $mensagem): self
    {
        return new self('O que foi colado não é a página do cupom ('.$mensagem.'). Passe pela verificação "não sou robô" no site da SEFAZ e copie a página que mostra os itens.');
    }

    public static function outroCupom(): self
    {
        return new self('A página colada é de outro cupom (a chave não bate com a do QR code lido).');
    }

    public static function jaImportado(int $compraId, string $data): self
    {
        return new self("Este cupom já foi importado na compra nº {$compraId} ({$data}).");
    }
}
