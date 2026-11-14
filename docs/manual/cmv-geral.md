O CMV de cada produto está na ficha. O **CMV geral** é o do negócio: quanto do faturamento vai para mercadoria, considerando **quanto se vendeu de cada produto** (o mix).

```
CMV geral = Σ (custo × quantidade vendida) ÷ Σ (preço × quantidade vendida)
```

Exemplo: 100 cafés coados (custo R$ 0,7759, preço R$ 3,25) e 50 unidades de um produto de custo R$ 1,50 e preço R$ 5,00. Custo = R$ 152,59, faturamento = R$ 575,00, CMV geral = **26,5%**, mais que os 23,9% do café, porque o outro produto pesa.

O CMV geral usa o custo e o preço **de hoje** das fichas.

## Períodos de venda

**CMV geral → Períodos de venda** guarda quanto se vendeu de cada produto num intervalo de datas.

- **Período automático do mês** ("Fechamentos — novembro/2026", por exemplo): criado e atualizado sozinho a partir das **vendas por produto** lançadas nos [fechamentos do dia](?capitulo=dia-a-dia#fechamento-do-dia). É só de leitura.
- **Período manual**: **Criar período de venda** com **Nome**, **Início**, **Fim** e as **Vendas do período** (produto e quantidade). Serve para testar um mix ("um mês bom") ou lançar vendas que vieram de outro lugar.
- **Importar CSV** (na edição de um período manual): uma linha por produto, `produto;quantidade`. O nome precisa ser igual ao cadastrado. Dá para escolher o arquivo ou colar o texto, e apagar os lançamentos atuais antes.

## Painel de CMV

**CMV geral → Painel de CMV**:

- Escolha o **período**.
- **CMV geral (pelo mix)**, **Custo do mix** e **Margem total**.
- Tabela por produto: quantidade, custo, preço, CMV e o peso no faturamento.
- Ranking de margem: quem mais traz dinheiro no total (margem unitária × quantidade).
- **Média simples dos produtos ativos**: a média dos CMV das fichas, sem considerar as vendas. É só um indicador: o número que vale é o CMV pelo mix.

O CMV geral de um período pode alimentar as metas: em [Configuração financeira](?capitulo=metas#configuracao-financeira), escolha o período em **CMV: usar o CMV geral do período**.

## Simulador de variação de insumo

**CMV geral → Simulador** responde "e se o café subir 15%?" sem gravar nada.

- **Insumo** e **Variação** em % (negativo = baixa).
- **Período** (opcional): mostra o custo e a margem do mix, antes e depois.
- **Só produtos afetados**: esconde os produtos que não usam o insumo.
- A tabela mostra, por produto, o custo e o CMV atuais e simulados, o preço sugerido e o status. Os produtos que passam do alvo ficam em destaque.

O insumo é procurado também dentro das preparações: simular o café muda o café coado e, por ele, todos os produtos que o usam.

Para ver o efeito de uma compra **já feita**, use o [histórico de custo](?capitulo=custos).
