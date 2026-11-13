# Domínio de índices e metas

Índices, metas e projeções (`docs/06-indices-e-projecoes.md`), com as mesmas regras de `app/Domain/Custos/`:
classes puras, `BigDecimal` (nunca `float`), percentuais como fração, arredondamento só na exibição e teste Pest em `tests/Unit/Domain/Indices/`.

Fase 5: `CalculadoraIndices` (custos fixos do mês com vigência/recorrência/depreciação, taxa média, MC, ponto de equilíbrio,
metas mensal/diária/por peso, clientes por dia, lucro projetado, margem de segurança, payback, projeção de fechamento,
meta traduzida em produtos), `Calendario` (dias abertos com exceções, pesos, "mês N" desde a abertura), `Cenario` (simulador).
DTOs: `DadosContaFixa`, `DadosEquipamento`, `DadosMeioPagamento`, `ParametrosIndices`, `ResultadoIndices`, `ResultadoCustosFixos`,
`LinhaCustoFixo`, `IndicesMes`; enum `Recorrencia`.

Fase 6: `CalculadoraAcompanhamento` (realizado × meta, projeção, ticket médio real, faturamento por hora, perda real, pesos pelas
médias reais). DTOs: `DadosFechamento`, `DadosSobra`, `LinhaDia`, `ResultadoAcompanhamento`, `ResultadoPerda`; enum `DestinoSobra`.

A ponte com o banco fica em `App\Services\IndicesService` e `App\Services\AcompanhamentoService`.

Fase 11: `AgendaContas` (DTOs `DadosVencimentoConta`, `DadosPagamentoConta`, `Vencimento`; enum `SituacaoVencimento`) — vencimentos do mês, desconto, situação e totais (seção 6 de `docs/06-indices-e-projecoes.md`). Ponte em `App\Services\ContasPagarService`.
