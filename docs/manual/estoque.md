O estoque mostra quanto deveria haver de cada insumo e, com dois inventários, o **CMV real**: quanto de mercadoria saiu de fato, para comparar com o que as fichas previam.

## Como o saldo é calculado

O saldo não é digitado. Ele sai dos lançamentos, em ordem de data:

| Lançamento | Efeito |
|---|---|
| Compra | + quantidade comprada |
| Entrada avulsa | + quantidade |
| Saída avulsa (perda, consumo interno, doação) | − quantidade |
| Baixa pelas vendas | − o que as fichas dizem que saiu, pelas vendas por produto e sobras dos fechamentos |
| Inventário **fechado** | o saldo passa a ser o contado |

No mesmo dia, o inventário vem por último (é contado no fim do dia).

**Baixa pelas vendas**: cada produto vendido é "explodido" pela ficha até os insumos. Ex.: 1 Café coado 100 ml = 7,5 g de café (100 ml de um lote de 2 l feito com 150 g) + 1 copo + 1 sachê + 1 palito + 1 guardanapo. Entram as vendas por produto e as sobras descartadas ou consumidas; a reaproveitada não, porque vai ser vendida no dia seguinte. Dia sem vendas por produto lançadas não baixa nada: a diferença aparece no próximo inventário.

## Inventário

**Estoque → Inventários → Novo inventário**. A contagem em si (por embalagem, linha "solta", em branco × zero) está no [Manual da equipe](?capitulo=equipe#inventario). A equipe conta; o **dono fecha**.

- **Fechar inventário**: salva a contagem, grava o custo de cada insumo na data e passa a valer no saldo e no CMV real. Inventário fechado não pode ser alterado nem excluído.
- **Reabrir**: o inventário sai do saldo e do CMV real até ser fechado de novo, e o custo gravado é descartado.
- Uma data tem um inventário só.

Quando contar:

- **Inventário inicial**, antes de abrir: é o ponto de partida.
- Depois, **no fim de cada mês** (ou a cada 15 dias, no começo). Cada par de inventários fechados dá um CMV real.
- Não precisa contar tudo sempre. Insumo não contado mantém o saldo calculado, mas fica fora do desvio por insumo.

## Entradas e saídas avulsas

**Estoque → Entradas e saídas avulsas** é para o que entra ou sai sem compra e sem venda: perda ou vencimento, consumo interno, doação ou brinde, correção. A quantidade é sempre na unidade base (g, ml, un). Detalhes no [Manual da equipe](?capitulo=equipe#perdas-e-consumo-interno).

Sobra de produto pronto (pão de queijo que sobrou) não vai aqui: vai no fechamento do dia.

## Saldo do estoque

**Estoque → Saldo do estoque**:

- **Valor em estoque**: saldo × custo de cada insumo (saldo negativo vale zero).
- **Insumos com saldo negativo**: saiu mais do que entrou. Quase sempre é uma compra não lançada ou uma ficha com quantidade errada.
- **Insumos nunca inventariados**.
- Tabela por insumo: último inventário, saldo, custo e valor.
- Escolha um insumo para ver o **Extrato**: cada movimento com o saldo depois dele. No inventário, o movimento é o **ajuste** (contado − esperado): negativo = sumiu mais do que as fichas previam.
- Fichas que não puderam ser explodidas (por exemplo, por unidade incompatível) aparecem num aviso e não baixam nada.

## Validades

Para ser avisado do que está perto de vencer (leite, queijo, cream cheese…), preencha a **Validade** do item ao lançar a compra (ou ao importar o cupom: a nota não traz a validade). É opcional: item sem validade não aparece em nada.

**Estoque → Validades** lista cada compra com validade que ainda tem saldo, da data mais próxima para a mais distante:

- **Situação**: **Vencido**, **Vence hoje**, **Vence em N dias** (amarelo, dentro do prazo de aviso) ou verde (ainda longe).
- **Resta**: quanto ainda há daquela compra, na unidade do insumo e em embalagens. Vem do [saldo do estoque](#saldo-do-estoque), considerando que **o mais antigo sai primeiro**: com 2 compras de leite e saldo de 3 litros, os 3 litros são da compra mais nova.
- **Já acabou**: tira da lista sem mexer no estoque. Use quando o saldo do insumo não é acompanhado (sem fechamentos com vendas nem inventário) e o sistema ainda acha que sobrou.
- **Descartar**: lança uma saída avulsa (**Perda / vencimento**) do que resta e tira da lista. Entra no estoque e no CMV real.

### Feito na casa

Bolo, massa, calda: o que é feito na casa também tem validade. Na ficha (produto ou preparação), preencha **Validade (dias)**: quantos dias dura depois de feito (bolo 3, massa congelada 30…).

Ao fazer um lote, clique em **Registrar produção** (no alto de **Validades**, ou em **Registrar** na [Produção do dia](?capitulo=dia-a-dia#producao-do-dia)):

- **O que foi feito**: a ficha (o prazo aparece entre parênteses).
- **Quantidade** (opcional, só para informação): 12 un, 2000 g…
- **Feito em** (hoje) e **Validade**, calculada pelo prazo da ficha. Sem prazo na ficha, informe a validade.
- **Observação** (opcional): "congelado", "sem lactose".

Depois de registrar, **Imprimir etiqueta** imprime na impressora de 58 mm o nome, o dia em que foi feito, a validade, a quantidade e quem fez (a etiqueta de alimento manipulado). Dá para imprimir de novo pelo botão **Etiqueta** da linha.

O lote fica na lista **Feito na casa** até você marcar **Acabou** ou **Descartado**: aqui não há saldo para saber quando acabou. **Descartado** só tira da lista: a perda do produto continua sendo lançada no [fechamento do dia](?capitulo=dia-a-dia#fechamento-do-dia), na sobra com destino descarte (assim não conta duas vezes).

### Avisos

O que está vencido ou dentro do prazo (compras e feitos na casa) aparece também no **Início** (cartão **Validade**), num aviso no alto do **PDV → Vender** e no número ao lado de **Validades** no menu. O prazo do aviso (padrão **3 dias**) fica em **Configuração financeira → Produção e validade**.

## CMV real e teórico

**Estoque → CMV real × teórico**: escolha o **Inventário inicial** e o **Inventário final**, ambos fechados.

```
CMV real = estoque inicial + compras − estoque final
CMV real % = CMV real ÷ faturamento
```

Compras e faturamento contam do dia seguinte ao inventário inicial até o dia do final. Os estoques valem pelo custo gravado ao fechar cada inventário.

- **CMV teórico %**: o que as fichas previam para o mix vendido nos fechamentos do período. Precisa das vendas por produto.
- **Diferença (real − teórico)**: positiva = saiu mais mercadoria do que as fichas explicam.
- **Desvio por insumo** (só os contados nos dois inventários): consumo real − consumo esperado pelas fichas, em quantidade e em R$. Os maiores desvios dizem onde olhar.

Real acima do teórico costuma ser: **desperdício** não lançado, **porção maior que a ficha**, **consumo da equipe** não lançado, **compra lançada errada** ou **furo de estoque**. Uma diferença de 1 a 2 pontos é normal.

Avisos: insumo não contado num dos inventários entra como zero, e consumo negativo (final maior que inicial + compras) indica erro de contagem ou compra não lançada.

## Média ponderada

Com a política de custo **média ponderada** (na [Configuração financeira](?capitulo=insumos-e-compras#politica-de-custo)), o custo de cada insumo passa a ser a média das compras pesada pelo saldo físico. Só mude para ela quando os inventários e as compras estiverem em dia; senão o custo das fichas fica distorcido.
