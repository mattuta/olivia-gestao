# Visão geral

## Problema
Hoje as fichas técnicas ficam numa planilha (`FICHAS_TECNICAS.xlsx`) com uma aba de estoque/preços e uma aba por ficha. Cada ficha nova é uma cópia manual, os valores são digitados (não há fórmulas ligando as abas) e, quando o preço de um insumo muda, é preciso atualizar tudo à mão.

## O que a ferramenta resolve (MVP)
1. Cadastrar **insumos** e registrar **compras** → custo por grama/ml/unidade calculado automaticamente.
2. Montar **preparações** (receitas em lote com rendimento) reutilizáveis.
3. Montar **produtos do cardápio** (fichas de venda) com preço de venda e CMV alvo.
4. Ver, por produto: custo unitário, **CMV %**, **preço sugerido**, margem de contribuição e markup.
5. Ver o **CMV geral** do cardápio a partir de um mix de vendas (quantidades vendidas por produto num período).
6. Quando um insumo muda de preço, todas as fichas afetadas se atualizam e o sistema destaca as que passaram do CMV alvo.

## Fora do escopo do MVP
- PDV / registro de vendas em tempo real (o mix é lançado manualmente ou importado)
- Financeiro completo (contas a pagar, fluxo de caixa)
- Fiscal / emissão de nota
- Multiusuário com permissões

## Telas principais (Filament)
- **Insumos** (lista com custo atual por unidade base, último preço, data da última compra)
- **Compras** (lançamento rápido; pode ter vários itens)
- **Preparações** (editor de componentes + rendimento; mostra custo do lote e custo por g/ml/un)
- **Produtos / Fichas** (editor de componentes; quadro com custo, CMV, preço sugerido; versão para impressão/PDF)
- **Painel de CMV** (mix do período → CMV geral; ranking de produtos por CMV e por margem)
- **Simulador** (e se o café subir 15%? quais fichas estouram o alvo?)
