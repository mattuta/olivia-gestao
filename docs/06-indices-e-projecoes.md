# Índices, metas e projeções

Objetivo: responder todo dia **"quanto preciso vender hoje?"** e todo mês **"estou pagando as contas e sobrando quanto?"**.
Mesmas regras numéricas de `02-dominio-e-calculos.md` (BigDecimal, arredondar só na exibição). Percentuais como fração.

## 1. Entradas

### 1.1 Contas fixas (mensais)
Cada conta tem **vigência** (data início / data fim opcional), para valores que mudam ao longo do tempo.

| Categoria | Exemplos |
|---|---|
| Ocupação | Aluguel (R$ 1.000 nos meses 1–6, R$ 1.200 nos meses 7–12 → duas linhas com vigências diferentes) |
| Impostos | DAS do MEI |
| Utilidades | Energia (parte fixa), água, gás, internet, telefone |
| Pessoas | **Pró-labore** (sua retirada), ajuda de terceiros |
| Serviços | Mensalidade da maquininha, sistema, contador (se houver) |
| Marketing | Impulsionamento, impressos |
| Manutenção | Reserva mensal para manutenção |
| Depreciação | Calculada dos **equipamentos** (abaixo), não digitada |

Recorrência: `mensal` (valor cheio), `anual` (valor ÷ 12, ex.: alvará, extintor), `eventual` (não entra na meta; só no realizado).

**O pró-labore é tratado como conta fixa.** Sem ele, o ponto de equilíbrio engana: a cafeteria "empata", mas você trabalha de graça.

### 1.2 Equipamentos (depreciação)
`depreciacao_mensal = valor_compra ÷ vida_util_meses` (ex.: máquina de espresso R$ 1.200 / 36 meses = R$ 33,33/mês). Cada equipamento tem a opção "entra no ponto de equilíbrio" (padrão: sim).

### 1.3 Custos variáveis (% do faturamento)
- **CMV %**: vem do CMV geral teórico (fase 4) ou de um valor informado (padrão 30%) enquanto não há mix de vendas.
- **Taxa média de recebimento**: média ponderada dos meios de pagamento
  `taxa_media = Σ (participacao_i × taxa_i)` (ex.: Pix 50% a 0%, débito 30% a 1,5%, crédito 20% a 3,5% → 1,15%).
  A participação começa **estimada** (antes de abrir não há dado). Depois, a **participação real** sai dos fechamentos do dia (valor recebido por meio, `fechamento_pagamentos`) dos últimos **90 dias** até hoje:
  ```
  participacao_real(meio) = Σ valor recebido pelo meio ÷ Σ valor recebido pelos meios ativos      (4 casas, HALF_UP)
  ```
  A sobra do arredondamento vai para o meio de maior valor (o primeiro, se empatar), para somar exatamente 100%. Meio ativo sem recebimento fica com 0%; meio inativo que recebeu fica de fora (com aviso). Sem recebimento no período, nada muda.
  A tela mostra a real ao lado da estimada; o botão **Usar participação real** grava a real como estimada (só manual, nada é atualizado sozinho). Os índices sempre usam a participação gravada.
- **Perdas/desperdício %**: estimativa (padrão 3%); depois de ter fechamentos diários, usar o valor real das sobras.
- Outros variáveis % (embalagem para viagem, comissão de app de delivery), se houver.

### 1.4 Calendário
- Data de abertura (para contar "mês 1, mês 2…").
- Dias da semana de funcionamento (ex.: ter–dom) e **peso de cada dia** (ex.: ter–sex 1, sáb 2, dom 1,5). Os pesos começam estimados e passam a ser calculados a partir dos fechamentos reais (média por dia da semana).
- Exceções: feriados/dias fechados ou abertos extras.

### 1.5 Metas
- Lucro desejado por mês (depois do pró-labore).
- Ticket médio estimado (até existir ticket real).
- Investimento inicial (para o payback): tudo que foi gasto para abrir (reforma, equipamentos, estoque inicial). Os equipamentos também são depreciados nos custos fixos; por isso o payback soma a depreciação de volta ao lucro, senão a máquina seria cobrada duas vezes.

## 2. Índices calculados

```
custos_fixos_mes   = Σ contas fixas vigentes no mês (mensal + anual÷12) + Σ depreciação
variaveis_pct      = cmv_pct + taxa_media + perdas_pct + outros_pct
mc_pct             = 1 − variaveis_pct                          (margem de contribuição)

ponto_equilibrio   = custos_fixos_mes ÷ mc_pct                  (R$/mês para empatar, já pagando pró-labore)
meta_mes           = (custos_fixos_mes + lucro_desejado) ÷ mc_pct
dias_abertos_mes   = dias do mês nos dias de funcionamento ± exceções

meta_dia (simples) = meta_mes ÷ dias_abertos_mes
meta_dia (pesos)   = meta_mes × peso_do_dia ÷ Σ pesos dos dias abertos do mês
clientes_dia       = ⌈meta_dia ÷ ticket_medio⌉                  (arredonda para cima)
pe_dia             = ponto_equilibrio ÷ dias_abertos_mes         ("dia mínimo")

lucro_projetado    = faturamento × mc_pct − custos_fixos_mes
margem_seguranca   = (faturamento − ponto_equilibrio) ÷ faturamento
caixa_mensal       = lucro_projetado + depreciacao_mes           (a depreciação é custo, mas não sai do caixa)
payback_meses      = investimento_inicial ÷ caixa_mensal         (só se caixa > 0; senão "não se paga")
```

**Tradução em produtos** ("o que é essa meta na prática"): usando o mix de vendas (fase 4), a meta diária vira quantidades, ex.: *"R$ 352 ≈ 40 cafés + 25 pães de queijo + 8 fatias de bolo"*. Sem mix, usar o ticket médio.

## 3. Acompanhamento (fechamento do dia)

Lançamento rápido no fim do dia (tela pensada para o celular):
- Faturamento total e por meio de pagamento
- Nº de vendas (atendimentos)
- Opcional: quantidade vendida por produto (alimenta o mix e o CMV teórico automaticamente)
- **Produção e sobras** dos itens feitos antes (pão de queijo, bolo, focaccia): produzido, sobrou, destino (descartado / funcionário / reaproveitado)

Indicadores do realizado:
```
ticket_medio_real     = faturamento ÷ nº vendas
atingimento_dia       = faturamento_dia ÷ meta_dia
acumulado_vs_meta     = Σ faturamento até hoje ÷ Σ meta_dia até hoje
projecao_fechamento   = (Σ faturamento até hoje ÷ dias abertos já passados) × dias_abertos_mes
perda_real_pct        = Σ (sobras descartadas × custo unitário) ÷ faturamento
faturamento_por_hora  = faturamento ÷ horas abertas
```

## 4. Outros índices sugeridos
| Índice | Para quê |
|---|---|
| **Sugestão de produção do dia** | Média vendida do item naquele dia da semana (últimas 4 semanas) + margem de segurança − sobra reaproveitável. É o que mais reduz desperdício em quem produz antes de abrir. |
| **Curva ABC por margem** | Quais produtos trazem mais margem total (não só os mais vendidos). Ajuda a enxugar o cardápio. |
| **Matriz de engenharia de cardápio** | Popularidade × margem → "estrela", "burro de carga", "quebra-cabeça", "abacaxi". |
| **CMV real vs. teórico** | Quando houver estoque (fase 8). Diferença grande = desperdício ou porção errada. |
| **Ocupação / custo fixo por dia** | Quanto custa abrir a porta por dia (`custos_fixos_mes ÷ dias_abertos`). Ajuda a decidir se vale abrir num dia fraco. |
| **Comparativo por dia da semana** | Decide ter–dom vs. seg–sáb com dados, não com intuição. |
| **Peso das contas fixas** | % de cada conta sobre o faturamento (aluguel ideal < 10–15%). |

## 5. Telas
- **Configuração financeira**: contas fixas, equipamentos, meios de pagamento, calendário, metas.
- **Painel do mês**: ponto de equilíbrio, meta mensal e diária, gráfico realizado × meta (dia a dia e acumulado), projeção de fechamento, margem de segurança, lucro projetado.
- **Hoje** (celular): meta do dia, quanto falta, clientes estimados, sugestão de produção.
- **Simulador**: "e se o aluguel for R$ 1.200?", "e se eu abrir seg–sáb?", "e se o preço subir 10%?", comparando cenários lado a lado (sem gravar).
- **Projeção 12 meses**: tabela mês a mês com fixos vigentes (pega a mudança do aluguel no mês 7), ponto de equilíbrio e meta.

## 6. Contas a pagar (fase 11)

Cada conta fixa pode ter **dia de vencimento** (1–31), **dia limite do desconto** e **valor com desconto**; a anual tem também o **mês** do vencimento (vazio = mês do início da vigência).

Agenda do mês (calculada, `AgendaContas`): visão de **caixa**, diferente do ponto de equilíbrio.
- Mensal vence todo mês vigente; anual vence inteira (sem ÷ 12) no mês dela; eventual só no mês do início da vigência. Vigente = em qualquer dia do mês (mesma regra dos índices).
- Dia que não existe no mês vira o último dia (31 → 28/02). O desconto nunca passa do vencimento.
- Situação na data de hoje: **paga** (tem pagamento na competência) → **desconto disponível** (hoje ≤ dia do desconto) → **sem dia** → **vence hoje** → **vencida** (hoje > vencimento) → **a vencer**.
- Valor sugerido ao pagar: com desconto se a data do pagamento ≤ dia do desconto; senão o valor cheio. Economia = valor cheio − pago (nunca negativa).
- Totais do mês: previsto, pago, a pagar, vencido, economia, desconto ainda disponível; total por categoria; previsto × pago dos últimos 12 meses.

`pagamentos_contas`: um pagamento por conta e competência ("2026-11"), com data e valor pago. Conta com pagamento não pode ser excluída (encerre a vigência ou desative).
Vencidas: sem pagamento, do mês da abertura (ou dos últimos 12 meses) até hoje. Alertas no Início: vencidas, e desconto acabando / conta vencendo hoje ou amanhã.
