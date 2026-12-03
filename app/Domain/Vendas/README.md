# Domínio de vendas (PDV)

PDV de balcão (fase 19, seção 15 de `docs/02-dominio-e-calculos.md`), com as mesmas regras de `app/Domain/Custos/`:
classes puras, `BigDecimal`, arredondamento só na exibição, testes em `tests/Unit/Domain/Vendas/`.
Módulo à parte: não muda nenhum cálculo existente; só produz os dados que o fechamento do dia já recebe.

- `CalculadoraVenda::calcular` — itens (bruto, desconto do item), desconto da venda rateado pelos itens (o rateio do cupom, `CalculadoraCupom::ratear`) e total.
- `CalculadoraVenda::troco` — confere os pagamentos com o total (exato) e devolve o troco (só o meio dinheiro recebe a mais).
- `CalculadoraVenda::excedeLimiteDesconto` — desconto total acima do limite do colaborador (fração do bruto).
- `ConferenciaCaixa::calcular` — dinheiro esperado na gaveta (fundo + dinheiro das vendas + suprimentos − sangrias) e diferença para o contado.
- `ConsolidadorDia::consolidar` — vendas pagas do dia → pagamento por meio, faturamento, nº de vendas e quantidade por produto (combo pela composição gravada).
