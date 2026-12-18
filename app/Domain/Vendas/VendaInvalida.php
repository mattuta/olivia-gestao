<?php

namespace App\Domain\Vendas;

use DomainException;

/**
 * Erro de regra do PDV. A mensagem é exibida ao usuário, por isso fica em português.
 */
final class VendaInvalida extends DomainException
{
    public static function semItens(): self
    {
        return new self('A venda precisa de pelo menos um item.');
    }

    public static function quantidadeInvalida(string $nome): self
    {
        return new self("A quantidade de \"{$nome}\" deve ser maior que zero.");
    }

    public static function precoNegativo(string $nome): self
    {
        return new self("O preço de \"{$nome}\" não pode ser negativo.");
    }

    public static function descontoItemInvalido(string $nome): self
    {
        return new self("O desconto de \"{$nome}\" deve ficar entre zero e o valor do item.");
    }

    public static function descontoVendaInvalido(): self
    {
        return new self('O desconto da venda deve ficar entre zero e o subtotal.');
    }

    public static function pagamentoNaoBate(string $total, string $pago): self
    {
        return new self("Os pagamentos (R$ {$pago}) não batem com o total da venda (R$ {$total}).");
    }

    public static function pagamentoInvalido(): self
    {
        return new self('O valor de cada pagamento deve ser maior que zero.');
    }

    public static function trocoForaDoDinheiro(): self
    {
        return new self('Só o pagamento em dinheiro pode receber mais que o valor (troco).');
    }

    public static function recebidoMenorQueValor(): self
    {
        return new self('O valor recebido em dinheiro não pode ser menor que o valor pago.');
    }

    public static function valorCaixaNegativo(): self
    {
        return new self('Fundo de troco, sangria, suprimento e dinheiro contado não podem ser negativos.');
    }

    public static function movimentoInvalido(): self
    {
        return new self('O valor da sangria ou do suprimento deve ser maior que zero.');
    }

    public static function caixaJaAberto(): self
    {
        return new self('Já existe um caixa aberto. Feche-o antes de abrir outro.');
    }

    public static function avulsoInvalido(): self
    {
        return new self('Item avulso precisa de descrição (até 60 letras) e preço maior que zero.');
    }

    public static function itemIndisponivel(): self
    {
        return new self('Um item do carrinho não está mais à venda (inativo ou sem preço). Tire-o e tente de novo.');
    }

    public static function descontoAcimaDoLimite(string $limite): self
    {
        return new self("Desconto acima de {$limite} da venda: só o dono pode dar.");
    }

    public static function cancelamentoSoDono(): self
    {
        return new self('Só o dono pode cancelar uma venda paga.');
    }

    public static function cancelamentoSemMotivo(): self
    {
        return new self('Informe o motivo do cancelamento.');
    }

    public static function vendaJaCancelada(): self
    {
        return new self('Esta venda já foi cancelada.');
    }

    public static function cancelamentoCaixaFechado(): self
    {
        return new self('O caixa desta venda já foi fechado: corrija pelo fechamento do dia.');
    }

    public static function divisaoInvalida(): self
    {
        return new self('Divida por pelo menos 1 pessoa.');
    }

    public static function mesaSemNumero(): self
    {
        return new self('Informe o número da mesa.');
    }

    public static function mesaJaAberta(string $mesa): self
    {
        return new self("A mesa {$mesa} já está aberta.");
    }

    public static function mesaFechada(): self
    {
        return new self('Esta conta não está mais aberta.');
    }

    public static function parteInvalida(string $restante): self
    {
        return new self("O valor da parte deve ser maior que zero e no máximo o que falta (R$ {$restante}).");
    }

    public static function itemJaPago(): self
    {
        return new self('Este item já foi pago.');
    }

    public static function descontoComPagamento(): self
    {
        return new self('A conta já tem pagamento: o desconto não pode mais mudar.');
    }

    public static function totalAbaixoDoPago(): self
    {
        return new self('A conta ficaria menor do que o que já foi pago.');
    }

    public static function semCaixaAberto(): self
    {
        return new self('Não há caixa aberto.');
    }

    public static function caixaFechado(): self
    {
        return new self('Este caixa já foi fechado.');
    }

    public static function correcaoSoDono(): self
    {
        return new self('Só o dono pode corrigir a contagem de um caixa fechado.');
    }

    public static function correcaoCaixaAberto(): self
    {
        return new self('Este caixa ainda está aberto: a contagem é feita ao fechar.');
    }

    public static function correcaoSemJustificativa(): self
    {
        return new self('Informe a justificativa da correção.');
    }

    public static function vendaEmAberto(): self
    {
        return new self('Há mesa ou venda em aberto neste caixa. Receba ou cancele antes de fechar.');
    }

    public static function semMeioDinheiro(): self
    {
        return new self('Escolha qual meio de pagamento é o dinheiro na Configuração do PDV antes de abrir o caixa.');
    }

    public static function faixaDeMesasInvalida(int $maximo): self
    {
        return new self("Informe uma faixa a partir de 1, com o fim maior ou igual ao início e no máximo {$maximo} mesas.");
    }

    public static function mesaJaCadastrada(string $mesa): self
    {
        return new self("Já existe a mesa {$mesa}.");
    }

    public static function mesaOcupada(string $mesa): self
    {
        return new self("A mesa {$mesa} está com a conta aberta. Feche a conta antes.");
    }

    public static function reservaSemNome(): self
    {
        return new self('Informe o nome de quem reservou.');
    }
}
