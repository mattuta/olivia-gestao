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

## 7. Equipe (fase 21)

**Remuneração** do colaborador com vigência (uma linha por período, sem sobreposição): `diaria` | `hora` | `mensal`, valor e encargos % (só para as metas, fase 21d). Vale a linha com `inicio ≤ dia ≤ fim` (fim vazio = sem fim).

**Turno** da escala: `horas = fim − início − intervalo` (2 casas, `HALF_UP`); fim ≤ início = passa da meia-noite (+24 h); intervalo ≥ duração é recusado. Ponto: presença `trabalhou` | `faltou` | vazio (a conferir) e horas reais opcionais (vazio = as da escala).

**Pagamento do mês** (competência "Y-m"), pela linha de remuneração vigente em cada dia:
```
diária   = nº de dias distintos com turno "trabalhou" × diária          (dois turnos no mesmo dia = 1 diária)
hora     = Σ horas trabalhadas (reais ?? escala) × valor da hora         (2 casas por linha)
mensal   = valor                                   se a linha cobre o mês inteiro
         = valor × dias ÷ dias_do_mês              (2 casas, HALF_UP)
           dias = de max(1º dia, início da vigência, admissão) até min(último dia, fim da vigência, desligamento)
total    = Σ linhas + Σ extras − Σ descontos
```
Dia trabalhado sem remuneração vigente não entra (aviso). Turno a conferir não entra (aviso) e **bloqueia o fechamento**; total negativo também bloqueia. Encargos não entram no pagamento.

Custo previsto da escala (semana): diária por dia distinto com turno (falta fora) + horas × valor da hora; mensal fica fora (já é do mês).

**Fechar** grava `colaborador_pagamentos` (um por pessoa e competência) com cópia das linhas, lançamentos e totais. Com o mês fechado, turnos e lançamentos daquela pessoa naquele mês não podem ser criados, alterados nem excluídos; **reabrir** apaga o pagamento.

Exemplo (dez/2026, 31 dias): diarista a R$ 120 com 3 dias trabalhados (um com 2 turnos), 1 falta, extra 30 e adiantamento 100 → **290,00**; por hora a 15 até 15/12 e 18 depois, 8 h em 10/12 e 5,5 h em 20/12 → **219,00**; mensal 2.000 com admissão em 10/12 → 22 de 31 dias = **1.419,35**; mensal 1.800 até 14/12 e 2.000 desde 15/12 → 812,90 + 1.096,77 = **1.909,67**.

**Custo da equipe nas metas** (fase 21d; chave `equipe_nas_metas`, desligada por padrão). Ligada, cada colaborador ativo (ou desligado a partir do mês) vira uma linha dos custos fixos (seção 2), categoria "Equipe":
```
mensal        = valor do mês (proporcional, como no pagamento) × (1 + encargos)           (2 casas por linha)
diária / hora = custo_semanal_médio × dias_do_mês ÷ 7, com cada turno × (1 + encargos)
custo_semanal_médio = custo dos turnos das 4 semanas completas antes da semana de hoje (faltas fora)
                      ÷ nº dessas semanas em que a pessoa teve turno
                      (sem nenhuma: a escala do próprio mês, sem média)
```
Só entra diária/hora com remuneração vigente em algum dia do mês dentro do vínculo. Conta fixa ativa da categoria Pessoas cujo nome não é pró-labore gera aviso de contagem dupla. Exemplo: mensal 2.000 + 20% → **2.400,00**; diária 120, 3 dias/semana em 2 semanas de referência, dezembro → 720 × 31 ÷ 14 = **1.594,29**.

## 8. Comparar maquininhas

Cada **maquininha** (empresa + plano) tem taxas por modalidade (débito, crédito à vista, crédito parcelado como média, Pix na maquininha; frações), mensalidade e preço da máquina diluído em N meses. Cada meio de pagamento tem uma **modalidade** (as quatro acima ou *fora da maquininha*: dinheiro, Pix na chave).

Volume do mês por modalidade (editável, nada é gravado):
```
com fechamentos nos últimos 90 dias: volume = Σ recebido pelos meios da modalidade ÷ nº de fechamentos × dias abertos do mês   (2 casas)
sem fechamentos:                     volume = meta do mês × Σ participação estimada dos meios ativos da modalidade
```
Por maquininha:
```
custo_taxas   = Σ volume_modalidade × taxa_modalidade            (6 casas por modalidade, HALF_UP)
custo_fixo    = mensalidade + preço_máquina ÷ meses               (preço > 0 exige meses ≥ 1)
custo_mes     = custo_taxas + custo_fixo
taxa_efetiva  = custo_mes ÷ Σ volumes                             (10 casas; sem volume → indefinida)
diferenca     = custo_mes − custo_mes da atual                    (negativa = economia; × 12 por ano)
virada        = (fixo − fixo_melhor) ÷ (variavel_melhor − variavel),  variavel = custo_taxas ÷ Σ volumes
```
Ordem: custo do mês, depois nome. A **virada** é o volume mensal (mesma divisão entre as modalidades) em que a maquininha empata com a mais barata: fica mais barata **acima** dele se a parte variável for menor, **abaixo** se for maior; virada ≤ 0 ou variáveis iguais → nunca empata. Volume negativo é recusado.

**Usar estas taxas**: copia a taxa de cada modalidade para os meios de pagamento ativos daquela modalidade (os de fora não mudam) e marca a maquininha como a atual (só uma). A taxa média das metas passa a usar essas taxas.

Exemplo: débito 6.000, crédito 3.000, Pix 1.000 → "Sem mensalidade" (1,37% / 3,15% / 0%, máquina 238,80 em 12 meses) = 176,70 + 19,90 = **196,60** (1,97%); "Com mensalidade" (0,99% / 2,49% / 0,5%, 69,90/mês) = 139,10 + 69,90 = **209,00**, compensa acima de **R$ 13.297,87**/mês; a atual (1,99% / 4,98% / 0,99%) = **278,70** → a primeira economiza 82,10/mês (985,20/ano).
