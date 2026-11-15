# Domínio de cardápio e produção

Inteligência de cardápio (fase 7, seção 4 de `docs/06-indices-e-projecoes.md`), com as mesmas regras de `app/Domain/Custos/`:
classes puras, `BigDecimal`, arredondamento só na exibição, testes em `tests/Unit/Domain/Cardapio/`.

- `CalculadoraCardapio::abc` — curva ABC pela margem total do mix (A até 80% acumulado, B até 95%, C o resto; o primeiro é sempre A; margem ≤ 0 é C).
- `CalculadoraCardapio::matriz` — engenharia de cardápio: popular = participação na quantidade ≥ 70% × 1/N; margem alta = margem unitária ≥ média ponderada. Quadrantes em `ClassificacaoCardapio`.
- `SugestorProducao` — média vendida no mesmo dia da semana nas últimas 4 semanas × (1 + margem de segurança) − sobra reaproveitável, arredondada para cima.
- `PlanejadorCardapio` — rascunho do cardápio (fase 10, seção 12 de `docs/02`): preço planejado, CMV, margem e preço sugerido por item; resumo por seção e comparação com o cardápio atual. Ideias sem ficha (custo estimado) e mix estimado (fase 14, seção 12.1): `ResumoMix` (faturamento, CMV ponderado e margem por dia) e `ProjecaoMix` (cobertura da meta do dia e resultado do mês). Ponte em `App\Services\PlanejamentoCardapioService`.

O comparativo por dia da semana fica em `App\Domain\Indices\CalculadoraAcompanhamento::porDiaDaSemana`.
A ponte com o banco fica em `App\Services\CardapioService`.
