As metas respondem duas perguntas: **quanto preciso vender hoje?** e **estou pagando as contas e sobrando quanto?**

## Como a meta é calculada

1. **Custos fixos do mês**: as [contas fixas](?capitulo=contas) vigentes no mês (mensal pelo valor, anual ÷ 12) + a depreciação dos equipamentos + (se ligado) o [custo da equipe](?capitulo=pessoas#custo-da-equipe-nas-metas). O **pró-labore** entra aqui: sem ele, o "empate" quer dizer trabalhar de graça.
2. **Custos variáveis** (% de cada venda): CMV + taxa média dos meios de pagamento + perdas + outros.
3. **Margem de contribuição (MC)** = 100% − variáveis: o que sobra de cada R$ 1 vendido para pagar os fixos.
4. **Ponto de equilíbrio** = custos fixos ÷ MC: o faturamento do mês que paga tudo, com lucro zero.
5. **Meta do mês** = (custos fixos + lucro desejado) ÷ MC.
6. **Meta do dia** = meta do mês dividida pelos dias abertos, com o **peso** de cada dia da semana.

Exemplo: fixos de R$ 3.610 (aluguel 1.000, DAS 80, energia 250, água 80, internet 100, pró-labore 2.000 e depreciação 100); CMV 30%, perdas 3%, taxa média 1,15%, então MC = 65,85%.
Ponto de equilíbrio = 3.610 ÷ 0,6585 = **R$ 5.482,16**. Com lucro desejado de R$ 1.500, meta do mês = **R$ 7.760,06**. Com 22 dias abertos, ≈ **R$ 352,73 por dia**, ou 20 clientes com ticket de R$ 18.
Com pesos (terça a sexta 1, sábado 2, domingo 1,5), a mesma meta vira R$ 258,67 numa terça e R$ 517,34 num sábado.

Se os custos variáveis passam de 100%, não há margem para pagar os fixos: o sistema mostra "ponto de equilíbrio impossível". Reduza o CMV, as perdas ou as taxas, ou suba os preços.

## Configuração financeira

**Financeiro → Configuração financeira**:

- **Calendário**
  - **Data de abertura**: o mês da abertura é o "mês 1" da projeção.
  - **Dias de funcionamento** e **Peso** de cada dia: quanto o dia vende em relação a um dia normal (1). Sábado 2 = vende o dobro. Comece estimando.
  - **Pesos pelas médias reais** (botão no alto): troca os pesos pelas médias dos fechamentos das últimas 8 semanas. Precisa de fechamento em todos os dias de funcionamento.
- **Custos variáveis (% do faturamento)**
  - **CMV: usar o CMV geral do período**: escolha um [período de venda](?capitulo=cmv-geral#periodos-de-venda) para usar o CMV pelo mix. Vazio = usa o **CMV informado**.
  - **Perdas / desperdício** e **Outros variáveis** (embalagem para viagem, comissão de app).
  - A taxa média de recebimento vem dos [meios de pagamento](#meios-de-pagamento).
- **Metas**: **Lucro desejado por mês** (depois do pró-labore), **Ticket médio estimado** (até haver fechamentos), **Investimento inicial** (para o payback) e **Custo da equipe nas metas** (veja [Pessoas](?capitulo=pessoas#custo-da-equipe-nas-metas)).
- **Produção**: margem de segurança da [sugestão de produção](?capitulo=dia-a-dia#producao-do-dia) (padrão 10%).
- **Fichas técnicas**: taxas de venda nas fichas, CMV alvo padrão de produto novo, política de custo dos insumos e o limite do [alerta de alta](?capitulo=custos).

## Meios de pagamento

**Financeiro → Meios de pagamento**: Pix, débito, crédito, dinheiro…

- **Taxa**: a taxa da maquininha (Pix e dinheiro costumam ser 0%).
- **Participação no faturamento**: quanto das vendas passa por este meio. A soma dos ativos tem que dar **100%**; senão aparece um alerta no Início.
- **Ativo**: os inativos não aparecem no fechamento.

A taxa média é a média das taxas, pesada pela participação. Ex.: Pix 50% a 0%, débito 30% a 1,5%, crédito 20% a 3,5% = **1,15%**.

**Antes de abrir**, a participação é um chute: pergunte à maquininha a média do setor ou use algo como Pix 50%, débito 30%, crédito 20%. Na dúvida, ponha mais crédito (a meta sai um pouco mais alta, não mais baixa). Errar aqui pesa pouco: entre muito Pix e muito cartão, a taxa média muda cerca de 1 ponto.

**Depois de abrir**, a coluna **Real (90 dias)** mostra quanto cada meio recebeu nos [fechamentos do dia](?capitulo=dia-a-dia#fechamento-do-dia) dos últimos 90 dias. O botão **Usar participação real** mostra a troca (estimada → real e a taxa média antes e depois) e, ao confirmar, grava a real no lugar da estimada. Nada muda sozinho: use de vez em quando (ex.: todo mês). Meios inativos ficam de fora da conta.

**Modalidade**: por onde o dinheiro entra (débito, crédito à vista, crédito parcelado, Pix na maquininha, ou fora da maquininha: dinheiro, Pix direto na chave). Serve para [comparar maquininhas](#comparar-maquininhas).

## Comparar maquininhas

**Financeiro → Maquininhas**: cadastre cada empresa e plano que quer comparar (InfinitePay, Stone, SumUp…) com as taxas que ela divulga hoje:

- **Taxas**: débito, crédito à vista, crédito parcelado (uma média; cafeteria quase não parcela) e Pix na maquininha (0% se for grátis).
- **Custos fixos**: mensalidade ou aluguel, e o preço da máquina, dividido em quantos meses pretende usá-la (ex.: 12).
- **Prazo para receber** (na hora, D+1, D+30) e a **data da consulta**: taxa muda com frequência; confira de vez em quando.
- **É a que uso hoje**: marque a sua atual; as outras mostram quanto economizariam.

**Financeiro → Comparar maquininhas**: no alto, quanto passa por mês em cada modalidade. Vem da média dos [fechamentos do dia](?capitulo=dia-a-dia#fechamento-do-dia) dos últimos 90 dias × os dias abertos do mês; sem fechamentos, da meta do mês × a participação de cada meio. Dinheiro e Pix na chave ficam de fora. Mude os valores para simular ("e se o crédito dobrar?"); nada é gravado.

A tabela vem da mais barata para a mais cara:
- **Custo no mês** = taxas + mensalidade + máquina diluída; **taxa efetiva** = esse custo ÷ o que passou na maquininha.
- **Contra a atual**: quanto economiza (ou gasta a mais) por mês e por ano.
- **Quando vira**: a partir de que movimento mensal ela passaria a ser a mais barata. Ex.: plano com mensalidade e taxas menores só compensa acima de certo faturamento.
- **Usar estas taxas**: copia as taxas para os meios de pagamento (cada um pela modalidade) e marca a maquininha como a atual. A taxa média das metas muda junto.

O prazo para receber não entra na conta: receber na hora costuma custar mais; decida se vale.

## Equipamentos

**Financeiro → Equipamentos**: máquina de espresso, moedor, geladeira…

- **Valor de compra**, **Data de aquisição** e **Vida útil** em meses.
- **Entra no ponto de equilíbrio**: a depreciação (valor ÷ vida útil) entra nos custos fixos, do mês da aquisição até o fim da vida útil. Ex.: R$ 1.200 em 36 meses = R$ 33,33 por mês.

A depreciação é o dinheiro que você precisa guardar para trocar o equipamento quando ele acabar.

Equipamento comprado parcelado: cadastre **ou** o equipamento **ou** a parcela em contas fixas. Se cadastrar os dois, desmarque "entra no ponto de equilíbrio" no equipamento; senão ele pesa duas vezes na meta.

### Onde lançar cada gasto

| Gasto | Onde | Entra na meta? |
|---|---|---|
| Repete todo mês ou todo ano (aluguel, DAS, internet, pró-labore, alvará) | Contas fixas, mensal ou anual | Sim (anual ÷ 12) |
| Acontece uma vez e não dura anos (conserto, licença avulsa) | Contas fixas, **eventual** | Não; só no realizado do mês |
| Bem que dura anos (máquina, moedor, geladeira) | Equipamentos | Sim, pela depreciação |
| O que foi gasto para abrir (reforma, equipamentos, estoque inicial) | Configuração financeira → Investimento inicial | Não; só no payback |

O **payback** (em quantos meses o investimento volta) usa o caixa do mês: lucro + depreciação. A depreciação é custo, mas o dinheiro não sai; por isso a máquina não é cobrada duas vezes (no investimento e na depreciação).

## Feriados e exceções

**Financeiro → Feriados e exceções**: datas fora da regra dos dias de funcionamento.

- **Abre neste dia** desligado = fechado (feriado, folga, férias).
- Ligado = dia extra aberto (uma segunda de evento, por exemplo).

Dias fechados não têm meta, e a meta do mês é distribuída entre os dias que sobram.

## Painel do mês

**Metas → Painel do mês**:

- **Ponto de equilíbrio**, **Meta do mês**, **Meta do dia (média)**, **Clientes por dia** e **Custo fixo por dia aberto**.
- A meta por dia da semana, com os pesos.
- **Meta em produtos**: com um período escolhido na configuração, a meta do dia vira quantidades ("≈ 40 cafés + 25 pães de queijo").
- **Faturamento do mês** (campo): simula um faturamento e mostra **Lucro projetado**, **Margem de segurança** (quanto as vendas podem cair antes do prejuízo) e **Payback** (em quantos meses o investimento volta). Vazio = usa a meta.
- Os custos variáveis, a margem de contribuição e a lista das contas do mês com o peso de cada uma na meta. Aluguel acima de 10% a 15% do faturamento é sinal de alerta.

Contas **eventuais** aparecem à parte: não entram na meta nem no ponto de equilíbrio.

## Projeção 12 meses

**Metas → Projeção 12 meses**: mês a mês, a partir da abertura (ou do mês em **Começar em**), os custos fixos, os dias abertos, o ponto de equilíbrio e as metas do mês e do dia. Usa a vigência das contas: um aluguel que sobe no mês 7 aparece no mês 7. Os meses em que os fixos mudam ficam em vermelho.

## Simulador de cenários

**Metas → Simulador de cenários**: compara o cenário atual com um "e se", sem gravar nada.

- **Mês**, **Custos fixos a mais** (ex.: +200 de um funcionário), **Preços** (% de aumento), **CMV**, **Lucro desejado** e os **dias abertos** (ex.: abrir de segunda a sábado).
- A tabela mostra lado a lado custos fixos, margem, ponto de equilíbrio, metas, clientes por dia e custo fixo por dia aberto.

## Comparativo por dia da semana

**Metas → Comparativo por dia**: com os fechamentos de um período, mostra por dia da semana o faturamento médio, o ticket médio, a margem de contribuição e o que **sobra depois do custo fixo do dia**.
O custo fixo por dia é o custo fixo do mês ÷ dias abertos. Fechar um dia não elimina o aluguel, mas mostra quais dias pagam a própria parte.
