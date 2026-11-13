# Domínio de estoque

Estoque e CMV real (fase 8, seções 3, 7.3, 9 e 10 de `docs/02-dominio-e-calculos.md`), com as mesmas regras de `app/Domain/Custos/`:
classes puras, `BigDecimal`, arredondamento só na exibição, testes em `tests/Unit/Domain/Estoque/`.

- `CalculadoraEstoque::processar` — saldo esperado e custo médio ponderado de um insumo a partir de `EventoEstoque` (compra, entrada/saída avulsa, baixa pelas vendas, contagem de inventário). A média pesa só o saldo físico.
- `ExplosorFicha::porUnidade` — ficha de venda explodida até os insumos (quantidade base por unidade vendida), em fração exata.
- `CalculadoraEstoque::quantidadeBase` / `valor` — contagem por embalagem e valor do saldo.
- `CalculadoraCmvReal::calcular` — estoque inicial + compras − estoque final entre dois inventários, CMV real %, diferença para o teórico, consumo por insumo e desvio real × esperado pelas fichas.

A ponte com o banco fica em `App\Services\EstoqueService`.
