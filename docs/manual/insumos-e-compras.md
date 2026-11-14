Insumo é tudo o que se compra: ingredientes, embalagens, descartáveis e produtos de limpeza. O custo de cada insumo sai das compras, e é dele que saem os custos das fichas.

## Insumos

**Insumos → Criar insumo**:

- **Nome**: único. Se o nome descreve a embalagem ("Açúcar sachê CX 400 UN"), o sistema oferece **Criar a embalagem sugerida pelo nome**. Confira antes de marcar.
- **Marca** (opcional) e **Categoria** (Ingrediente, Embalagem, Descartável, Limpeza…; crie uma nova pelo **+**).
- **Unidade base**: `g`, `ml` ou `un`. Todas as contas de custo são feitas nela: o café é por grama, o leite por ml, o copo por unidade. Depois que o insumo tem embalagens ou é usado em fichas, a unidade base fica fixa.
- **Ativo**: desligue para tirar das listas sem perder o histórico.

Na edição aparece o custo atual por unidade base. Abaixo ficam o gráfico e a tabela do [histórico de custo](?capitulo=custos).

Na lista, o filtro **Custo** mostra os insumos sem custo: eles entram como R$ 0 nas fichas, e as fichas mostram o aviso "custo incompleto".

Um insumo usado em ficha, compra, inventário ou movimento não pode ser excluído: desative.

## Embalagens

A compra é sempre feita em **embalagens**, nunca em quantidade solta. Cada insumo tem as suas, na parte **Embalagens de compra** da edição do insumo:

- **Nome**: Pacote, Caixa, Sachê, Fardo…
- **Contém**:
  - **Unidade base**: a **Quantidade** e a **Unidade** (`g`, `kg`, `ml`, `l`, `un`). Ex.: Pacote = 500 g; Pacote = 1 kg.
  - **Outra embalagem**: a **Quantidade** e a **Embalagem contida**, do mesmo insumo. Ex.: Caixa = 400 Sachês; Fardo = 10 Pacotes.
- A frase de conferência mostra a conta inteira: *"1 Caixa = 400 Sachês = 400 un"*. Leia sempre.
- **Padrão nas compras**: já vem escolhida ao lançar uma compra deste insumo.
- **Quantidade em branco** = embalagem **pendente**: não pode ser usada em compras até você descobrir quantas unidades vêm nela (ex.: o palito, enquanto não se sabe quantos vêm no pacote).

Mudar uma embalagem não muda as compras antigas: cada compra guarda uma cópia do conteúdo do dia. Embalagem já usada não pode ser excluída, só desativada.

## Compras

**Compras → Criar compra**, com a nota na mão:

1. **Data** e **Fornecedor** (opcional; crie pelo **+**). **Observações**, se quiser.
2. Em **Itens**, uma linha por produto da nota:
   - **Insumo** e **Embalagem** (só aparecem as que têm conteúdo informado).
   - **Qtd. embalagens**.
   - **Preço informado**: **Total** (o valor da linha na nota) ou **Por embalagem**. O sistema guarda sempre o total.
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

## Política de custo

Em **Configuração financeira → Fichas técnicas → Custo dos insumos**:

- **Última compra** (padrão): o custo é o da compra mais recente. Vários itens do mesmo insumo na mesma compra são somados.
- **Média ponderada**: o custo é a média das compras, pesada pelo saldo em estoque. Só faz sentido com inventários e compras em dia. Veja [Estoque](?capitulo=estoque).

Trocar a política recalcula todos os insumos e fichas.
