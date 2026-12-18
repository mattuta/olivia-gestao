# Casos de teste dourados

Valores calculados com precisão total e conferidos contra a planilha atual (`FICHA_CAFÉ_COADO_100ml`).
Comparar com escala 6 (custos) ou 4 (percentuais), arredondamento HALF_UP.
Estes testes **nunca** podem ser removidos ou ter o valor esperado alterado sem aprovação explícita.

## 1. Custo de insumo

| Caso | Compra | Esperado (R$/unidade base) |
|---|---|---|
| 1.1 | Café Estrada Real: 3 Pacotes (500 g), R$ 65,97 | 0.043980 /g |
| 1.2 | Açúcar sachê: 2 Caixas (Caixa = 400 Sachês, Sachê = 1 un), R$ 39,60 | 800 un; 0.049500 /un |
| 1.3 | Copo de papel: 1 Caixa (1000 un), R$ 294,50 | 0.294500 /un |
| 1.4 | Guardanapo: 5 Pacotes (50 un), R$ 13,00 | 250 un; 0.052000 /un |
| 1.5 | Polvilho doce: 4 Pacotes (1 kg), R$ 24,36 | 0.006090 /g (testa conversão kg→g) |
| 1.6 | Palito: embalagem "Pacote" sem conteúdo, nenhuma compra | custo 0 e flag `custo_incompleto = true` |
| 1.7 | Compra com quantidade 0 | erro de validação (sem divisão por zero) |
| 1.8 | Aninhado: Pacote = 50 un; Fardo = 10 Pacotes; compra 1 Fardo por R$ 55,00 | conteudo_base 500; 0.110000 /un |
| 1.9 | Preço informado por embalagem: 2 Caixas de açúcar a R$ 19,80 cada | preco_total 39.60; 0.049500 /un |
| 1.10 | Compra 1.2 feita; depois Caixa editada para 500 Sachês | compra antiga continua 800 un e 0.049500 /un |
| 1.11 | Compra usando embalagem do palito sem conteúdo | erro de validação "embalagem sem conteúdo" |
| 1.12 | Embalagem A contém B e B contém A | erro "ciclo de embalagens" |
| 1.13 | Sugestão pelo nome: "Açúcar cristal branco sachê 5g … CX 400 UN" | sugere "Caixa = 400 un" |

## 2. Preparação

| Caso | Entrada | Esperado |
|---|---|---|
| 2.1 | Café coado (lote): 150 g de café; rendimento 2 l | custo_lote 6.597000; custo/ml 0.0032985 |
| 2.2 | Preparação A usa B e B usa A | erro "ciclo de sub-receitas" |
| 2.3 | Componente com fator de correção 1,25: 100 g de insumo a 0,010000/g | custo_linha 1.250000 |
| 2.4 | Componente em ml num insumo em g, sem densidade | erro de unidade incompatível |

## 3. Produto / CMV individual

### 3.1 Café coado 100 ml (referência da planilha)
Componentes:
- 100 ml de **Café coado (lote)** → 0.329850
- 1 un açúcar sachê → 0.049500
- 1 un copo de papel → 0.294500
- 1 un palito (sem compra) → 0.000000 + aviso
- 1 un guardanapo → 0.052000
- Custo adicional "água + energia" R$ 0,05 (entra no CMV)

Preço de venda R$ 3,25; CMV alvo 0,25; taxas de venda 0.

| Resultado | Esperado | Planilha mostrava |
|---|---|---|
| custo_unitario | 0.775850 | R$ 0,78 |
| cmv_percentual | 0.2387 | 24% |
| preco_sugerido | 3.1034 | R$ 3,10 |
| margem_contrib | 2.474150 | — |
| markup | 4.1890 | — |
| status | ok (≤ alvo) | — |
| custo_incompleto | true (palito) | — |

### 3.2 Mesmo produto com taxas_venda_percentual = 0,03
- margem_contrib = 2.376650 (CMV e preço sugerido não mudam)

### 3.3 Cascata
Registrar nova compra de café: 1 × 500 g por R$ 30,00 (política `ultima_compra`) →
custo café 0.060000/g → lote 9.000000 → custo/ml 0.0045 → porção 0.450000 →
custo_unitario do produto 3.1 = **0.896000**, cmv 0.2757 → status **acima do alvo**.

## 4. CMV geral (mix)

### 4.1
Período com: Café coado 100 ml (caso 3.1) × 100 vendas; Produto teste (custo fixo 1,50, preço 5,00) × 50 vendas.
- custo_total = 152.585000
- faturamento_total = 575.000000
- cmv_geral = 0.2654

## 5. Índices e projeções
Cenário de teste (valores fictícios, exceto o aluguel):
- Contas fixas mês 1: aluguel 1.000; DAS 80; energia 250; água 80; internet 100; pró-labore 2.000
- Equipamentos: 6.000 com vida útil de 60 meses → depreciação 100
- CMV 0,30; perdas 0,03; meios de pagamento: Pix 50% / 0%, débito 30% / 1,5%, crédito 20% / 3,5%
- Lucro desejado 1.500; ticket médio 18; investimento inicial 15.000

| Caso | Esperado |
|---|---|
| 5.1 custos_fixos_mes (mês 1) | 3610.00 |
| 5.2 taxa_media | 0.0115 |
| 5.3 mc_pct | 0.6585 |
| 5.4 ponto_equilibrio | 5482.16 |
| 5.5 meta_mes | 7760.06 |
| 5.6 meta_dia simples com 22 dias abertos | 352.73 |
| 5.7 clientes_dia | 20 (19,6 arredondado para cima) |
| 5.8 meta_dia por peso: mês com 4 de cada ter, qua, qui, sex, sáb, dom; pesos ter–sex 1, sáb 2, dom 1,5 (Σ = 30) | ter 258.67; sáb 517.34; dom 388.00 |
| 5.9 mês 7 (aluguel 1.200 pela vigência) | custos_fixos 3810.00; ponto_equilibrio 5785.88 |
| 5.10 margem_seguranca com faturamento 6.500 (mês 1) | 0.1566 |
| 5.11 lucro_projetado com faturamento 6.500 | 670.25 |
| 5.12 payback com faturamento = meta_mes (lucro 1.500 + depreciação 100 = caixa 1.600) | 9.375 (9,4 meses) |
| 5.13 projecao_fechamento: 3.000 faturados em 10 dias abertos de 22 | 6600.00 |
| 5.14 conta anual de 600 (alvará) | soma 50.00 por mês |
| 5.15 conta "eventual" | não entra na meta nem no ponto de equilíbrio |
| 5.16 caixa (lucro + depreciação) ≤ 0 | payback = "não se paga" (sem divisão por zero) |
| 5.17 participação real: recebidos nos fechamentos Pix 600, débito 250, crédito 150 | Pix 0.6000; débito 0.2500; crédito 0.1500; taxa_media 0.0090 |
| 5.18 participação real com sobra de arredondamento: três meios com o mesmo valor; e valores 1, 1, 4 | 0.3334 / 0.3333 / 0.3333 (empate: sobra no primeiro); 0.1667 / 0.1667 / 0.6666 (sobra −0,0001 no maior) |
| 5.19 payback com lucro −50 e depreciação 100 (caixa 50) | 300 meses |

## 8. Estoque e CMV real

Café: Pacote 500 g. Compra A = 3 Pacotes por R$ 65,97 (1500 g, 0,043980/g); compra B = 1 Pacote por R$ 30,00 (0,060000/g).

| Caso | Cenário | Esperado |
|---|---|---|
| 8.1 | A (01/11) → saída avulsa 500 g (03/11) → B (05/11), política `media_ponderada` | saldo 1500 g; custo médio **0.049320** (= 73,98 ÷ 1500) |
| 8.2 | A (01/11) → inventário conta 200 g (04/11) → B (05/11) | saldo 700 g; custo médio **0.055423** (= 38,796 ÷ 700) |
| 8.3 | Inventário conta 0 (ou saldo negativo) antes de B | custo médio = custo de B, 0.060000 |
| 8.4 | Açúcar: inventário conta 2 Caixas (400) + 37 Sachês soltos, custo 0.049500 | 837 un; valor **41.431500**; editar a Caixa depois não muda a contagem |
| 8.5 | Inicial: café 1000 g (43,98) + açúcar 837 un (41,4315); compra A no período; final: café 700 g (30,786) + açúcar 400 un (19,80); faturamento 400,00 | EI 85.411500; compras 65.97; EF 50.586000; **CMV real 100.795500**; **0.2520**; consumo café 1800 g / 79.164000 |
| 8.6 | Insumo comprado e não contado no final; outro com final > inicial + compras; faturamento 0 | avisos "não contado" e "consumo negativo"; CMV % indefinido (sem divisão por zero) |
| 8.7 | Café coado 100 ml (lote 150 g → 2 L) explodido por unidade | café **7,5 g**; açúcar, copo 1 un cada; bolo de 12 fatias com 1 kg de laranja FC 1,25 → 104,1666666667 g/fatia (sem acumular arredondamento) |
| 8.8 | 1500 g a 0,04398 → baixa de 150 g → compra 500 g por 30,00 | saldo esperado 1850 g; custo médio **0.047985** (pesa os 1500 g físicos); inventário de 1700 g → ajuste −150 g |
| 8.9 | Inventário 20/11: café 1000 g; fechamento 22/11: 20 cafés vendidos + 2 descartados (+ 2 reaproveitados, ignorados); inventário 25/11: café 800 g | baixa 165 g (saldo esperado 835 g); real 200 g → desvio **+35 g = R$ 1,539300** |

## 9. Histórico e alerta de custo

Café: compra A (01/11) = 3 Pacotes (500 g) por R$ 65,97; B (10/11) = 2 Pacotes por R$ 50,00; C (15/11) = dois itens de 2 Pacotes, R$ 50,00 + R$ 39,94.

| Caso | Cenário | Esperado |
|---|---|---|
| 9.1 | Variação de B sobre A | 0.043980 → 0.050000; variação **0.136880** (+13,7%); alerta com limite 10%, não com 15% |
| 9.2 | C soma os dois itens | 2000 g; 89.94; **0.044970**; variação **−0.100600** (queda não alerta) |
| 9.3 | Limite 0 (ou vazio); primeira compra | sem alerta; A sem variação |

## 10. Planejamento do cardápio

Café coado 100 ml: custo 0.775850, preço atual 3,25, alvo 0,25.

| Caso | Cenário | Esperado |
|---|---|---|
| 10.1 | Preço planejado 3,50 / 2,90 / vazio | 3,50 → CMV **0.2216714286** (ok), margem 2.724150, sugerido 3.103400; 2,90 → **0.2675344828** (acima); vazio → usa 3,25, sem mudança de preço |
| 10.2 | Bebidas: café (3,50) + Cappuccino (custo 1,20, 6,00, inativo); Salgados: pão de queijo (0,90, atual 5,00); ativos hoje: café, pão de queijo, bolo (CMV 0,2387 / 0,18 / 0,30) | Bebidas CMV médio **0.2108357143**, preços 3,50–6,00; rascunho **0.2005571429**; atual 0.2395666667; entra Cappuccino; sai Bolo |
| 10.3 | Mesmo produto em duas seções; produto sem preço | erro "aparece mais de uma vez"; status "sem preço", sem CMV nem margem |

## 11. Contas a pagar

Aluguel 1.000 dia 10 (até 31/12/2026); Internet 120 dia 5, R$ 110 até dia 3; Alvará anual 600 em março dia 31; Contador 300 sem dia; Reforma eventual 2.000 em 20/12/2026.

| Caso | Cenário | Esperado |
|---|---|---|
| 11.1 | Nov/2026, hoje 03/11 | Internet 05/11 **desconto disponível** (até 03/11: 110; dia 04: 120); Aluguel 10/11 a vencer; Contador sem dia; previsto **1.420,00**; desconto disponível 10,00 |
| 11.2 | Internet paga 03/11 por 110 | paga, economia **10,00**; dia 10 Aluguel vence hoje; dia 11 vencida; pago 110, a pagar 1.300, vencido 1.000 |
| 11.3 | Dez/2026, fev e mar/2027; Seguro 90 dia 31 | dez: Internet, Aluguel, Reforma, Seguro, Contador; fev: Seguro em **28/02**, sem Aluguel (vigência acabou); mar: Alvará em 31/03 |

## 14. Ideias e mix estimado no planejamento

Café coado 100 ml como em 10 (custo 0.775850, alvo 0,25) a 3,50; Pão de queijo custo 0,90 a 5,00 (alvo 0,30); ideia **Torta de limão** custo estimado 2,40 a 9,00; ideia **Chá gelado** sem custo a 7,00; CMV alvo padrão 0,30; variáveis do mix 0,0415 (taxa média 0,0115 + perdas 0,03).

| Caso | Cenário | Esperado |
|---|---|---|
| 14.1 | Café (3,50) + Torta + Chá | Torta CMV **0.2666666667** (ok), sugerido 8.000000, margem 6.600000, sem mudança de preço e não "entra"; Chá "custo a definir" (sem CMV/margem); CMV médio do rascunho **0.2441690477** (Chá fora); custo estimado negativo → erro |
| 14.2 | Mix por dia: café 40, pão de queijo 30, torta 5, chá 10, bolo (custo 1,00, preço 6,00) sem quantidade | faturamento **335.000000**, custo **70.034000**, CMV do mix **0.2090567164** (média simples 0.2087511905), MC **251.063500** (**0.7494432836**); 1 item fora do mix (chá); bolo sem quantidade não conta |
| 14.3 | O mix de 14.2 (sem chá e bolo), meta do dia 352,73, 22 dias abertos, fixos 3.610,00 | cobertura **0.9497349247**; mês: faturamento 7370.000000, MC 5523.397000, resultado **1913.397000**; sem meta → sem cobertura |

## 15. Importar cupom fiscal (NFC-e)

Cupom de teste `tests/fixtures/cupons/nfce-padrao.html`: café 3 UN 65,97; açúcar sachê 2 CX 39,60; queijo 0,456 KG 478,80; total 584,37, desconto 4,37, valor a pagar **580,00**.

| Caso | Cenário | Esperado |
|---|---|---|
| 15.1 | Rateio do desconto | café **65,48**, açúcar **39,30**, queijo **475,22** (soma 580,00); 3 × 1,00 pagando 2,00 → 0,66 / 0,67 / 0,67 (sobra no maior, o primeiro) |
| 15.2 | Importar café (3 Pacotes de 500 g) e açúcar (2 Caixas de 400), queijo desligado | café **0,043653/g**, açúcar **0,049125/un**; de-para do queijo = ignorar; açúcar fator 1; no próximo cupom, café com fator 2 → 6 Pacotes |
| 15.3 | Cupom real da SEFAZ-DF (`cupom-df.html` e o mesmo colado em texto) | RR COMERCIO DE EMBALAGENS EIRELI, emissão 17/11/2026, 4 itens (quantidade "1.0000" → 1), valor a pagar **80,69** = soma dos itens; colado de outro cupom → erro "outro cupom"; página do captcha → erro |
| 15.4 | Insumo novo pelo cupom: "QUEIJO MUSSARELA KG" (0,456 KG, 475,22 rateado) | sugere g, Quilo = 1 kg (conteúdo 1000 g, padrão de compra), categoria Ingrediente; registrado → custo **1,042149/g**; "PCT 100 UN" → Pacote = 100 un; "1,01 KG" em PCT → Pacote = 1,01 kg; "18ML" em UN → Unidade = 18 ml; unidade incompatível → erro; colaborador não vê o + |

## 19. PDV

Produtos: Café coado 100 ml **3,25** (custo 0,7759), Pão de queijo **4,00** (custo 0,80), Suco 300 ml **3,00**. Combo: 2 pães de queijo + 1 café coado a **10,00** (custo 2,3759). Meios: Dinheiro (meio dinheiro do PDV), Pix, Crédito. Limite de desconto do colaborador 0,10.

| Caso | Cenário | Esperado |
|---|---|---|
| 19.1 | 1 café + 2 pães, Dinheiro recebido 20,00 | total **11,25**; pagamento Dinheiro 11,25; troco **8,75** |
| 19.2 | Mesma venda, Pix 5,00 + Dinheiro recebido 10,00 | Dinheiro 6,25, troco **3,75**; Pix 5,00 + Crédito 6,00 → bloqueia (faltam 0,25); Pix 12,00 → bloqueia (só dinheiro passa do total) |
| 19.3 | 1 café + 2 pães + 1 suco (14,25), desconto da venda 0,03 | rateio 0,01 / 0,02 / 0,01 → sobra −0,01 no maior (pães): **0,01 / 0,01 / 0,01**; total **14,22**. Desconto 10% → **1,43** (1,425 `HALF_UP`): **0,33 / 0,80 / 0,30**, total **12,82** |
| 19.4 | 1 combo | total **10,00**; custo gravado **2,375900**; no fechamento: Pão de queijo **2**, Café coado **1**; mudar o combo depois não muda o consolidado |
| 19.5 | Cortesia de 1 pão de queijo | total **0**, sem pagamento; fechamento: Pão de queijo 1; não conta no nº de vendas; colaborador → bloqueado (100% > 10%) |
| 19.6 | Conferência: fundo 100,00; vendas em dinheiro 11,25 (19.1) e 6,25 (19.2); suprimento 50,00; sangria 80,00; contado 87,00 | esperado **87,50**; diferença **−0,50** (falta) |
| 19.7 | Dia com 19.1, 19.2, 19.4 (Crédito 10,00), 19.5 e uma venda cancelada (1 café, Pix 3,25) | Dinheiro **17,50**, Pix **5,00**, Crédito **10,00**; faturamento **32,50**; nº de vendas **3**; vendas: Café coado **3**, Pão de queijo **7**; a cancelada não entra |
| 19.8 | Já existe fechamento digitado no dia (com sobras e observação) | sem confirmação nada muda; confirmado → pagamentos, vendas, faturamento e nº de vendas do PDV; sobras e observação mantidas |
| 19.9 | `pdv_ativo` desligado | menu, permissões e Início iguais aos de antes da fase (só o dono vê a mais **Configuração do PDV**); telas do PDV bloqueadas (403) para todos |

### 19.10–19.14 Mesas (fase 19c)

Mesa 7: 2 cafés (3,25), 2 pães de queijo (4,00) e 1 suco (3,00).

| Caso | Cenário | Esperado |
|---|---|---|
| 19.10 | Lançar em duas vezes e dividir em 3 partes iguais | total **17,50**; partes **5,84 / 5,83 / 5,83**; depois da terceira a conta fica paga, com 3 pagamentos |
| 19.11 | Desconto da conta 1,75 (10%); os cafés por itens no Pix | itens **5,85 / 7,20 / 2,70**, total **15,75**; parte dos cafés **5,85**; depois disso o desconto não muda e os cafés não saem nem são pagos de novo |
| 19.12 | O resto (9,90) em 2 partes; uma em dinheiro com nota de 10 | partes **4,95 / 4,95**; troco **5,05**; parte de 5,00 → bloqueia (passa do que falta); fechamento do dia: **1** atendimento, faturamento **15,75** (Pix somado das duas partes); gaveta esperada **104,95** |
| 19.13 | Mesa 9 aberta (suco, 1,00 pago); trocar a 7 para 9; trocar para "Varanda 2"; juntar na 9 | trocar para 9 → bloqueia; vira "Varanda 2"; juntada: mesa 9 com total **20,50**, falta **19,50**, 4 itens; a 7 fica cancelada "Juntada na mesa 9" |
| 19.14 | Abrir a 7 de novo; número em branco; fechar o caixa com a 7 aberta | bloqueia nos três |

### 19.15–19.17 Relatório e impressão (fase 19b)

Dia do caso 19.7 (a cancelada fora); as duas primeiras vendas às 8h, o combo e a cortesia às 9h.

| Caso | Cenário | Esperado |
|---|---|---|
| 19.15 | CMV praticado do dia | a preço de tabela **36,50**; cortesias **4,00**; descontos **0**; cobrado **32,50**; custo **7,9277**; CMV tabela **21,7%** (0,2171972603), praticado **24,4%** (0,2439292308), **+2,7 p.p.**; pão de queijo: 5 un, 20,00 → 16,00, custo 4,00, 20,0% → 25,0% |
| 19.16 | Vendas por hora | 8h: **2** atendimentos, **22,50**, ticket **11,25**; 9h: **1** atendimento (a cortesia não conta), **10,00**; num período de 2 dias com venda, a média por dia divide por 2 |
| 19.17 | Impressos | comprovante da venda 1 com recebido 20,00 e troco **8,75** e "NÃO É DOCUMENTO FISCAL"; pedido do combo sem nenhum "R$", com os produtos do combo; pedido da mesa só com o último lançamento; conta da mesa 10,50 com 1,50 pago dividida por 3 → **3,00** cada; sem login → login do PDV; PDV desligado → 403 |

### 19.18–19.21 Mapa do salão (fase 19d)

Mesas 1 a 6 (área Salão, 4 lugares) e Varanda 1 (área Varanda); agora = 03/12/2026.

| Caso | Cenário | Esperado |
|---|---|---|
| 19.18 | Situação | conta aberta → **ocupada** (mesmo com reserva); reserva de hoje → **reservada** (às 19:15, vista às 19:40: **atrasada 25 min**); reserva de outro dia → **livre** |
| 19.19 | Criar de 1 a N | com 2 e 5 já cadastradas, "1 a 6" cria **1, 3, 4, 6**; "1 a 8" depois do salão cria **7, 8**, no fim da ordem; "varanda  1" repete Varanda 1 → recusado; 0 a 5, 5 a 4 e 1 a 101 → recusados |
| 19.20 | Mapa | conta na 2, conta "Balcão alto" e reserva na 4 → **5 livres, 1 ocupada, 1 reservada**, áreas Salão e Varanda, "Balcão alto" **fora do mapa**; mesa 2 inativa → a conta dela vai para fora do mapa |
| 19.21 | Reserva do dia | reservar a 4 para Joana às 19:30 → reservada; abrir a conta da 4 → a reserva acaba (ocupada); reservar mesa ocupada → recusado; reserva da 5 hoje → livre amanhã |

### 20.1 Validade (fase 20)

Leite integral (Caixa = 1 l); hoje = 06/12/2026; aviso de 3 dias.

| Caso | Cenário | Esperado |
|---|---|---|
| 20.1 | Quanto resta e situação | compras de 2 Caixas em 01/12 (validade 06/12), 03/12 (08/12) e 05/12 (15/12); saída de 3500 ml → saldo 2500 ml: a de 05/12 fica com **2000 ml** (ok), a de 03/12 com **500 ml** (**vence em 2 dias**, ≈ 0,5 Caixa), a de 01/12 **acabou** (não aparece); 1 aviso. Descartar 2 Caixas com 1200 ml usados → saída de perda de **800 ml** |
| 20.2 | Feito na casa | bolo com prazo de 3 dias feito em 06/12 → validade **09/12** (vencendo, 3 dias); preparação sem prazo → validade informada, unidade do rendimento; validade antes do dia feito → recusada; lotes de 01/12 (validade 04/12) e 04/12 (06/12) → **Vencido** e **Vence hoje**; Acabou/Descartado tiram dos avisos |

### 21.1–21.2 Equipe (fase 21a)

| Caso | Cenário | Esperado |
|---|---|---|
| 21.1 | Remuneração com vigência | diária R$ 100,00 de 01/11 a 30/11 e R$ 120,00 desde 01/12 → em 31/10 **nenhuma**, em 30/11 **100,00**, em 01/12 e depois **120,00**; período até 01/12 e outro desde 01/12 → **se cruzam** (recusado); **Novo valor** mensal R$ 2.000 + 20% desde 01/12 sobre a diária desde 01/11 → a diária termina em **30/11**; nova data igual ou antes do último início → recusada |
| 21.2 | CPF | 529.982.247-25 **válido** (guardado 52998224725); 529.982.247-24, 111.111.111-11 e 10 dígitos **inválidos**; CPF repetido e login já ligado a outra ficha → recusados |
| 21.3 | Login simples e PIN | " Ana " entra como **ana** (com a senha dela); dono@olivia.test entra pelo e-mail; senha errada por usuário → registro "falhou para “ana”"; usuário "ANA" repetido, "ana souza" e PIN "12" → recusados; sem usuário e sem e-mail → recusado. Trocar operador do dono para a Ana: PIN 0000 → **PIN errado** (continua o dono, fica no registro); 1234 → logado como Ana; o dono sem PIN não aparece como operador; depois de 5 erros → **Muitas tentativas** mesmo com o PIN certo |
| 21.4 | Turno e escala | 08:00–14:00 = **6 h**; 09:00–17:30 com 30 min = **8 h**; 22:00–02:00 = **4 h**; 07:10–11:00 = **3,83 h**; intervalo ≥ turno → recusado. Turno da Ana (diária 120) em 14, 15 e 16/12 → custo previsto **360,00** (Carla mensal: "mensal"); 15/12 faltou, **Conferir dia** 14/12 → trabalhou, 16/12 continua a conferir; copiar a semana → 3 turnos sem ponto, copiar de novo não repete |
| 21.5 | Pagamento por diária e por hora | Ana (diária 120): trabalhou 01, 02 e 04/12 (dois turnos no dia 4), faltou 03, 05 a conferir → **360,00**, aviso "1 turno(s) da escala a conferir" (não fecha); extra 30 e adiantamento 100 → **290,00**; fechado: mês travado para a Ana (a Carla continua livre), recibo com "3 diária(s) × R$ 120,00"; reaberto e o dia 5 trabalhado → **410,00**. Por hora 15 até 15/12 e 18 depois: 8 h + 5,5 h → 120,00 + 99,00 = **219,00** |
| 21.6 | Mensal proporcional | 2.000 o mês inteiro → **2.000,00** ("Mês cheio"); admissão 10/12 → **1.419,35** ("22 de 31 dias (10/12 a 31/12)"); 1.800 até 14/12 + 2.000 desde 15/12 → 812,90 + 1.096,77 = **1.909,67**; desligamento 20/12 → **1.290,32**; vigência só em 2027 → nada |
| 21.7 | Equipe nas metas | aluguel 1.000 + pró-labore 3.000 → fixos **4.000,00** (chave desligada); ligada: Carla mensal 2.000 + 20% → **2.400,00**; Ana diária 120 com 3 dias nas semanas de 30/11 e 07/12 (a falta de 10/12 fora; hoje 16/12) → 720 × 31 ÷ 14 = **1.594,29** → fixos **7.994,29**; conta "Ajudante de fim de semana" em Pessoas → aviso (o pró-labore não); desligada no dia 20 com mensal 2.000 → 1.290,32 |

### 17.1–17.2 Lista de compras (fase 17)

| Caso | Cenário | Esperado |
|---|---|---|
| 17.1 | Conta da lista | café coado (7,5 g de café + 1 copo) × 140, pão de queijo (20 g de polvilho + 10 g de manteiga) × 84, outro produto com 4 g de manteiga × 75: café **1.050 g → 3 Pacotes de 500 g** (sobra 450, **R$ 65,97**), copo **140 → 1 Caixa de 1000** (R$ 294,50), polvilho **1.680 g → 2 Pacotes de 1 kg** (R$ 12,18), manteiga **1.140 g → 6 Tabletes de 200 g** (sem custo); com estoque de 800 g de café → compra 250 g = 1 pacote; saldo negativo conta como 0; estoque que cobre → 0 embalagens; sem embalagem → unidade base, custo pela quantidade |
| 17.2 | Pela média | 250 cafés em 20 fechamentos × 7 dias = 87,5 → **88**; sem fechamento → 0. Fechamentos de 20 e 30 cafés (e um fora dos 28 dias) → **175** para 7 dias → **1.312,5 g** de café → **3 × Pacote de 500 g**, sobra 187,5 g, **R$ 65,97**; 14 dias → 350; com estoque (compra 1.500 + entrada 1.500 − baixa 2.625) **375 g** → 1 pacote para 100 cafés; colaborador não vê custo |

### 23.1–23.2 Comparar maquininhas

| Caso | Cenário | Esperado |
|---|---|---|
| 23.1 | Custo do mês | débito 6.000, crédito 3.000, Pix 1.000 (dinheiro 5.000 fora). Sem mensalidade 1,37/3,15/0% + máquina 238,80 em 12 meses → **196,60** (taxas 176,70 + fixo 19,90; efetiva 1,97%; economiza **82,10**/mês da atual); com mensalidade 0,99/2,49/0,5% + 69,90 → **209,00**, vira acima de **R$ 13.297,87**; atual 1,99/4,98/0,99% → **278,70**, mais barata só abaixo de **R$ 1.950,98**. Sem volume → sem taxa efetiva nem virada; volume negativo e preço sem meses → recusados |
| 23.2 | Volumes e aplicar | 2 fechamentos com débito 200 + 100 e crédito 100, mês com 25 dias abertos → débito **3.750,00**, crédito **1.250,00** (dinheiro fora); sem fechamento → meta × participação; **Usar estas taxas** → Débito 0,99%, Crédito 2,49%, Pix 0,5%, Dinheiro sem mudar, e a maquininha vira a atual (a antiga deixa de ser); colaborador não acessa |

### 22.1–22.2 Atualizar preços e custo projetado

| Caso | Cenário | Esperado |
|---|---|---|
| 22.1 | Custo projetado | Fermento seco sem compra, Pacote 500 g projetado a **R$ 21,43** → **0,042860/g**; ficha com 14 g → linha **R$ 0,60** "(projetado)" e aviso "Custo projetado: Fermento seco"; sub-receita com o fermento → o produto que a usa também avisa; projeção com custo de compra existente → ignorada (vale a compra); sem compra e sem projeção → incompleto; apagar a projeção → incompleto de novo |
| 22.2 | Atualizar preços | café (Pacote 500 g) a 30,00 × 2 e copo sem quantidade (1 Caixa) a 300,00 → **uma compra** com 2 itens: café 60,00 (1.000 g → **0,060000/g**, alerta de alta), copo **0,300000/un**; linhas vazias ignoradas; preço negativo ou quantidade 0 → erro na linha, nada gravado; insumo sem compra: preço → projeção (sem compra); com "Comprei" → item de compra; colaborador não acessa |
