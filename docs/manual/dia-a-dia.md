O que acontece todo dia: olhar a meta, produzir, vender e fechar o caixa no sistema. A equipe tem um manual próprio, mais curto: o [Manual da equipe](?capitulo=equipe).

## Início

A tela inicial do dono tem:

- **Primeiros passos**, enquanto faltar algo para a abertura (veja [Começar](?capitulo=comecar#primeiros-passos)).
- **Hoje**: meta do dia, vendido, quanto falta, clientes estimados, o que produzir e o botão para lançar o fechamento.
- **O mês**: **Faturamento do mês** (e quanto da meta até hoje), **Projeção de fechamento** (verde = bate a meta; amarelo = só paga as contas; vermelho = não chega no ponto de equilíbrio), **Ticket médio**, **Perda real**, **CMV médio do cardápio** e **Margem de contribuição**.
- **Realizado × meta (acumulado do mês)**: as duas linhas dia a dia.
- **Alertas**, cada um com link para resolver:
  - configuração faltando, ou ponto de equilíbrio impossível;
  - dias abertos sem fechamento;
  - produtos com CMV acima do alvo e insumos sem custo;
  - contas vencidas, vencendo, ou com o desconto acabando;
  - insumos que subiram acima do limite ([alta de custo](?capitulo=custos));
  - meios de pagamento que não somam 100%.

O colaborador vê só o quadro **Hoje**.

## Fechamento do dia

**Dia a dia → Fechamentos do dia → Lançar fechamento**. O passo a passo dos campos está no [Manual da equipe](?capitulo=equipe#fechamento-do-dia). O que o dono precisa saber:

- **Um fechamento por dia.** Dia aberto sem fechamento conta como **zero** no acumulado e na projeção, e aparece nos alertas.
- **Vendas por produto** (opcional, mas vale o esforço): alimentam o [período automático do mês](?capitulo=cmv-geral#periodos-de-venda) (CMV pelo mix), a [engenharia de cardápio](?capitulo=cardapio), a sugestão de produção e a **baixa do estoque**. Sem elas, nada disso funciona para aquele dia.
- **Produção e sobras**: só para o que é produzido antes de abrir. A sobra **descartada** vira a **perda real**; a de **consumo** baixa o estoque mas não é perda; a **reaproveitada** volta a ser vendida no dia seguinte e entra na sugestão de produção. A sobra guarda o custo do produto naquele dia.
- O colaborador lança e corrige só hoje e ontem; o dono corrige qualquer dia e é o único que exclui.
- Com o [PDV](?capitulo=pdv) ligado, fechar o caixa lança o fechamento sozinho (pagamentos, faturamento, atendimentos e vendas por produto). Fica para lançar à mão só a produção e as sobras.

## Produção do dia

**Dia a dia → Produção do dia** sugere quanto fazer dos produtos marcados como **Produzido antes de abrir** na ficha:

```
produzir = média vendida no mesmo dia da semana (últimas 4 semanas) + margem de segurança − sobra reaproveitável
```

"Vendido" é a quantidade lançada no fechamento; sem ela, produzido − sobra. Dias sem fechamento não entram na média. A margem de segurança (padrão 10%) fica na [Configuração financeira](?capitulo=metas#configuracao-financeira).

Nas primeiras semanas não há histórico: produza pela experiência e lance as sobras. A sugestão melhora a cada semana.

O botão **Registrar** de cada linha registra o lote feito, com a validade e a etiqueta (veja [Feito na casa](?capitulo=estoque#feito-na-casa)).

## Acompanhamento do mês

**Dia a dia → Acompanhamento do mês**: o mês dia a dia.

- **Meta até hoje** × realizado e o **Atingimento acumulado**.
- **Projeção de fechamento**: a média dos dias já fechados × os dias abertos do mês.
- **Meta do mês** e **ponto de equilíbrio** para comparar.
- **Ticket médio real** (faturamento ÷ atendimentos) e **Faturamento por hora**.
- **Perda real**: sobras descartadas × custo, sobre o faturamento (com o consumo da equipe à parte), comparada com a estimativa da configuração.
- O gráfico **Meta acumulada × Realizado acumulado** e a tabela de cada dia. Clique num dia para lançar ou editar o fechamento.

Troque o **mês** no alto para ver meses anteriores.
