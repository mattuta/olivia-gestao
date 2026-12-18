Duas ferramentas para decidir o cardápio: a **engenharia de cardápio** olha o que já foi vendido; o **planejamento** monta o próximo cardápio e mostra os números antes de mudar qualquer coisa.

## Engenharia de cardápio

**CMV geral → Engenharia de cardápio**: escolha um [período de venda](?capitulo=cmv-geral#periodos-de-venda) com vendas lançadas (o período automático do mês serve).

**Matriz**: cada produto é classificado por popularidade e margem.

- **Popular**: vendeu pelo menos 70% da média (com 10 produtos, a média é 10% das unidades; popular = 7% ou mais).
- **Margem alta**: margem unitária igual ou maior que a média ponderada pelas vendas.

| Classe | Situação | O que fazer |
|---|---|---|
| **Estrela** | vende muito, boa margem | manter a qualidade e destacar no cardápio |
| **Burro de carga** | vende muito, margem baixa | rever porção e custo, ou subir o preço com cuidado |
| **Quebra-cabeça** | boa margem, vende pouco | divulgar, sugerir no balcão, mudar de lugar no cardápio |
| **Abacaxi** | vende pouco, margem baixa | rever a receita ou tirar do cardápio |

**Curva ABC por margem**: os produtos em ordem de margem total (margem × quantidade), com a participação e o acumulado. **A** = os que fazem a maior parte do dinheiro; **C** = os que quase não contribuem. Um produto C que dá trabalho na cozinha é candidato a sair.

## Planejar o próximo cardápio

**Planejar cardápio** é um **rascunho** único do próximo cardápio. Nada muda nos produtos até você clicar em **Aplicar no cardápio**.

1. **Começar do cardápio atual** (opcional): substitui o rascunho pelos produtos ativos de hoje, agrupados pela categoria.
2. Monte as **seções** (Bebidas quentes, Salgados…) em ordem. Arraste para reordenar.
3. Em cada seção, os itens. Cada item é um **Produto** (com ficha) ou uma **Ideia** (sem ficha):
   - **Produto**: escolha o produto (cada um aparece uma vez só no rascunho) e o **Preço planejado**. Em branco = mantém o preço atual. Um produto inativo pode entrar: ao aplicar, ele é ativado.
   - **Ideia**: o nome, o **Custo estimado** por unidade (opcional) e o preço pensado. Veja [Ideias](#ideias-sem-ficha).
   - **Vendas por dia** (opcional, nos dois): quantas unidades você espera vender por dia. Alimenta o [mix estimado](#mix-estimado).
4. **Salvar rascunho**.

A prévia abaixo do formulário mostra, com o custo de hoje das fichas:

- por produto: preço atual e planejado, custo, CMV, preço sugerido, margem e status;
- por seção e no total: CMV médio e faixa de preços;
- comparação com o cardápio de hoje: CMV médio atual, **Preços alterados**, **Entram** (inativos hoje que estão no rascunho) e **Saem** (ativos hoje que não estão no rascunho).

O CMV médio aqui é uma média simples, sem considerar quanto vende cada produto.

A **seção** é só do cardápio: ela não muda a **categoria** do produto.

### Ideias sem ficha

Para testar um produto que ainda não existe ("e se tivermos torta de limão a R$ 9?"), coloque uma **Ideia** no rascunho:

- Com **custo estimado**, ela tem CMV, preço sugerido e margem como um produto, marcados como "estimado". O CMV alvo é o padrão de produto novo.
- Sem custo, aparece como **custo a definir** e fica fora do CMV médio e do mix.
- Ideias não mudam o cardápio: **Aplicar** as ignora, e elas continuam no rascunho.

Gostou da ideia? Clique em **Criar ficha** (o ícone verde no item). O sistema cria um produto **inativo** com o nome, o preço planejado e a categoria igual à seção, e o item do rascunho passa a ser esse produto. Depois clique em **Montar a ficha** no aviso (ou abra em [Produtos](?capitulo=fichas#produtos)) e cadastre os componentes. Na próxima aplicação do rascunho, ele entra no cardápio com o custo real.

### Mix estimado

Com **Vendas por dia** preenchido, o quadro **Mix estimado (por dia)** mostra:

- **Faturamento por dia** e **CMV do mix**: o CMV ponderado pelas quantidades, como o [CMV geral](?capitulo=cmv-geral). Ele pesa mais o que vende mais, por isso difere da média simples.
- **Margem de contribuição** por dia, em R$ e %, já descontando a taxa média dos meios de pagamento, as perdas e os outros variáveis (como nas [metas](?capitulo=metas)).
- **Cobre da meta do dia**: faturamento por dia ÷ meta média do dia. Abaixo de 100% (vermelho), o cardápio com essas vendas não paga a meta.
- **No mês**: faturamento, margem, custos fixos e o **resultado (lucro)**, com os dias abertos do mês. Antes da abertura, o mês usado é o da abertura.

Cada seção mostra também o seu mix (faturamento por dia e CMV). Um item com vendas por dia mas sem preço, ou com custo a definir, fica fora do mix e aparece em vermelho.

Exemplo: 40 cafés a R$ 3,50, 30 pães de queijo a R$ 5,00 e 5 tortas (ideia, custo estimado R$ 2,40) a R$ 9,00 = **R$ 335,00 por dia**, CMV do mix **20,9%**. Com taxa média 1,15% e perdas 3%, a margem é **R$ 251,06 por dia** (74,9%). Com meta de R$ 352,73 por dia, o mix cobre **95,0%**; em 22 dias e R$ 3.610 de custos fixos, sobra **R$ 1.913,40** no mês.

### Aplicar no cardápio

**Aplicar no cardápio** (o rascunho é salvo antes):

- os produtos do rascunho ficam **ativos**, com o preço planejado como preço de venda;
- os ativos que não estão no rascunho são **desativados**;
- os preços planejados são limpos, e o rascunho continua lá para o próximo planejamento;
- as **ideias** ficam no rascunho, sem mudar nada.

Não dá para aplicar um rascunho sem nenhum produto com ficha. Tudo fica no [registro de ações](?capitulo=pessoas#registro-de-acoes).

## Imprimir

**Imprimir** (no planejamento) abre o **Cardápio planejado** numa página limpa, com seções, produtos, porção, preço, o preço de antes, custo, CMV e margem, e a lista do que sai (as ideias aparecem marcadas). É para analisar no papel ou levar a uma conversa: tem custo, então não é para o cliente.

## Cardápio da loja

**Produtos → Cardápio da loja** abre o cardápio para o cliente numa página limpa (A4), pronta para **Imprimir**: só **produto**, **porção** (sem título na coluna, só a quantidade: 100 ml, 10 un…) e **preço**, sem custo nem CMV.

- Entram os produtos com o sinal **Cardápio** ligado na ficha (os do livro verde na lista).
- As seções são as **categorias** dos produtos, em ordem alfabética; produto sem categoria vai para **Outros**, no fim.
- Dentro de cada categoria, as **unidades** vêm antes das **porções** (ex.: Pão de queijo, depois Pão de queijo porção 10), cada grupo por nome. Quem decide é o **É porção** na ficha; quando a categoria tem os dois, aparecem os subtítulos **Unidades** e **Porções**.
- **Subcategoria** (campo opcional na ficha, ao lado da categoria): quando algum produto da categoria tem subcategoria, a categoria passa a ter um **subtítulo por subcategoria** (ex.: Pães → Pães de queijo, Roscas), em ordem alfabética, no lugar de Unidades/Porções. Os produtos sem subcategoria vêm primeiro, sem subtítulo.
- Produto sem preço aparece com "—".
- Toda folha impressa sai com o **cabeçalho** (janela e logo da Olívia) e a **faixa da estampa** da marca no pé. A arte original da faixa está em `docs/rodape.png`; a página usa uma tira dela em `public/images/marca/rodape.jpg`.
- Para a faixa sair colorida, deixe ligado **Gráficos de plano de fundo** nas opções da impressão (no Chrome já vem ligado para esta página).

### Versão A5 com abas

O botão **Versão A5 com abas** troca para folhas **A5**, uma por categoria, como um caderno de abas:

- Na borda direita de cada folha ficam as **abas** com o nome de todas as categorias; a da folha sai em azul e mais saliente. Nome comprido quebra em duas linhas na aba.
- Categoria com mais de 18 linhas continua na folha seguinte, com "(continuação)".
- Cada folha tem a logo no alto e a faixa da estampa no pé.
- Na impressão: papel **A5**, margens **nenhuma**, escala 100% e **Gráficos de plano de fundo** ligado. Impressora que não imprime até a borda corta uns milímetros das abas.
- **Versão A4 (lista)** volta para a lista contínua.

## Livreto de cafés

Um livreto para o cliente, em folhas **A5**, com os métodos de preparo e os cafés especiais do mês. Só texto e preço: não entra em custo, CMV nem estoque.

### Métodos de café

**Métodos de café** (menu) cadastra cada método (V60, B75, prensa francesa…):

- **Nome** e **subtítulo** (uma frase curta, ex.: "Coado, limpo e aromático");
- **Foto** (opcional): sai no alto da página do método, numa faixa deitada (a foto é cortada para caber; prefira fotos na horizontal). Sem foto, a tela mostra um espaço tracejado que não sai na impressão. As fotos ficam em `public/uploads/metodos` e **não entram no backup do banco**: guarde os originais;
- **Como é feito**: o passo a passo ou a explicação do método;
- **Características**: moagem, proporção, tempo, água e "na xícara" (o perfil da bebida). As vazias não aparecem;
- **História**: de onde veio o método;
- **Aparece no livreto**: desligue para tirar o método sem apagar.

Arraste as linhas para mudar a ordem das páginas. Método usado em algum café do mês não pode ser excluído (só desativado).

### Cafés do mês

**Cafés do mês** (menu) cadastra os cafés especiais de cada **mês** (normalmente dois):

- nome, produtor, região, variedade, processo, altitude, torra, **notas sensoriais**, pontuação SCA e um texto **Sobre o café**;
- **Servido em**: os métodos em que o café pode ser pedido. Em cada um, escolha a **ficha de venda** (opcional) para o livreto mostrar o preço dela; sem ficha, sai sem preço.

Ex.: em dezembro, um natural do Cerrado e um fermentado da Mantiqueira, cada um servido na V60, na B75 e na prensa francesa.

### Imprimir o livreto

**Livreto de cafés** (botão nas duas listas) monta as folhas do mês escolhido:

1. **capa** com a janela, a logo e o mês;
2. **Experiências do mês**: cada café com notas, ficha, texto e os métodos com preço;
3. **uma página por método ativo**: como é feito, características e história.

Escolha o mês no alto e use **Imprimir**: o papel é A5 (no Chrome, confira "Tamanho do papel" A5 e ligue **Gráficos de plano de fundo** para a faixa da estampa). Para um livreto dobrado, imprima em A4 com **2 páginas por folha**. Textos longos passam para a folha seguinte: prefira textos curtos.
