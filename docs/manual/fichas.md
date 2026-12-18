A ficha técnica diz o que vai em cada produto e quanto custa. Há dois tipos:

- **Preparação** (sub-receita): o que é feito em lote e usado dentro de outras fichas. Ex.: café coado (150 g de café rendem 2 l), massa de pão de queijo, calda.
- **Produto** (ficha de venda): o que o cliente compra. Ex.: "Café coado 100 ml" = 100 ml de café coado + copo + sachê de açúcar + palito + guardanapo.

O custo é sempre calculado, nunca digitado. Quando o custo de um insumo muda, todas as fichas que o usam (mesmo dentro de outras preparações) são recalculadas sozinhas.

## Componentes

Preparações e produtos têm a lista **Componentes**. Cada linha:

- **Insumo ou preparação**: o que entra. O insumo ainda não existe? Clique no **+** ao lado: nome genérico, categoria e unidade base. A **embalagem** (com a marca) é opcional aqui: dá para montar a ficha antes de comprar e cadastrar a embalagem na primeira compra. Sem compra, o insumo entra como R$ 0 e a ficha mostra "custo incompleto".
- **Quantidade** e **unidade** (`g`, `kg`, `ml`, `l`, `un`). Pode usar `kg` ou `l`: o sistema converte. Grama e ml não se misturam: um insumo em g não pode entrar em ml.
- **FC** (fator de correção): cobre a perda de limpeza ou preparo. 1 = sem perda (padrão). Ex.: uma fruta com 20% de casca, FC 1,25.
- **Observação**: aparece na receita ("bem quente", "sem açúcar").
- O custo da linha aparece logo abaixo.

Uma preparação pode usar outra (calda dentro do bolo), mas uma ficha não pode usar a si mesma, nem em círculo (A usa B, B usa A): o sistema bloqueia.

## Preparações

**Preparações → Criar preparação**:

- **Nome**, **Rendimento** e **Unidade do rendimento**: quanto o lote rende. Ex.: 2 l.
- **Descrição** (opcional) e **Ativo**.
- **Componentes** do lote inteiro.
- **Resumo** (card à direita): composição e números do lote (veja abaixo).

O card **Resumo** acompanha a edição:

- **Composição do custo**: barra com quanto cada componente pesa no custo do lote, com o valor e o % de cada um. Componente sem compra aparece como "sem custo".
- **Composição em g/ml/un**: quando todos os componentes estão na mesma unidade (ex.: tudo em gramas), uma segunda barra mostra a proporção de cada um na quantidade, como numa receita de padaria.
- **Custo do lote**, **Rendimento**, **Custo por ml/g/un** e, se o lote e os componentes usam a mesma unidade, a **Soma dos componentes** (compare com o rendimento para ver a perda ou o ganho no preparo).
- **Modo de preparo**: aparece em [Receitas](#receitas).

Exemplo: **Café coado (lote)** com 150 g de café a R$ 0,043980/g:
custo do lote = 150 × 0,04398 = **R$ 6,597**; custo por ml = 6,597 ÷ 2000 = **R$ 0,0032985**.

### Duplicar receita

Para uma variação da receita (ex.: massa de cookie de chocolate e de baunilha), use **Duplicar** na linha da preparação. Dê o nome da cópia e ela abre para editar: troque só o que muda.

- Vão junto: rendimento, descrição, modo de preparo, validade e os **componentes**.
- Não vão: o uso em outras fichas (os produtos continuam usando a original) e os lotes já feitos.
- A cópia nasce **ativa**, e as duas receitas ficam independentes.

## Produtos

**Produtos (fichas) → Criar produto**:

- **Nome**, **Categoria** (Bebidas quentes, Salgados, Doces…) e **Porção** (100 ml, 1 fatia…).
- **Preparo**: para qual comanda o produto vai no PDV, **Cozinha** (padrão) ou **Barista**; **Nenhum** quando sai pronto (água fechada, por exemplo). Veja [Imprimir no PDV](?capitulo=pdv#imprimir-58-mm).
- **Preço de venda**.
- **CMV alvo**: o CMV que você aceita para este produto (vem o padrão da configuração; de 5% a 95%). Ele define o preço sugerido.
- **Rendimento**: quantas vendas saem de tudo o que está na ficha; o custo dos componentes é **dividido** por ele. Use 1, a não ser que a ficha seja de um lote. Ex.: a ficha de 1 assadeira de bolo que dá 12 fatias tem rendimento 12, e o produto vendido é a fatia. Uma porção montada com uma preparação (ex.: "Porção" = 5 pães de queijo) tem rendimento **1**, não 5. Com rendimento diferente de 1, o Resumo avisa quanto custam os componentes e por quanto são divididos.
- **Ativo**: produto em uso. Inativo não aparece no PDV, nos fechamentos nem nas receitas.
- **Cardápio**: sinaliza que o produto está no cardápio; na lista de produtos ele aparece com um **livro verde** antes do nome e fica no topo da lista (dá para filtrar por **Cardápio**). É só um sinal: não muda custo, PDV nem fechamentos.
- **É porção**: ligado, o produto é uma porção (ex.: 10 pães de queijo); desligado, é vendido por unidade. No [cardápio da loja](?capitulo=cardapio#cardapio-da-loja) as unidades vêm antes das porções. A cópia do **Duplicar** mantém a marcação.
- **Produzido antes de abrir**: entra na [sugestão de produção](?capitulo=dia-a-dia#producao-do-dia).
- **Validade (dias)** (opcional, também nas preparações): quantos dias dura depois de feito. Preenche a validade ao [registrar a produção](?capitulo=estoque#feito-na-casa) e aparece nas Receitas.
- **Componentes** (para 1 unidade, ou para o lote se o rendimento for maior que 1).
- **Custos adicionais por unidade**: valores fixos por unidade vendida, como "água + energia R$ 0,05". **Entra no CMV** ligado soma no custo.

O card **Resumo**, à direita, mostra enquanto você edita a **composição do custo** de 1 unidade (barra com o valor e o % de cada componente e de cada custo adicional que entra no CMV; com componentes todos na mesma unidade, também a composição na quantidade) e os números:

| Número | Conta |
|---|---|
| Custo unitário | soma das linhas ÷ rendimento + custos adicionais |
| CMV | custo ÷ preço de venda (com o alvo ao lado) |
| Status | **ok** (CMV dentro do alvo), **acima do alvo** ou **sem preço** |
| Preço sugerido | custo ÷ CMV alvo |
| Margem de contribuição | preço − custo − taxas de venda |
| Markup | preço ÷ custo |

Exemplo, **Café coado 100 ml** a R$ 3,25 com alvo de 25%:

| Componente | Custo |
|---|---|
| 100 ml de Café coado (lote) | R$ 0,32985 |
| 1 sachê de açúcar | R$ 0,0495 |
| 1 copo de papel | R$ 0,2945 |
| 1 palito (sem compra) | R$ 0 + aviso |
| 1 guardanapo | R$ 0,052 |
| Água + energia | R$ 0,05 |
| **Custo unitário** | **R$ 0,7759** |

CMV = 0,7759 ÷ 3,25 = **23,9%** (ok); preço sugerido = 0,7759 ÷ 0,25 = **R$ 3,10**; margem = **R$ 2,47**.

### Custo incompleto

Se algum insumo ainda não tem compra (como o palito), ele entra como R$ 0 e a ficha mostra **Custo incompleto** com o nome dele. O CMV real é maior que o mostrado até a compra ser lançada.

### Lista de produtos

A lista mostra preço, custo, CMV, alvo e preço sugerido. Os filtros **Status do CMV** e **Custo incompleto** mostram o que precisa de atenção. O botão **Ficha** abre a ficha técnica para imprimir.

### Duplicar

Para variações do mesmo produto (ex.: cookie de chocolate e cookie de baunilha), use **Duplicar** na linha do produto. Dê o nome da cópia e ela abre para editar: troque só o que muda (o sabor) e confira o preço.

- Vão junto: categoria, porção, preço, CMV alvo, rendimento, modo de preparo, **componentes** e **custos adicionais**.
- Não vão: vendas, combos, o planejamento do cardápio e o sinal **Cardápio**.
- A cópia nasce **desativada** (não aparece no PDV nem nos fechamentos) até você ligar **Ativo**, a não ser que marque **Já ativo no cardápio** ao duplicar.
- As duas fichas ficam independentes: mudar uma não muda a outra.

### Taxas de venda

A taxa da maquininha entra na margem de contribuição de cada produto, não no CMV. Ela fica em **Configuração financeira → Fichas técnicas → Taxas de venda nas fichas**.

## Combos

**Combos → Criar combo** monta um combo com os produtos que já têm ficha (ex.: "Café com pão de queijo" = 2 pães de queijo + 1 café coado 100 ml) e mostra se o preço do combo cabe no CMV:

- **Nome**, **Preço do combo** (pode ficar vazio enquanto você decide: o Resumo dá o preço sugerido) e **CMV alvo** (vem o padrão da configuração).
- **Produtos do combo**: o produto e a **quantidade**. Cada linha mostra o custo e o preço avulso daquela quantidade.

O custo do combo é a soma do custo atual de cada ficha × a quantidade. Quando um insumo muda de preço, o combo acompanha sozinho. O card **Resumo** mostra:

| Número | Conta |
|---|---|
| Custo do combo | Σ custo do produto × quantidade |
| Preço avulso | Σ preço de venda do produto × quantidade (os produtos vendidos separados) |
| CMV | custo ÷ preço do combo (com o alvo ao lado) e o status |
| Preço sugerido | custo ÷ CMV alvo |
| Desconto | 1 − preço do combo ÷ preço avulso |
| Desconto máximo | o maior desconto sem passar do CMV alvo: 1 − preço sugerido ÷ preço avulso ("nenhum" quando nem o preço avulso cabe no alvo) |
| Margem de contribuição | preço do combo − custo − taxas de venda |
| Margem avulsa | a margem dos mesmos produtos vendidos separados, e quanto o combo dá a menos (o custo do desconto) |
| Markup | preço ÷ custo |

Exemplo, com alvo de 30%: 2 pães de queijo (custo R$ 0,80, preço R$ 4,00) + 1 café coado 100 ml (custo R$ 0,7759, preço R$ 3,25) a **R$ 10,00**: custo R$ 2,3759; avulso R$ 11,25; desconto 11,1%; CMV 23,8% (ok); preço sugerido R$ 7,92; desconto máximo 29,6%; margem R$ 7,62 contra R$ 8,87 avulso.

O combo é só para precificar: ainda não é lançado no fechamento do dia (venda os produtos dele normalmente). Um produto que está em combo não pode ser excluído: tire-o do combo ou desative-o.

## Receitas

**Dia a dia → Receitas** mostra as fichas para a cozinha: ingredientes, quantidades, FC, observações e modo de preparo, **sem custo nem preço**. É a tela que o colaborador usa. Só aparecem produtos e preparações ativos.

## Excluir ou desativar

Uma preparação usada em outra ficha não pode ser excluída. Um produto com vendas lançadas também não. Nesses casos, desligue **Ativo**.
