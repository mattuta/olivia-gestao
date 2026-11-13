# Domínio de estoque

Estoque e CMV real (fase 8, seções 3, 7.3 e 9 de `docs/02-dominio-e-calculos.md`), com as mesmas regras de `app/Domain/Custos/`:
classes puras, `BigDecimal`, arredondamento só na exibição, testes em `tests/Unit/Domain/Estoque/`.

- `CalculadoraEstoque::processar` — saldo e custo médio ponderado de um insumo a partir de `EventoEstoque` (compra, entrada/saída avulsa, contagem de inventário). Sem baixa por vendas: o consumo aparece no inventário seguinte.
- `CalculadoraEstoque::quantidadeBase` / `valor` — contagem por embalagem e valor do saldo.
- `CalculadoraCmvReal::calcular` — estoque inicial + compras − estoque final entre dois inventários, CMV real %, diferença para o teórico e consumo por insumo.

A ponte com o banco fica em `App\Services\EstoqueService`.
