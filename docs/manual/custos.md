Cada compra registra quanto o insumo custou naquele dia. Com isso, o sistema mostra o histórico de custo e avisa quando um insumo sobe demais.

## Histórico de custo

Na edição de cada insumo (**Insumos → editar**), abaixo do formulário:

- **Gráfico**: o custo de cada compra ao longo do tempo. Insumos em g ou ml aparecem por kg ou por litro, para ficar mais fácil de ler; as contas continuam por g e ml.
- **Histórico de compras**: data, compra, fornecedor, embalagens, preço total, custo e a **variação** em relação à compra anterior.

Cada compra é um ponto. Vários itens do mesmo insumo na mesma compra são somados.

```
variação = (custo desta compra − custo da anterior) ÷ custo da anterior
```

## Alerta de alta

Em **Configuração financeira → Fichas técnicas → Avisar quando um insumo subir mais que** (padrão 10%; **0 desliga**).

- **Ao salvar uma compra**: aviso para cada insumo que subiu acima do limite, com os produtos que estavam dentro do CMV alvo e agora passaram.
- **No Início**: o alerta continua por 30 dias depois da compra, com link para o insumo.

A comparação é sempre de compra com compra, mesmo com a política de média ponderada.

Exemplo: o café estava a R$ 0,04398/g. Uma compra de 1 pacote de 500 g por R$ 30,00 sai a R$ 0,06/g: alta de **36,4%**, e o Café coado 100 ml passa do CMV alvo.

## O que fazer com uma alta

1. **Conferir a compra**: embalagem ou quantidade errada parecem alta. Ex.: lançar "1 Pacote" quando vieram 2.
2. **Se a alta é real**, ver o impacto no [Simulador](?capitulo=cmv-geral#simulador-de-variacao-de-insumo) e na lista de produtos (filtro **Status do CMV**).
3. **Decidir**: trocar de fornecedor, ajustar a porção, subir o preço (pelo [planejamento do cardápio](?capitulo=cardapio#planejar-o-proximo-cardapio)) ou aceitar por um tempo.
