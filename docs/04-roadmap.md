# Roadmap por fases

Cada fase termina com: testes passando, `pint` limpo, seeders atualizados e um commit.
Use o skill `/implementar-fase N` para começar uma fase.

## Fase 0 — Setup ✅ (concluída em 2026-11-10)
- [x] Projeto Laravel 13 + Filament 5 + Pest 4 + brick/math 1.0 + Pint
- [x] Painel Filament em `/admin`, usuário inicial via `UsuarioAdminSeeder` (`ADMIN_NAME/EMAIL/PASSWORD` no `.env`, lidos por `config/olivia.php`)
- [x] Locale `pt_BR` (traduções em `lang/pt_BR/`), timezone `America/Sao_Paulo`, formatação R$ via `App\Support\Formato` (BigDecimal, HALF_UP só na exibição) e `Number::useLocale('pt_BR')` para colunas do Filament
- [x] Estrutura `app/Domain/Custos/` criada (README com as regras)
- **Pronto quando:** `php artisan test` roda e o painel abre.
- Requisito: PHP **≥ 8.4.1** (dependências do Symfony 8.1).

## Fase 1 — Insumos e compras ✅ (concluída em 2026-11-12)
- [x] Migrations/models: categorias_insumo, insumos, **embalagens**, fornecedores, compras, compra_itens, configuracoes
- [x] `Unidade`, `ConversorUnidade`, `CalculadoraEmbalagem` (conteúdo base, aninhamento, ciclo, profundidade 3, frase de conferência), `CalculadoraCustoInsumo` (item de compra, preço por embalagem, custo vigente por `ultima_compra`) — puros, testados
- [x] `SugestorEmbalagem` (lê "CX 400 UN", "PT 50 FL" do nome e sugere; no cadastro de insumo vira checkbox "criar a embalagem sugerida")
- [x] `CustoInsumoService` liga models ↔ domínio: cache de `conteudo_base`, snapshot do item de compra, `custo_unitario_atual` do insumo; evento `CustoInsumoAlterado` como gancho da cascata (fases 2–3); comando `php artisan custos:recalcular`
- [x] Resources Filament:
  - Insumos, com relation manager de **Embalagens** (frase de conferência "1 Caixa = 400 Sachês = 400 un", aviso de pendente, validação de ciclo/unidade pelo domínio, exclusão só se não estiver em uso)
  - Compras: repeater de itens com select insumo → select embalagem (padrão pré-selecionada, pendentes desabilitadas), quantidade, toggle "preço total / preço por embalagem", prévia "= 800 un a R$ 0,049500/un" e total da compra
  - Fornecedor e categoria: criados pelo próprio select (sem tela própria)
- [x] `InsumosSeeder` com `docs/dados-iniciais/insumos.csv`, `embalagens.csv` e `compras.csv` (compra do palito pulada enquanto a embalagem estiver pendente)
- **Pronto quando:** casos 1.x de `05-casos-de-teste.md` passam. ✅

## Fase 2 — Preparações (sub-receitas) ✅ (concluída em 2026-11-12)
- [x] componentes (polimórfica, morph map `insumo`/`preparacao`), preparacoes
- [x] `CalculadoraFicha` para preparações (sub-preparações aninhadas, detecção de ciclo, FC, unidade incompatível, propagação de "custo incompleto" com a lista dos insumos sem custo)
- [x] `CustoFichaService`: caches da preparação, simulação do formulário sem gravar; listener `RecalcularPreparacoes` (cascata a partir de `CustoInsumoAlterado`) e evento `CustoPreparacaoAlterado` (gancho para produtos na fase 3); `custos:recalcular` inclui preparações
- [x] Resource com repeater de componentes (select pesquisável agrupado insumo/preparação, unidade compatível, FC, custo da linha ao vivo), rendimento, quadro com custo do lote / custo por unidade e aviso de custo incompleto
- [x] Preparação/insumo usados em ficha não podem ser excluídos (só desativados); unidade base do insumo fica fixa depois de usada
- [x] `FichasSeeder` com as preparações de `fichas.json`
- **Pronto quando:** casos 2.x passam. ✅

## Fase 3 — Produtos (fichas de venda) e CMV individual ✅ (concluída em 2026-11-12)
- [x] produtos, custos_adicionais (morph map ganha `produto`)
- [x] `CalculadoraFicha::calcularProduto` → `ResultadoProduto` (custo unitário, CMV %, preço sugerido, margem com taxas de venda, markup, `StatusCmv`, itens sem custo); rendimento > 1 divide os componentes
- [x] Quadro de resultado na tela (ao vivo): custo unitário, CMV %, preço sugerido, margem, markup, status vs. alvo, avisos de custo incompleto. CMV alvo digitado em % (5–95) e gravado como fração
- [x] Lista de produtos com colunas de CMV (badge vermelho quando acima do alvo), alvo, preço sugerido e ícone de custo incompleto
- [x] Ficha para impressão: página `/admin/produtos/{id}/ficha` (print-friendly, botão Imprimir)
- [x] Cascata síncrona: compra → custo do insumo → `RecalcularFichas` (preparações em ordem → produtos); custo adicional, componente, preço/alvo/rendimento também recalculam. `custos:recalcular` cobre tudo
- [x] Repeater de componentes compartilhado entre preparação e produto (`App\Filament\Fichas\ComponentesFicha`)
- [x] `FichasSeeder` cria o produto "Café coado 100 ml" de `fichas.json`
- **Pronto quando:** caso 3.1 (café coado) bate com a planilha. ✅ (0,775850 · 23,87% · preço sugerido 3,1034)

## Fase 4 — CMV geral e simulações ✅ (concluída em 2026-11-12)
- [x] periodos_venda, vendas_periodo (lançamento manual com prévia ao vivo do CMV geral + importação CSV "produto;quantidade", com ou sem cabeçalho, `;` ou `,`, vírgula decimal; erros por linha; opção de apagar os lançamentos atuais)
- [x] `CalculadoraCmvGeral` (mix do período e média simples do cardápio), `SimuladorVariacao`, `LeitorVendasCsv` — puros; `CmvGeralService` liga ao banco
- [x] Página "Painel de CMV" (grupo **CMV geral**): CMV geral teórico, faturamento, custo do mix e margem total; ranking por CMV e por margem total; CMV médio do cardápio com aviso de que não é ponderado
- [x] Página "Simulador": variação % em um insumo (sem gravar) → custo/CMV/preço sugerido/status de cada ficha afetada e, escolhendo um período, CMV geral atual × simulado
- [x] Produto com vendas lançadas não pode ser excluído (só desativado)
- **Pronto quando:** caso 4.1 passa. ✅ (152,585 ÷ 575 = 26,54%)

## Fase 5 — Índices, metas e projeções ✅ (concluída em 2026-11-12; ver `06-indices-e-projecoes.md`)
- [x] Tabelas: contas_fixas (vigência + recorrência mensal/anual/eventual), equipamentos, meios_pagamento, calendario_excecoes; chaves novas em `configuracoes`
- [x] Domínio puro em `app/Domain/Indices/`: `CalculadoraIndices` (fixos do mês, taxa média, MC %, ponto de equilíbrio, meta mensal/diária simples e por peso, clientes/dia, dia mínimo, custo fixo por dia, lucro projetado, margem de segurança, payback, projeção de fechamento, meta em produtos pelo mix), `Calendario`, `Cenario`; `IndicesService` liga ao banco
- [x] Grupo **Financeiro**: Configuração financeira (calendário, pesos por dia, CMV informado ou do período de venda, perdas, outros variáveis, metas, taxas das fichas), Contas fixas (ação "Novo valor" encerra a vigência anterior), Equipamentos (depreciação), Meios de pagamento (taxa média e aviso quando Σ ≠ 100%), Feriados e exceções
- [x] Grupo **Metas**: Painel do mês (PE, metas, meta por dia da semana, meta em produtos, "e se eu faturar R$ X" → lucro/margem de segurança/payback, custos variáveis, peso de cada conta fixa), Projeção 12 meses, Simulador de cenários (custos fixos a mais, preço ±%, CMV, lucro, dias abertos — lado a lado)
- [x] `FinanceiroSeeder`: aluguel real (R$ 1.000 meses 1–6; R$ 1.200 do mês 7 em diante, sem fim); demais contas, equipamento, meios e metas = cenário de exemplo dos casos 5.x, com abertura provisória em 01/11/2026
- **Pronto quando:** casos 5.x passam. ✅ (PE 5.482,16 · meta 7.760,06 · meta/dia 352,73 · mês 7: 3.810,00 / 5.785,88)
- Gráfico realizado × meta fica para a fase 6 (depende dos fechamentos diários).

## Fase 6 — Fechamento do dia e acompanhamento
- fechamentos_diarios (+ por meio de pagamento, + vendas por produto opcional), producao_sobras
- Tela "Hoje" mobile-first: meta do dia, quanto falta, lançamento do fechamento
- Realizado × meta, projeção de fechamento, ticket médio real, perda real
- Vendas por produto do fechamento alimentam o mix da fase 4 automaticamente
- Pesos por dia da semana recalculados pelas médias reais

## Fase 7 — Inteligência de cardápio e produção
- Sugestão de produção do dia (média por dia da semana das últimas 4 semanas)
- Curva ABC por margem e matriz de engenharia de cardápio
- Comparativo por dia da semana e custo fixo por dia aberto

## Fase 8 — Estoque e CMV real (opcional)
- Movimentos de estoque a partir das compras (em unidades base via embalagens), baixas por produção, inventário físico contado por embalagem ("2 caixas + 37 sachês")
- Política de custo média ponderada
- CMV real do período e comparação com o teórico

## Ideias depois
- Histórico de custo por insumo (gráfico)
- Alerta quando um insumo sobe mais que X%
- Importar a planilha antiga direto
- Cardápio público gerado das fichas ativas
