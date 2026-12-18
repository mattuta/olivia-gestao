Insumo é tudo o que se compra: ingredientes, embalagens, descartáveis e produtos de limpeza. O custo de cada insumo sai das compras, e é dele que saem os custos das fichas.

## Insumos

**Insumos → Criar insumo**:

- **Nome**: único e **genérico**, sem marca nem tamanho: "Farinha de trigo", "Chocolate em pó". A marca e o tamanho ficam na [embalagem](#embalagens). Se o nome descreve a embalagem ("Açúcar sachê CX 400 UN"), o sistema oferece **Criar a embalagem sugerida pelo nome**, com a **Marca da embalagem**. Confira antes de marcar.
- **Categoria** (Ingrediente, Embalagem, Descartável, Limpeza…; crie uma nova pelo **+**).
- **Unidade base**: `g`, `ml` ou `un`. Todas as contas de custo são feitas nela: o café é por grama, o leite por ml, o copo por unidade. Depois que o insumo tem embalagens ou é usado em fichas, a unidade base fica fixa.
- **Ativo**: desligue para tirar das listas sem perder o histórico.

Na edição aparece o custo atual por unidade base. Abaixo ficam o gráfico e a tabela do [histórico de custo](?capitulo=custos).

Na lista, o filtro **Custo** separa os insumos sem custo (entram como R$ 0 nas fichas, com o aviso "custo incompleto"), os de [custo projetado](#atualizar-precos) e os que já têm compra.

Um insumo usado em ficha, compra, inventário ou movimento não pode ser excluído: desative.

## Embalagens

A compra é sempre feita em **embalagens**, nunca em quantidade solta. Cada insumo tem as suas, na parte **Embalagens de compra** da edição do insumo:

- **Nome**: Pacote, Caixa, Sachê, Fardo…
- **Marca** (opcional): a marca é da embalagem, porque é na compra que você escolhe a marca. O mesmo insumo pode ter embalagens de marcas diferentes, até com o mesmo nome (Caixa 1 kg · Nestlé e Caixa 1 kg · Melken); só não repete nome + marca.
- **Contém**:
  - **Unidade base**: a **Quantidade** e a **Unidade** (`g`, `kg`, `ml`, `l`, `un`). Ex.: Pacote = 500 g; Pacote = 1 kg.
  - **Outra embalagem**: a **Quantidade** e a **Embalagem contida**, do mesmo insumo. Ex.: Caixa = 400 Sachês; Fardo = 10 Pacotes.
- A frase de conferência mostra a conta inteira: *"1 Caixa = 400 Sachês = 400 un"*. Leia sempre.
- **Padrão nas compras**: já vem escolhida ao lançar uma compra deste insumo.
- **Quantidade em branco** = embalagem **pendente**: não pode ser usada em compras até você descobrir quantas unidades vêm nela (ex.: o palito, enquanto não se sabe quantos vêm no pacote).

Mudar uma embalagem não muda as compras antigas: cada compra guarda uma cópia do conteúdo do dia. Embalagem já usada não pode ser excluída, só desativada.

**Marca em uso**: a marca da embalagem da **última compra** do insumo (a mesma compra que define o custo); sem compra, a da embalagem padrão. É ela que aparece em cinza embaixo do nome na lista de insumos e na [Lista de ingredientes](#lista-de-ingredientes). A ficha técnica usa o insumo genérico: comprou outra marca, a ficha acompanha sozinha (marca e custo), sem editar nada.

## Compras

**Compras → Criar compra**, com a nota na mão:

1. **Data** e **Fornecedor** (opcional; crie pelo **+**). **Observações**, se quiser.
2. Em **Itens**, uma linha por produto da nota:
   - **Insumo** e **Embalagem** (só aparecem as que têm conteúdo informado, com a marca ao lado).
   - Comprou outra **marca** ou outro tamanho? Clique no **+** ao lado de **Embalagem**: nome, marca, quantidade e unidade. Ela é cadastrada no insumo e já fica escolhida na linha.
   - O insumo ainda não existe? Clique no **+** ao lado de **Insumo**: nome genérico, categoria, unidade base e a embalagem em que veio (com a marca). Insumo e embalagem ficam escolhidos na linha.
   - **Qtd. embalagens**.
   - **Preço informado**: **Total** (o valor da linha na nota) ou **Por embalagem**. O sistema guarda sempre o total.
   - **Validade** (opcional): para o que estraga. Com ela, o item entra nos [avisos de vencimento](?capitulo=estoque#validades).
   - A prévia da linha mostra a quantidade total e o custo por unidade base.
3. Confira o **Total da compra** com a nota e salve.

O custo do insumo é recalculado na hora, e com ele todas as preparações e produtos que o usam (em cascata). Isso vale também para compra editada, excluída ou lançada com data antiga.

Exemplos:

| Compra | Quantidade base | Custo |
|---|---|---|
| Café Estrada Real: 3 Pacotes (500 g), R$ 65,97 | 1500 g | R$ 0,043980/g |
| Açúcar sachê: 2 Caixas (400 un), R$ 39,60 | 800 un | R$ 0,049500/un |
| Copo de papel: 1 Caixa (1000 un), R$ 294,50 | 1000 un | R$ 0,294500/un |

Se um insumo da compra subiu mais que o limite configurado em relação à compra anterior, aparece um aviso ao salvar, com os produtos que passaram do CMV alvo. Veja [Alta de custo](?capitulo=custos).

## Atualizar preços

**Atualizar preços** (só o dono) é a lista de todos os insumos ativos, por categoria, para lançar o preço logo depois de comprar, sem montar a compra item a item.

- No alto: **Data da compra** (hoje), **Fornecedor** (opcional), a busca pelo nome, a **Categoria** e **Só os ainda não comprados**.
- Em cada linha: o **Último preço** (por embalagem, com a data), a **Embalagem** (vem a padrão de compra; dá para trocar), o **Preço da embalagem** (o da etiqueta) e a **Qtd.** de embalagens (vazio = 1).
- **Registrar**: as linhas com preço viram **uma compra** (observação "Lançada em Atualizar preços"), e as vazias são ignoradas. É uma compra como as outras: o custo dos insumos e das fichas é refeito em cascata, o histórico e o aviso de alta de custo funcionam, e a quantidade entra no estoque. Se usa o estoque, ponha a quantidade certa.

### Custo projetado

Insumo que já está nas fichas mas **ainda não foi comprado** (produto novo, teste de receita) pode ter um **custo projetado**: o preço estimado de uma embalagem.

- Na linha do insumo sem compra, o preço digitado vira projeção (a quantidade não aparece). Ex.: Fermento seco, Pacote 500 g, R\$ 21,43 → R\$ 0,04286/g.
- As fichas passam a usar esse custo, com o aviso **"Custo projetado: …"** no resumo e "(projetado)" na linha, em vez de "custo incompleto".
- Comprou de verdade? Marque **Comprei** na linha: o preço vira compra. Depois da **primeira compra**, a projeção deixa de valer (fica a compra).
- Para tirar a projeção, apague o preço e clique em **Registrar**.

## Lista de ingredientes

**Lista de ingredientes** (no menu, perto de Compras) mostra todos os insumos que as fichas **ativas** usam, agrupados pela categoria do insumo (Ingrediente, Embalagem, Descartável…). Serve de base para a lista de compras.

- Conta também o que vai **dentro das preparações**, em cascata. Ex.: o cookie usa a massa de cookie; a manteiga, a farinha e as gotas da massa aparecem na lista.
- Para cada insumo: a **marca em uso** (em cinza, a da última compra), a **embalagem de compra** (a padrão; sem ela, a primeira com conteúdo informado) e os produtos que o usam.
- Insumo **inativo** usado numa ficha ativa aparece marcado: reative-o ou troque-o na ficha.
- Ficha que não pode ser lida (ex.: ciclo entre preparações) aparece como aviso no alto, e os insumos dela ficam fora da lista.
- Sem quantidades: para saber **quanto** comprar, use a [Lista de compras](#lista-de-compras).

## Lista de compras

**Lista de compras** (no menu, perto de Compras) diz quanto comprar de cada insumo para os próximos dias.

1. **Comprar para quantos dias** (padrão 7). As quantidades de cada produto vêm da **média dos fechamentos** dos últimos 28 dias (vendido + sobras descartadas ou consumidas) × os dias, arredondadas para cima. Ex.: 25 cafés por dia × 7 = 175.
2. Em **Quanto vai vender**, corrija o que quiser: uma encomenda, um evento, um produto novo sem histórico (começa em 0). **Refazer pela média** volta às quantidades da média; **Zerar tudo** começa do zero (bom para uma encomenda só).
3. A lista explode cada ficha até os insumos, inclusive o que vai dentro das preparações, e soma o mesmo insumo de várias fichas.
4. **Descontar o estoque** (desligado por padrão): tira o saldo esperado de hoje ([Estoque](?capitulo=estoque)). Só ligue com inventário recente; saldo negativo conta como zero.
5. A coluna **Comprar** já vem em embalagens da compra, arredondando para cima: "1.312,5 g de café → **3 × Pacote de 500 g**", com a **sobra** ao lado. Insumo sem embalagem com conteúdo fica na unidade base (cadastre a embalagem no insumo).
6. **Custo estimado** (só o dono): embalagens × conteúdo × custo vigente. Insumo sem compra registrada aparece como "sem custo" e fica fora do total.

**Imprimir** sai só com a lista. **Copiar como texto** copia a lista do que falta comprar, por categoria, para colar no WhatsApp ou num bloco de notas. Nada é gravado: a lista é refeita a cada vez.

## Importar cupom fiscal

Compra feita com cupom fiscal (NFC-e, o cupom com QR code): **Compras → Importar cupom (QR code)**.

1. Leia o QR code do cupom. Com leitor de código ligado no computador, clique no campo e passe o cupom; ele digita o link sozinho. Com o celular, leia o QR code, copie o link e cole no campo. Também dá para digitar os 44 números da chave de acesso impressos no cupom. Clique em **Continuar**.
2. Clique em **Abrir cupom no site da SEFAZ**. Na aba que abre, marque a verificação "não sou robô" e clique em **Continuar consulta de NFC-e**. (O site da SEFAZ-DF exige essa verificação, por isso o sistema não consegue buscar o cupom sozinho.)
3. Quando os itens aparecerem, aperte **Ctrl+A** e depois **Ctrl+C**. Volte ao sistema, clique na caixa, aperte **Ctrl+V** e clique em **Ler cupom**.
4. Aparecem o fornecedor (pelo CNPJ), a data, o valor pago e os itens. Para cada item:
   - É insumo? Escolha **Insumo**, **Embalagem** e confira a **Qtd. embalagens**. Exemplo: o cupom diz "1 FD" de guardanapo e você cadastra por Pacote de 50: o fardo tem 10 pacotes, então são 10 embalagens.
   - É insumo, mas ainda não está cadastrado? Clique no **+** ao lado de **Insumo**. O cadastro vem preenchido pelo cupom: nome (a descrição do item), categoria Ingrediente, unidade base e a embalagem lida da descrição. Exemplos: "FORMA … PCT 100 UN" → Pacote = 100 un; "COBERTURA … 1,01 KG" vendido em PCT → Pacote = 1,01 kg; "QUEIJO … KG" vendido a peso → Quilo = 1 kg. Confira (principalmente a frase de conferência) e clique em **Criar**: o insumo e a embalagem ficam cadastrados e já selecionados na linha.
   - Não é insumo (produto de limpeza que você não controla, compra pessoal…)? Desligue **Importar este item**.
5. Confira o **Total importado** e clique em **Registrar compra**. A compra abre para conferir, como uma compra digitada.

Já abriu o cupom no celular ou no navegador antes? Clique em **Já copiei a página do cupom** e cole direto. Se a página colada for de outro cupom (diferente do QR code lido), o sistema avisa.

O preço de cada item já vem com o **desconto da nota rateado**: o desconto total é dividido entre os itens na proporção do valor de cada um, e a soma bate com o valor pago.

**O sistema aprende.** O que você escolheu para cada item (embalagem, quantas embalagens por unidade do cupom ou "não importar") fica gravado por fornecedor e código do produto. No próximo cupom do mesmo fornecedor, esses itens já vêm preenchidos; só confira.

O mesmo cupom não entra duas vezes: se a chave do cupom já foi importada, o sistema avisa qual é a compra. Se o site da SEFAZ estiver fora do ar ou o sistema não achar os itens no que foi colado, tente de novo copiando a página inteira, ou lance a compra pelo **Criar compra**.

## Política de custo

Em **Configuração financeira → Fichas técnicas → Custo dos insumos**:

- **Última compra** (padrão): o custo é o da compra mais recente. Vários itens do mesmo insumo na mesma compra são somados.
- **Média ponderada**: o custo é a média das compras, pesada pelo saldo em estoque. Só faz sentido com inventários e compras em dia. Veja [Estoque](?capitulo=estoque).

Trocar a política recalcula todos os insumos e fichas.
