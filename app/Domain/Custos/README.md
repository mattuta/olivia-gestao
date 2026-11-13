# Domínio de custos

Regras de custo, unidades e CMV (`docs/02-dominio-e-calculos.md`) vivem aqui, como **classes puras**:

- recebem dados (escalares, `BigDecimal`, DTOs) e devolvem resultados (DTOs);
- não usam Eloquent, Filament, facades nem banco: Models e Resources chamam estas classes, nunca o contrário;
- toda conta usa `Brick\Math\BigDecimal` (escala interna de 6 casas para custos), nunca `float`;
- arredondamento só na exibição (`App\Support\Formato`);
- toda classe nasce com teste Pest em `tests/Unit/Domain/Custos/`.

Fase 1: `Unidade`, `ConversorUnidade`, `CalculadoraEmbalagem`, `CalculadoraCustoInsumo`, `SugestorEmbalagem`
(DTOs `DadosEmbalagem`, `CompraRegistrada`, `ResultadoItemCompra`, `CustoInsumo`, `SugestaoEmbalagem`; erros em `CalculoInvalido`).
Fase 2: `CalculadoraFicha` (DTOs `DadosPreparacao`, `DadosComponente`, `DadosInsumoCusto`, `ResultadoFicha`, `LinhaFicha`; enum `TipoItem`).
Fase 3: `CalculadoraFicha::calcularProduto` (DTOs `DadosProduto`, `DadosCustoAdicional`, `ResultadoProduto`; enum `StatusCmv`).
Fase 4: `CalculadoraCmvGeral` (DTOs `ItemMix`, `LinhaMix`, `ResultadoCmvGeral`), `SimuladorVariacao`, `LeitorVendasCsv` (`LinhaVendaCsv`, `LeituraVendasCsv`).
Fase 9: `HistoricoCusto` (DTO `PontoHistorico`): custo de cada compra e variação sobre a anterior; `SimuladorVariacao::substituir`. Ponte em `App\Services\HistoricoCustoService`.
A ponte com o banco da fase 4 fica em `App\Services\CmvGeralService`.
A ponte com o banco fica em `App\Services\CustoInsumoService` e `App\Services\CustoFichaService`.
