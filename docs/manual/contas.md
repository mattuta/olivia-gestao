As contas fixas servem para duas coisas: calcular as [metas](?capitulo=metas) e controlar o que vence e o que já foi pago. A tela fica em **Financeiro → Contas fixas**, com o painel do mês no alto.

## Cadastrar uma conta

**Criar conta fixa**:

- **Nome** e **Categoria** (Ocupação, Impostos, Utilidades, Pessoas…).
- **Valor**: o valor cheio do mês (ou do ano, se for anual).
- **Recorrência**:
  - **Mensal**: vence todo mês.
  - **Anual (÷ 12)**: alvará, extintor, seguro. Nas metas entra como valor ÷ 12 por mês; no caixa, vence inteira uma vez por ano.
  - **Eventual**: um gasto único. Não entra na meta nem no ponto de equilíbrio; só aparece no caixa, no mês do início da vigência.
- **Vigente de** / **Até**: o período em que a conta vale. **Até** vazio = sem fim.
- **Vencimento e desconto** (opcional):
  - **Dia do vencimento**. Dia que não existe no mês (31 em fevereiro) vira o último dia.
  - **Mês do vencimento** (só anual). Vazio = mês do início da vigência.
  - **Desconto pagando até o dia** e **Valor com desconto**: para boletos com desconto por pagamento antecipado (como o aluguel). O dia do desconto nunca passa do vencimento.

O **pró-labore** (a sua retirada) é uma conta fixa da categoria Pessoas. Sem ele, as metas mostram um negócio que "se paga" com você trabalhando de graça.

### Quando o valor muda

Não edite o valor de uma conta que já valeu em meses anteriores: as metas e a projeção dos meses passados mudariam junto. Use a ação **Novo valor** na linha da conta: informe **A partir de** e o novo valor. O sistema encerra a conta atual no dia anterior e cria uma cópia com o valor novo.
Ex.: aluguel de R$ 1.000 até junho e R$ 1.200 a partir de julho.

## Painel das contas

No alto de **Contas fixas**:

- **Previsto no mês**, **Pago**, **A pagar**, **Vencido (todos os meses)**, **Economia com desconto** e **Desconto ainda disponível**.
- **Vencidas**: contas de qualquer mês, desde a abertura, ainda sem pagamento.
- **Próximos 7 dias**: o que vence logo, com a situação e o botão **Pagar**.
- Gráficos: **Contas do mês por categoria** e **Previsto × pago (12 meses)**.

Na lista, a coluna **Vence** mostra o dia (e o desconto), e **Este mês** mostra a situação:

| Situação | Quer dizer |
|---|---|
| **paga** | tem pagamento registrado para o mês |
| **desconto disponível** | ainda dá para pagar com desconto |
| **vence hoje** | último dia |
| **vencida** | passou do dia e não foi paga |
| **a vencer** | ainda não venceu |
| **sem dia de vencimento** | a conta não tem dia cadastrado |

As vencidas e as que vencem hoje ou amanhã (ou cujo desconto acaba) também aparecem nos alertas do Início.

## Pagamentos

Para registrar, clique em **Pagar** na linha da conta (ou no painel):

- **Mês (competência)**: o mês a que o pagamento se refere. Uma conta tem um pagamento por mês.
- **Pago em**: a data do pagamento.
- **Valor pago**: já vem sugerido. Se a data está dentro do prazo do desconto, vem o valor com desconto; senão, o valor cheio. Pode mudar (juros, reajuste).
- **Observações**.

A economia é a diferença entre o valor cheio e o pago.

Os pagamentos ficam em **Financeiro → Pagamentos de contas**, onde dá para filtrar, corrigir ou excluir um lançado errado.
Uma conta com pagamento não pode ser excluída: encerre a vigência (**Até**) ou desative.

## Contas a pagar × metas

O painel das contas é a visão de **caixa**: a conta anual de R$ 600 pesa R$ 600 no mês em que vence. As metas usam a visão de **custo**: os mesmos R$ 600 entram como R$ 50 por mês. Os dois números estão certos; só respondem perguntas diferentes.
