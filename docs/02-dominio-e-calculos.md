# Domínio e cálculos (fonte da verdade)

Todas as contas usam `BigDecimal` com escala interna de **6 casas** (custos) e arredondamento `HALF_UP` apenas na exibição.

## 1. Unidades

| Unidade informada | Unidade base | Fator |
|---|---|---|
| g | g | 1 |
| kg | g | 1000 |
| ml | ml | 1 |
| l | ml | 1000 |
| un | un | 1 |

Conversão entre grupos (g ↔ ml) só com densidade cadastrada no insumo (fase futura). Sem densidade → erro de validação.

## 2. Embalagens de compra

O problema da planilha: a quantidade era digitada "solta" (800 açúcares, 250 guardanapos) e não batia com a embalagem descrita ("CX 400 UN", "PT 50 FL"). Agora **o que se compra é sempre uma embalagem cadastrada**, e o sistema calcula quantas unidades base isso representa.

Cada insumo tem uma ou mais **embalagens**. Uma embalagem contém:
- **unidades base diretamente** (ex.: Pacote = 500 g; Sachê = 1 un), **ou**
- **N unidades de outra embalagem do mesmo insumo** (ex.: Caixa = 400 sachês; Fardo = 10 pacotes).

```
conteudo_base(embalagem) =
    se contém unidade base:   quantidade_contida × fator_unidade
    se contém outra embalagem: quantidade_contida × conteudo_base(embalagem_filha)
```

Exemplos:

| Insumo | Embalagens | Conteúdo base |
|---|---|---|
| Açúcar sachê 5 g | Sachê = 1 un; **Caixa = 400 sachês** | Caixa = 400 un |
| Guardanapo 24x22 | **Pacote = 50 un** | 50 un |
| Copo de papel | **Caixa (milheiro) = 1000 un** | 1000 un |
| Palito para café | Pacote = **? un (pendente)** | — |
| Café Estrada Real | **Pacote = 500 g** | 500 g |
| Polvilho doce | **Pacote = 1 kg** | 1000 g |
| Exemplo aninhado | Pacote = 50 un; **Fardo = 10 pacotes** | Fardo = 500 un |

Regras:
- Embalagem filha precisa ser do mesmo insumo; sem ciclos; profundidade máxima 3.
- Embalagem sem conteúdo informado **não pode ser usada em compra** (validação no formulário). O insumo fica sem custo → aviso "custo incompleto" nas fichas.
- O formulário de embalagem mostra a frase de conferência: *"1 Caixa = 400 Sachês = 400 un"*.
- **Ajuda opcional:** ao cadastrar insumo, sugerir embalagem lendo o nome (regex para `CX|CAIXA|PT|PCT|PACOTE|FD|FARDO` + número + `UN|FL|G|KG|ML|L`). Ex.: "…CX 400 UN" → sugere "Caixa = 400 un". Só sugere; o usuário confirma.

## 3. Custo do insumo (a partir da compra)

O item de compra registra: **embalagem**, **quantidade de embalagens** e o preço, informado como **total** ou **por embalagem** (o formulário converte; grava sempre `preco_total`).

```
quantidade_total_base = qtd_embalagens × conteudo_base(embalagem)
custo_unitario_base   = preco_total ÷ quantidade_total_base
```

O item de compra guarda uma **cópia** de `conteudo_base` no momento da compra. Se a embalagem for editada depois, compras antigas não mudam.

Exemplos (planilha atual, já corrigida):
- Café Estrada Real: 3 Pacotes (500 g), R$ 65,97 → 1500 g → **R$ 0,043980/g**
- Açúcar sachê: 2 Caixas (400 un), R$ 39,60 → 800 un → **R$ 0,049500/un**
- Copo de papel: 1 Caixa (1000 un), R$ 294,50 → **R$ 0,294500/un**
- Guardanapo: 5 Pacotes (50 un), R$ 13,00 → 250 un → **R$ 0,052000/un**
- Polvilho doce: 4 Pacotes (1 kg), R$ 24,36 → 4000 g → **R$ 0,006090/g**
- Palito: R$ 17,40 por pacote — **sem custo até informar quantos palitos vêm no pacote**

**Custo projetado** (insumo nas fichas e ainda não comprado): preço estimado de uma embalagem do insumo.
```
custo_projetado = preco_projetado ÷ conteudo_base(embalagem)          (6 casas, HALF_UP)
custo_vigente   = custo das compras (pela política); sem compra até a data → custo_projetado; sem os dois → incompleto
```
Com custo projetado, a ficha calcula normalmente e avisa **"custo projetado"** (não "custo incompleto"), listando os insumos, inclusive dentro de sub-receitas. A primeira compra substitui a projeção. Ex.: Fermento seco, Pacote 500 g a R$ 21,43 → **R$ 0,042860/g**; 14 g na ficha = R$ 0,60.

**Atualizar preços**: lista de todos os insumos ativos; as linhas com preço (por embalagem) e quantidade (vazio = 1) viram **uma compra** com `preco_total = preço × quantidade`, pela regra desta seção. Linha de insumo sem compra, sem marcar "Comprei", grava o custo projetado.

**Política de custo do insumo** (configuração global):
- `ultima_compra` (padrão no MVP): custo da compra mais recente.
- `media_ponderada` (fase 8): média ponderada pelo saldo em estoque (seção 9). Trocar a política recalcula todos os insumos e fichas.

## 4. Componente de uma ficha

Cada linha de uma preparação ou produto aponta para um **insumo** ou uma **preparação**.

```
qtd_base        = quantidade × fator_unidade
qtd_bruta       = qtd_base × fator_correcao          (fator_correcao ≥ 1; padrão 1)
custo_linha     = qtd_bruta × custo_unitario_base_do_componente
```

`fator_correcao` (FC) cobre perdas de limpeza/preparo (ex.: casca de fruta, FC 1,25). Opcional; padrão 1.

## 5. Preparação (sub-receita, feita em lote)

```
custo_lote              = Σ custo_linha
custo_unitario_base     = custo_lote ÷ rendimento_base        (R$/g, R$/ml ou R$/un)
```

Exemplo — **Café coado (lote)**: 150 g de café → rende 2 L (2000 ml)
- custo_lote = 150 × 0,04398 = **R$ 6,597000**
- custo por ml = 6,597 ÷ 2000 = **R$ 0,003299/ml** (exato: 0,0032985)

Preparação pode ter outra preparação como componente (ex.: "calda" dentro de "bolo"). Ciclos são proibidos.

## 6. Produto (ficha de venda)

Composto de: preparações, insumos (incluindo embalagens/descartáveis) e **custos adicionais por unidade** (ex.: "água + energia", valor fixo em R$).

```
custo_unitario  = Σ custo_linha + Σ custos_adicionais (marcados como "entra no CMV")
cmv_percentual  = custo_unitario ÷ preco_venda
preco_sugerido  = custo_unitario ÷ cmv_alvo
margem_contrib  = preco_venda − custo_unitario − (preco_venda × taxas_venda_percentual)
markup          = preco_venda ÷ custo_unitario
status          = ok se cmv_percentual ≤ cmv_alvo; senão "acima do alvo"
```

`taxas_venda_percentual` (taxa de maquininha etc.) é configuração global opcional (padrão 0) e **não** entra no CMV, só na margem.

Produto também pode ter **rendimento > 1** quando a ficha de venda é feita por lote (ex.: 1 assadeira = 12 fatias de bolo); nesse caso `custo_unitario = (Σ componentes) ÷ rendimento + custos_adicionais`.

## 7. CMV geral

### 7.1 CMV teórico do período (pelo mix de vendas) — MVP
Para um período com quantidades vendidas `q_i` de cada produto:
```
custo_total       = Σ (custo_unitario_i × q_i)
faturamento_total = Σ (preco_venda_i × q_i)
cmv_geral         = custo_total ÷ faturamento_total
```
Usa o custo **vigente na data do cálculo** (MVP). Fase futura: congelar custo por período.

### 7.2 CMV do cardápio (sem mix)
Média simples dos CMV% dos produtos ativos — só como indicador; deixar claro na tela que não é ponderado.

### 7.3 CMV real (inventário) — fase do estoque
```
cmv_real_R$ = estoque_inicial_R$ + compras_periodo_R$ − estoque_final_R$
cmv_real_%  = cmv_real_R$ ÷ faturamento_real_periodo
```
A diferença entre CMV real e teórico indica desperdício, porcionamento errado ou furo de estoque.

Entre um inventário **inicial** (dia D1) e um **final** (dia D2), ambos fechados:
- estoques valorizados pelo custo gravado ao fechar cada inventário (quantidade contada × custo do insumo na data);
- compras e faturamento (fechamentos do dia) de **D1 + 1 até D2** — o inventário é contado no fim do dia;
- insumo não contado num dos inventários entra como 0 **com aviso**; consumo negativo (final > inicial + compras) é sinalizado (erro de contagem ou compra não lançada);
- faturamento 0 → CMV real % indefinido (sem divisão por zero);
- teórico do mesmo intervalo = mix das vendas por produto dos fechamentos (7.1); sem vendas por produto, não há comparação.
- **desvio por insumo** (só para insumos contados nos dois inventários): `consumo_real − consumo_esperado` (baixa teórica do intervalo, seção 10), valorizado pelo custo gravado no inventário final (ou inicial, ou o vigente). Positivo = saiu mais do que as fichas previam.

## 8. Regras de qualidade de dados
- Insumo sem compra → custo 0 + aviso "custo incompleto" na ficha (nunca erro/divisão por zero).
- Compra com quantidade 0 → bloqueada na validação.
- Compra só aceita embalagem com conteúdo informado; embalagem em uso não pode ser excluída (só desativada).
- Rendimento 0 → bloqueado.
- MC % ≤ 0 → ponto de equilíbrio "impossível" (mensagem clara, sem divisão por zero).
- CMV alvo entre 0,05 e 0,95.
- Ao mudar custo de insumo: recalcular cascata (insumo → preparações → preparações que usam preparações → produtos).

## 9. Estoque (fase 8)

O saldo **esperado** de um insumo é calculado, não guardado, a partir de:

| Evento | Efeito no saldo | Efeito no custo médio |
|---|---|---|
| Compra (item de compra) | + quantidade_total_base | `(saldo × custo_médio + preco_total) ÷ (saldo + quantidade)`; com saldo ≤ 0 ou sem custo, vira `preco_total ÷ quantidade` |
| Entrada avulsa | + quantidade | não muda |
| Saída avulsa (perda, consumo interno, doação) | − quantidade (pode ficar negativo → alerta) | não muda |
| Baixa pelas vendas (seção 10) | − quantidade | não muda e **não pesa** na média |
| Inventário fechado | saldo = contado (o ajuste é o desvio em relação ao esperado) | não muda |

- Ordem: por data; no mesmo dia, o inventário vem **depois** de compras e movimentos (contagem no fim do dia).
- Custo médio com 6 casas, `HALF_UP` a cada compra. Sem compra → "custo incompleto".
- O peso da média é o **saldo físico** (sem a baixa teórica): a baixa depende das fichas, e o custo das fichas depende do custo do insumo. Assim editar uma ficha nunca muda o custo dos insumos.
- Contagem por embalagem: `quantidade × conteúdo_base` (cópia do conteúdo da embalagem, como na compra); linha sem embalagem já está na unidade base. Várias linhas do mesmo insumo são somadas ("2 Caixas + 37 un = 837 un").
- Valor do estoque = saldo × custo vigente; saldo ≤ 0 vale R$ 0.
- Só inventário **fechado** entra no saldo e no CMV real. Ao fechar, grava o custo de cada insumo **na data do inventário** (pela política); reabrir descarta esse custo.

## 10. Baixa teórica pelas vendas (fase 8)

Para cada fechamento do dia, por produto:
```
consumido = vendido + Σ sobras com destino descarte ou consumo
vendido   = quantidade lançada no fechamento; sem ela, produzido − sobra; sem dado, 0
```
Sobra **reaproveitada** não entra: é vendida (e contada) no dia seguinte.

A ficha de venda é explodida até os insumos (por unidade vendida):
```
insumo direto:   qtd_base × FC ÷ rendimento_produto
preparação:      fração_lote = qtd_base × FC ÷ rendimento_produto ÷ rendimento_base_preparação
                 e cada componente da preparação entra × fração_lote (em cascata, ciclos proibidos)
```
Contas em fração exata (`BigRational`), arredondando a 10 casas por unidade; a baixa do dia por insumo = Σ consumido × consumo por unidade, arredondada a 3 casas.
Exemplo: Café coado 100 ml → 100 ml de um lote de 2 L com 150 g de café = **7,5 g** de café + 1 copo + 1 sachê + 1 palito + 1 guardanapo.

As fichas usadas são as **vigentes** (como o CMV teórico do MVP). Ficha que não pode ser explodida aparece como aviso e não baixa nada.

## 11. Histórico e alerta de alta do custo (fase 9)

Cada **compra** de um insumo vira um ponto do histórico (itens do mesmo insumo na mesma compra somados, como na última compra):
```
custo_compra = Σ preco_total ÷ Σ quantidade_total_base          (6 casas, HALF_UP)
variacao     = (custo_compra − custo_compra_anterior) ÷ custo_compra_anterior   (fração, 6 casas)
```
Ordem: data e id da compra. A primeira compra (ou anterior com custo 0) não tem variação.

**Alerta de alta:** `variacao > alerta_alta_insumo` (configuração, padrão 0,10 = 10%; 0 desliga). Compara compra com compra, qualquer que seja a política de custo.
- Ao salvar a compra: aviso para cada insumo da compra em alta.
- No painel inicial: a **última** compra de cada insumo ativo, se for de até 30 dias atrás.
- Impacto: produtos ativos que ficavam dentro do CMV alvo com o custo vigente na **véspera** da compra (pela política) e hoje estão acima.

Exemplo: café 0,043980/g → compra de 1 Pacote (500 g) por R$ 30,00 = 0,060000/g → **+36,4%**; o Café coado 100 ml passa do CMV alvo.
Na tela do insumo, custo por g/ml é exibido por kg/l (só exibição).

## 12. Planejamento do cardápio (fase 10)

Um **rascunho** único do próximo cardápio: seções em ordem, cada uma com produtos (fichas de venda) e um **preço planejado** opcional (vazio = mantém o atual). Cada produto aparece uma vez só.

Por item, com o preço que vai valer (`planejado ?? atual`) e o custo vigente da ficha (mesmas fórmulas da seção 6):
```
cmv_percentual = custo_unitario ÷ preco          (sem preço → "sem preço")
preco_sugerido = custo_unitario ÷ cmv_alvo
margem_contrib = preco − custo_unitario − preco × taxas_venda_percentual
```
Seção e rascunho: CMV médio = média simples dos CMV % (como 7.2, não ponderado), faixa de preços (menor e maior). Comparação com o cardápio atual: CMV médio dos produtos ativos hoje; **entram** (inativos hoje no rascunho), **saem** (ativos hoje fora do rascunho), preços alterados.

**Aplicar no cardápio**: produtos do rascunho ficam ativos com o preço planejado como preço de venda (a `categoria` do produto não muda: a seção é só do cardápio); ativos fora do rascunho são desativados; os preços planejados são limpos (o rascunho continua). Rascunho vazio não pode ser aplicado.

### 12.1 Ideias e mix estimado (fase 14)

**Ideia**: item do rascunho sem ficha técnica, com nome, preço planejado e **custo estimado** (por unidade, opcional). O CMV alvo é o padrão de produto novo (`cmv_alvo_padrao`).
- Com custo estimado: mesmas fórmulas de um produto (CMV, preço sugerido, margem), marcadas como estimativa.
- Sem custo estimado: **custo a definir** — sem CMV, preço sugerido nem margem; fica fora das médias e do mix.
- Ideia não entra, não sai e não muda preço: **Aplicar** a ignora (continua no rascunho). Rascunho só com ideias não pode ser aplicado.
- **Criar ficha**: a ideia vira um produto **inativo** (nome, preço planejado como preço de venda, categoria = nome da seção, CMV alvo padrão) e o item do rascunho passa a apontar para ele.

**Mix estimado**: cada item pode ter **vendas por dia** (`q`). Por seção e no rascunho, só itens com `q > 0`, preço e custo:
```
faturamento_dia = Σ preço × q
custo_dia       = Σ custo × q
cmv_mix         = custo_dia ÷ faturamento_dia                          (ponderado, como 7.1)
variaveis       = taxa média dos meios + perdas + outros variáveis      (como nas metas, sem o CMV)
mc_dia          = faturamento_dia − custo_dia − faturamento_dia × variaveis
mc_pct          = mc_dia ÷ faturamento_dia
```
Item com `q` mas sem preço ou com custo a definir fica **fora do mix** (contado e avisado). A margem por item continua com as taxas de venda da ficha (seção 6).

Projeção, no **mês de referência** (o da abertura, se ainda não abriu; senão o atual):
```
cobertura       = faturamento_dia ÷ meta_dia (média do mês)            (sem meta → sem cobertura)
faturamento_mes = faturamento_dia × dias_abertos
mc_mes          = mc_dia × dias_abertos
resultado_mes   = mc_mes − custos_fixos_mes
```
Razões com 10 casas, valores com 6 (`HALF_UP`); arredondar só na exibição. Quantidade ou custo estimado negativos são bloqueados.

## 13. Importar compra do cupom fiscal (fase 15)

O link do QR code da NFC-e traz a **chave de acesso** (44 dígitos, DV módulo 11). A página de consulta pública da SEFAZ dá os itens (descrição, código, quantidade, unidade, valor) e o **valor a pagar**. A SEFAZ-DF exige captcha: o sistema **não busca** a página; a pessoa abre (no DF, pela consulta com a chave), copia (Ctrl+A, Ctrl+C) e cola. O leitor trabalha sobre o texto visível (colado ou HTML salvo); a chave impressa na página tem de ser a do QR code lido.

**Preço de cada item** = rateio do valor a pagar pelos itens, na proporção do valor de cada um:
```
preco_item = valor_item × valor_a_pagar ÷ Σ valor_itens        (2 casas, HALF_UP)
```
A diferença de centavos do arredondamento vai para o item de maior valor (o primeiro, se empatar), para a soma bater com a nota. Itens não importados também recebem sua parte (o desconto não migra para os importados).

**De-para** por fornecedor (CNPJ) + código do produto (sem código, a descrição): embalagem cadastrada + **fator** = embalagens por unidade do cupom, ou "ignorar".
```
fator          = qtd_embalagens ÷ qtd_cupom      (6 casas, HALF_UP; aprendido ao registrar)
qtd_embalagens = qtd_cupom × fator               (3 casas, HALF_UP; sugerido no próximo cupom)
```
Sem de-para, a sugestão é fator 1. A compra é gravada como uma compra digitada (seção 3), com a chave de acesso única.

**Insumo novo pelo cupom** (só sugestão; o dono confirma): nome = descrição do item, categoria Ingrediente, e a embalagem padrão de compra:
1. embalagem no nome, como no cadastro de insumo ("PCT 100 UN" → Pacote = 100 un; aceita CX, PT, PCT, PC, FD);
2. vendido a peso/volume (unidade do cupom KG, G, L, ML) → Quilo = 1 kg, Grama, Litro, Mililitro;
3. medida no nome ("1,01 KG", "18ML", "500G") → embalagem pela unidade do cupom (PCT → Pacote, CX → Caixa, UN → Unidade…) com essa medida;
4. sem medida → embalagem pela unidade do cupom = 1 un.
A unidade base sai da unidade da embalagem; embalagem incompatível com a unidade base é bloqueada. A quantidade sugerida continua sendo a do cupom (fator 1).

## 14. Combos (fase 18)

**Combo**: produtos (fichas de venda) vendidos juntos por um preço, cada um com uma quantidade. Só precificação: não entra nos fechamentos, no CMV geral nem na baixa do estoque. Usa o custo e o preço **vigentes** de cada produto (caches da ficha, recalculados em cascata); nada do combo é guardado.
```
custo_combo     = Σ custo_unitario_produto × qtd                     (6 casas por linha, HALF_UP)
preco_avulso    = Σ preco_venda_produto × qtd
desconto        = 1 − preco_combo ÷ preco_avulso                     (sem preço avulso → indefinido)
cmv_percentual  = custo_combo ÷ preco_combo                          (sem preço → "sem preço")
preco_sugerido  = custo_combo ÷ cmv_alvo
desconto_maximo = 1 − preco_sugerido ÷ preco_avulso                  (≤ 0 → nenhum desconto cabe no alvo)
margem_contrib  = preco_combo − custo_combo − preco_combo × taxas_venda_percentual
margem_avulsa   = preco_avulso − custo_combo − preco_avulso × taxas_venda_percentual
markup          = preco_combo ÷ custo_combo
```
Razões com 10 casas. Status como no produto (ok se CMV ≤ alvo). Produto com custo incompleto deixa o combo incompleto (aviso). Quantidade ≤ 0 é bloqueada; produto em combo não pode ser excluído.

Exemplo (alvo 30%): 2 pães de queijo (custo 0,80, preço 4,00) + 1 café coado 100 ml (0,7759; 3,25) a R$ 10,00 → custo 2,3759; avulso 11,25; desconto 11,1%; CMV 23,8% (ok); sugerido 7,92; desconto máximo 29,6%; margem 7,62 (avulsa 8,87).

## 15. PDV — venda no balcão (fase 19)

O PDV é **controle interno** (não é documento fiscal: o MEI está dispensado de NFC-e para consumidor pessoa física). É um módulo à parte, ligado pela configuração `pdv_ativo` (padrão desligado): só tabelas novas, e o único contato com o resto do sistema é **gerar o fechamento do dia** (15.5), pelo mesmo caminho do fechamento digitado. Desligado, o sistema fica exatamente como antes.

Fluxo de balcão: pede e paga na hora. Um caixa aberto por vez; vários aparelhos vendem nele. Vende produtos ativos com preço e combos ativos com preço. As telas ficam num módulo próprio (`/pdv`), alternado com a Gestão pelo seletor ao lado da logo.

### 15.1 Itens e desconto
```
bruto_item    = preco_unitario × quantidade                     (preço copiado na venda; 2 casas, HALF_UP)
liquido_item  = bruto_item − desconto_item                      (0 ≤ desconto_item ≤ bruto_item)
subtotal      = Σ liquido_item
total         = subtotal − desconto_venda                       (0 ≤ desconto_venda ≤ subtotal)
```
Desconto em % vira R$ com 2 casas, `HALF_UP`. O **desconto da venda é rateado** pelos itens como o desconto do cupom (seção 13): proporcional ao `liquido_item`, 2 casas `HALF_UP`, a diferença de centavos no item de maior valor (o primeiro, se empatar). `valor_item = liquido_item − parte_do_desconto` e Σ `valor_item` = `total`.

**Cortesia** = item com desconto de 100% (valor 0): conta como vendido (baixa o estoque), não fatura.

**Item avulso**: sem produto nem combo, com descrição (até 60 caracteres) e preço > 0 digitados na hora (o único preço que vem da tela). Entra nas contas acima como qualquer item (desconto, rateio, cortesia), com custo `null` (sem ficha). Fatura e entra nos pagamentos do fechamento do dia, mas **não** nas vendas por produto (não baixa estoque); no CMV praticado, os avulsos ficam numa linha só, sem custo, com aviso.

O item guarda cópia do **custo unitário** na hora da venda (cache do produto; no combo, `custo_combo` da seção 14), para a fase 19b comparar o CMV praticado sem depender de custos futuros. Item de combo guarda também a **composição** do combo naquele momento (produto e quantidade), usada na consolidação.

### 15.2 Pagamento
```
Σ valor_pagamento = total                                       (exato; senão não fecha a venda)
troco             = valor_recebido − valor_pagamento            (só no meio "dinheiro")
```
O meio "dinheiro" é escolhido na configuração (`pdv_meio_dinheiro_id`); só ele aceita `valor_recebido` > valor. Pode dividir em vários meios (na tela, **Dividir pagamento** abre todos os meios vazios; **Resto** põe `total − Σ outros` naquele meio). Venda com total 0 (só cortesia) não tem pagamento.

### 15.3 Cancelamento e permissões
Venda cancelada (com motivo) não entra em nada. O colaborador vende, abre e fecha o caixa, lança sangria e suprimento; **desconto acima de `pdv_desconto_max_colaborador`** (padrão 0,10 do bruto da venda; cortesia incluída) e **cancelar venda já paga** são só do dono.

### 15.4 Conferência do caixa
```
dinheiro_esperado = fundo_troco + Σ pagamentos em dinheiro (valor, já sem o troco)
                    + Σ suprimentos − Σ sangrias
diferenca         = dinheiro_contado − dinheiro_esperado        (> 0 sobra; < 0 falta)
```
Não fecha caixa com venda em aberto.

**Corrigir contagem** de caixa já fechado: só o dono, com justificativa obrigatória; troca só o `dinheiro_contado` (a diferença é recalculada). Vendas e fechamento do dia não mudam. A nota (antes, depois, data, quem, justificativa) é acrescentada às observações do caixa.

### 15.5 Gerar o fechamento do dia
O dia do caixa é a data de **abertura**. Ao fechar o caixa, consolida todas as vendas **pagas** dos caixas fechados daquele dia:
```
pagamento por meio = Σ valor_pagamento do meio
faturamento_total  = Σ pagamentos por meio                       (= Σ total das vendas)
num_vendas         = nº de vendas pagas com total > 0              (cortesia não é atendimento)
vendas por produto = Σ quantidade dos itens de produto
                     + Σ quantidade do combo × quantidade do produto na composição gravada
```
- Sem fechamento no dia: cria, com horas abertas = soma do tempo dos caixas do dia (2 casas) e um meio de pagamento por meio ativo (0 quando não houve), como o formulário.
- Fechamento lançado pelo PDV que ninguém alterou (ex.: segundo caixa do dia): atualiza direto.
- Fechamento digitado, ou alterado depois: mostra a diferença (atual × PDV) e só substitui pagamentos, vendas por produto, faturamento e nº de vendas **com confirmação**; também dá para manter como está. Sobras, horas abertas e observações ficam como estão.
- Fechamento excluído depois não volta a ser perguntado.
- O fechamento continua editável como qualquer outro; o PDV não trava nada.
- Grava pelos models do fechamento: período automático do mês, metas, estoque e registro de ações seguem como no fechamento digitado.

O CMV teórico continua usando o preço de tabela (seção 7.1); o **CMV praticado** (com descontos, cortesias e combos) fica para a fase 19b, em tela própria.

### 15.6 Mesas e divisão da conta (fase 19c)

Mesa **sem cadastro**: abre-se uma conta digitando o número (texto livre, até 30 caracteres, espaços normalizados; "7", "Varanda 2"). Uma conta aberta por número (sem diferenciar maiúsculas). A conta da mesa é uma venda `aberta` com o número; **sem taxa de serviço**.

- **Lançar**: o pedido montado na tela vira itens da conta com preço, custo e composição do combo **da hora do lançamento**. Dá para lançar várias vezes.
- **Recalcular** a cada mudança: a conta é recalculada a partir dos itens gravados (seção 15.1, com o desconto da conta rateado). O total não pode ficar menor que o já pago.
- **Desconto da conta** (R$; o % vira R$ sobre o subtotal): só antes do primeiro pagamento; limite do colaborador como no balcão.
- **Tirar item**: só item ainda não pago.
- **Trocar de mesa**: só para um número livre. **Juntar**: itens e pagamentos da origem vão para o destino; a origem fica cancelada ("Juntada na mesa X").

Receber uma **parte**:
```
restante       = total − Σ pagamentos da conta
parte (tudo)   = restante
parte (iguais) = primeira de partes_iguais(restante, pessoas)
parte (itens)  = Σ valor dos itens escolhidos (não pagos) → ficam pagos
partes_iguais(v, n): base = v ÷ n (2 casas, para baixo); primeira = v − base × (n − 1)
0 < parte ≤ restante;   Σ pagamentos da parte = parte (troco como no balcão, 15.2)
```
Quando `parte = restante`, a conta vira **paga** (e os itens que faltavam ficam pagos). As formas podem ser misturadas: a conta fecha sempre pelo total.

- O dinheiro de cada parte entra no dinheiro esperado da gaveta na hora (pagamentos de vendas não canceladas).
- No fechamento do dia, a mesa é **uma** venda: um atendimento, com o total da conta; o mesmo meio pago em várias partes é somado.
- O caixa não fecha com conta aberta.

Exemplo: Mesa 7 com 2 cafés (3,25), 2 pães de queijo (4,00) e 1 suco (3,00) = 17,50 → 3 partes iguais: 5,84 + 5,83 + 5,83. Com 10% de desconto (1,75): 15,75; os cafés por itens (5,85), o resto (9,90) em 2: 4,95 + 4,95.

**Mapa do salão (fase 19d).** Mesas podem ser cadastradas (número único sem diferenciar maiúsculas, área, lugares, ordem). O cadastro só desenha o mapa: a conta continua ligada pelo número, e uma conta num número fora do cadastro aparece "fora do mapa".
```
situacao = ocupada    se há conta aberta com o número (a reserva não importa)
           reservada  se a reserva é de hoje (mesma data)
           livre      senão (reserva de outro dia é ignorada)
atraso   = minutos desde o horário da reserva (só hoje, só depois do horário)
criar X a Y: números X..Y que ainda não existem (1 ≤ X ≤ Y, no máximo 100)
```
Abrir a conta da mesa apaga a reserva. Reservar mesa ocupada é recusado. Mesa com conta aberta não muda de número nem é excluída.

### 15.7 CMV praticado (fase 19b)

Sobre as vendas **pagas** do PDV num período (pela data do pagamento; canceladas fora), com as **cópias gravadas** em cada item (preço, valor cobrado e custo da hora da venda):
```
bruto          = Σ preco_unitario × quantidade                 (preço de tabela; combo pelo preço do combo)
faturamento    = Σ valor                                       (o que foi cobrado, já com descontos)
cortesias      = Σ bruto dos itens com valor 0
descontos      = bruto − faturamento − cortesias
custo          = Σ custo_unitario × quantidade                 (6 casas; custo incompleto = 0 + aviso)
cmv_tabela     = custo ÷ bruto                                 (10 casas; sem bruto → indefinido)
cmv_praticado  = custo ÷ faturamento                           (sem faturamento → indefinido)
diferenca      = cmv_praticado − cmv_tabela                    (o peso dos descontos e cortesias, em p.p.)
```
Também por produto/combo. Não substitui o CMV teórico (7.1) nem o real (7.3): é só o que passou pelo PDV.

Exemplo (dia do caso 19.7): bruto 36,50; cortesias 4,00; cobrado 32,50; custo 7,9277 → CMV a preço de tabela **21,7%**, praticado **24,4%** (+2,7 p.p.).

### 15.8 Vendas por hora (fase 19b)

Vendas pagas agrupadas pela hora do pagamento (mesa: quando a conta fechou):
```
atendimentos  = nº de vendas com total > 0                     (cortesia não conta, como em 15.5)
ticket        = faturamento da hora ÷ atendimentos             (2 casas)
media_por_dia = faturamento da hora ÷ dias do período com venda (2 casas)
```

### 15.9 Impressão (fase 19b)

Pelo navegador, para impressora térmica de **58 mm** (área útil ~48 mm; `@page` 58 mm, sem margens), sem pacote nem driver no sistema. Todos dizem "não é documento fiscal".
- **Comprovante**: itens a preço de tabela, observações, cortesias, subtotal/descontos se houver, total, pagamentos, recebido e troco do dinheiro.
- **Comandas** (preparo): uma folha (página) por setor do produto (`setor_preparo`: cozinha, barista; nenhum = sai pronto, sem comanda), na ordem cozinha → barista, com BALCÃO ou MESA em destaque, itens e observações, **sem preços**. Combo é aberto nos produtos (quantidade × quantidade na composição gravada), cada um no seu setor, com o nome do combo e a observação. Item avulso não sai. Na mesa, só os itens do lançamento. Saem sozinhas ao receber (balcão) e ao lançar (mesa); sem nada a preparar, não abrem a impressão.
- **Conta da mesa**: itens, desconto, total, já pago, falta e, opcionalmente, as partes iguais (15.6).
Com `?auto=1` o diálogo de impressão abre sozinho. Exige login e o PDV ligado.

## 16. Validade (fase 20)

O item de compra pode ter uma **validade** (opcional). Cada item é um lote do insumo; quanto resta de cada lote sai do **saldo esperado** do insumo (seção 9), considerando que **o mais antigo sai primeiro**:
```
lotes em ordem: data da compra (desc), id do item (desc)       (todas as compras do insumo, com ou sem validade)
resta_lote = min(quantidade_total_base, saldo_que_sobra)        (saldo ≤ 0 → nada resta)
saldo_que_sobra -= resta_lote
dias       = validade − hoje                                   (dias corridos)
situacao   = vencido     se dias < 0
             vence hoje  se dias = 0
             vencendo    se dias ≤ validade_dias_aviso          (configuração, padrão 3)
             ok          senão
```
- Aparecem só lotes com validade, com `resta_lote > 0` e não encerrados, pela validade (a mais próxima primeiro).
- **Já acabou** encerra o lote (sai dos avisos, o estoque não muda). O lote encerrado continua ficando com a sua parte do saldo, para não fazer reaparecer um lote mais antigo.
- **Descartar** lança uma saída avulsa (motivo perda, data de hoje) de `resta_lote` e encerra o lote.
- Avisos (Início, PDV, menu): lotes vencidos, vencendo hoje ou vencendo.

Exemplo: 3 compras de 2 L de leite (dias 01, 03 e 05/12, validades 06, 08 e 15/12) e saldo de 2500 ml em 06/12 → a do dia 05 fica com 2000 ml (ok, 9 dias), a do dia 03 com 500 ml (**vence em 2 dias**), a do dia 01 acabou.

### 16.1 Feito na casa (fase 20b)

Produto e preparação podem ter um **prazo** (`validade_dias`, opcional). Cada lote feito é registrado com o dia e a validade:
```
validade_sugerida = feito_em + validade_dias          (sem prazo → informada à mão)
validade ≥ feito_em
dias e situacao   = como nas compras (seção 16)
```
- Não há saldo de produto pronto: o lote fica na lista até **Acabou** ou **Descartado** (os dois só encerram; a perda do produto continua na sobra com destino descarte do fechamento, seção 6 dos índices, para não contar duas vezes).
- A quantidade é informativa (un no produto; a unidade do rendimento na preparação). O lote guarda cópia do nome da ficha.
- Os avisos juntam compras e lotes feitos, pela validade.

Exemplo: bolo com prazo de 3 dias feito em 06/12 → validade **09/12**, vence em 3 dias (com aviso de 3 dias, já avisa).

## 17. Lista de compras (fase 17)

Sobre os coeficientes por unidade do `ExplosorFicha` (seção 10). Nada é gravado.
```
quantidade_produto = ⌈ Σ consumido nos fechamentos dos últimos 28 dias ÷ nº de fechamentos × dias ⌉   (editável; sem fechamento → 0)
consumido          = vendido + sobras com destino descarte ou consumo                                    (como a baixa, seção 10)
necessário         = Σ quantidade_produto × consumo por unidade                                          (3 casas, HALF_UP)
a comprar          = max(0, necessário − max(0, saldo esperado))     (estoque desligado: = necessário)
embalagens         = ⌈ a comprar ÷ conteúdo da embalagem de compra ⌉   (a padrão; sem ela, a primeira ativa com conteúdo)
sobra              = embalagens × conteúdo − a comprar
custo              = embalagens × conteúdo × custo vigente            (sem embalagem: a comprar × custo; 2 casas)
```
Sem embalagem com conteúdo: compra na unidade base (aviso). Sem custo: "sem custo", fora do total. Ficha que não explode: aviso, fora da lista.

Exemplo: 20 e 30 cafés coados em 2 fechamentos → 25/dia × 7 = **175** → 175 × 7,5 g = **1.312,5 g** de café → **3 Pacotes de 500 g**, sobram 187,5 g, custo 1.500 × 0,04398 = **R$ 65,97**.
