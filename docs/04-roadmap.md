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

## Fase 6 — Fechamento do dia e acompanhamento ✅ (concluída em 2026-11-12)
- [x] fechamentos_diarios (data única) + fechamento_pagamentos + fechamento_vendas (opcional) + producao_sobras (ligadas ao fechamento, com cópia do custo unitário do produto no dia)
- [x] `CalculadoraAcompanhamento` pura: realizado × meta dia a dia e acumulado, projeção de fechamento, ticket médio real, faturamento por hora, perda real (só descarte; consumo de funcionário à parte), pesos pelas médias reais; `AcompanhamentoService` liga ao banco
- [x] **Dashboard (tela inicial depois do login)**: "Hoje" (meta do dia, vendido, quanto falta ou quanto passou, clientes estimados pelo ticket real/estimado, botão lançar/editar fechamento), o mês até agora (faturamento × meta até hoje, projeção × meta e equilíbrio, ticket, perda real × estimada, CMV médio do cardápio, MC), gráfico realizado × meta acumulado e alertas (dias sem fechamento, CMV acima do alvo, insumo sem custo, configuração pendente)
- [x] Grupo **Dia a dia**: Fechamentos do dia (formulário mobile-first; meios de pagamento pré-preenchidos e somados no faturamento; prévia com meta, atingimento, ticket e diferença dos meios; lançar um dia já lançado abre a edição) e Acompanhamento do mês (tabela dia a dia, links para lançar)
- [x] Vendas por produto dos fechamentos mantêm o período de venda **automático** do mês ("Fechamentos — Novembro/2026"), somente leitura, usável como fonte do CMV dos índices
- [x] Configuração financeira: ação "Pesos pelas médias reais" (últimas 8 semanas; exige fechamento em todos os dias de funcionamento)
- [x] Produto com venda em fechamento ou sobra lançada não pode ser excluído
- **Regras:** dia aberto já passado sem fechamento conta como zero no acumulado e na projeção (e aparece nos alertas); hoje só conta depois de lançado; dia extra com fechamento entra no realizado sem meta.

## Fase 7 — Inteligência de cardápio e produção ✅ (concluída em 2026-11-12)
- [x] Sugestão de produção do dia (`SugestorProducao`): média vendida nos 4 mesmos dias da semana anteriores (só dias com fechamento; vendido = quantidade lançada, ou produzido − sobra, ou 0 se o fechamento tem vendas de outros produtos) × (1 + margem de segurança, padrão 10%) − sobra reaproveitável do último fechamento, arredondada para cima. Vale para produtos marcados "Produzido antes de abrir". Página **Produção do dia** e linha "Produzir hoje" no dashboard
- [x] Curva ABC por margem total e matriz de engenharia de cardápio (`CalculadoraCardapio`) sobre qualquer período de venda (inclusive o automático dos fechamentos): página **Engenharia de cardápio** (grupo CMV geral)
- [x] Comparativo por dia da semana (`CalculadoraAcompanhamento::porDiaDaSemana`): faturamento/atendimentos/ticket médios, atingimento, margem de contribuição e sobra após o custo fixo por dia aberto; página **Comparativo por dia** (grupo Metas)
- [x] Margem de segurança da produção na configuração financeira

## Fase 8 — Estoque e CMV real ✅ (concluída em 2026-11-13)
- [x] Domínio puro em `app/Domain/Estoque/`: `CalculadoraEstoque` (saldo e custo médio ponderado a partir de compras, entradas/saídas avulsas e contagens; contagem no fim do dia; contagem por embalagem), `CalculadoraCmvReal` (EI + compras − EF, CMV real %, diferença para o teórico, consumo por insumo, avisos); `EstoqueService` liga ao banco
- [x] Saldo calculado (não guardado): compras entram direto de `compra_itens`; `movimentos_estoque` guarda só os avulsos (perda, consumo interno, doação, correção); inventário fechado redefine o saldo
- [x] Inventário contado por embalagem ("2 Caixas + 37 un"), formulário já com uma linha por insumo ativo na embalagem padrão (em branco = não contado). Fechar grava o custo de cada insumo na data; reabrir para corrigir
- [x] Política de custo `media_ponderada` funcionando (Configuração financeira → Fichas técnicas → Custo dos insumos); trocar recalcula insumos e fichas em cascata; saída avulsa e inventário entram na média
- [x] Grupo **Estoque**: Saldo do estoque (valor, negativos, extrato por insumo), Inventários, Entradas e saídas avulsas, CMV real × teórico (dois inventários fechados; faturamento e mix dos fechamentos do dia; avisos de não contado e consumo negativo; consumo por insumo)
- **Pronto quando:** casos 8.x passam. ✅
- [x] Baixa teórica pelas vendas: `ExplosorFicha` explode a ficha até os insumos (FC, rendimento, sub-preparações em cascata, fração exata); consumo do dia = vendido + sobras descartadas/consumidas. Saldo do estoque vira saldo **esperado**; o ajuste do inventário é o desvio. A média ponderada pesa só o saldo físico
- [x] CMV real × teórico: consumo esperado pelas fichas e **desvio por insumo** (real − esperado, em quantidade, % e R$) para os insumos contados nos dois inventários; aviso de fichas que não puderam ser explodidas

## Fase 9 — Histórico e alerta de custo ✅ (concluída em 2026-11-13)
- [x] `HistoricoCusto` puro: custo de cada compra do insumo e variação sobre a compra anterior; `HistoricoCustoService` liga ao banco
- [x] Tela do insumo: gráfico do custo por compra (R$/kg, R$/l ou R$/un), com o custo médio na política de média ponderada, e tabela das compras (fornecedor, embalagens, preço, variação)
- [x] Alerta de alta acima de X% (Configuração financeira → Fichas técnicas, padrão 10%, 0 desliga): aviso ao salvar a compra e no painel inicial por 30 dias, com os produtos que passaram do CMV alvo por causa da alta
- **Pronto quando:** casos 9.x passam. ✅

## Fase 10 — Planejamento de cardápio ✅ (concluída em 2026-11-13)
- [x] `PlanejadorCardapio` puro (`app/Domain/Cardapio/`): cada item com o preço planejado (ou o atual), CMV %, preço sugerido, margem e status; resumo por seção (CMV médio, faixa de preços) e comparação com o cardápio atual (CMV médio, entram, saem, preços alterados)
- [x] Rascunho único (`cardapio_secoes`, `cardapio_itens`) na página **Planejar cardápio**: seções e produtos em ordem, preço planejado opcional, prévia ao vivo; "Começar do cardápio atual" (ativos agrupados pela categoria)
- [x] **Aplicar no cardápio** (com confirmação): preços planejados viram preço de venda (categoria do produto não muda), produtos do rascunho ativados e os de fora desativados
- [x] Impressão A4 do rascunho (uso interno, com custo, CMV e margem)
- **Pronto quando:** casos 10.x passam. ✅

## Fase 11 — Contas a pagar ✅ (concluída em 2026-11-13)
- [x] Conta fixa com dia de vencimento (anual: mês), dia limite e valor com desconto
- [x] `AgendaContas` pura (`app/Domain/Indices/`): vencimentos do mês, situação (paga, desconto disponível, vence hoje, vencida, a vencer, sem dia), totais, por categoria; `ContasPagarService` liga ao banco
- [x] Registrar pagamento (competência, data, valor; sugere o valor com desconto dentro do prazo) pela tabela ou pelo painel; tela de pagamentos para corrigir ou desfazer
- [x] Painel na tela de Contas fixas: previsto, pago, a pagar, vencido, economia, desconto disponível; vencidas e próximos 7 dias com botão Pagar; gráficos por categoria e previsto × pago (12 meses)
- [x] Alertas no Início: contas vencidas, desconto acabando e conta vencendo hoje ou amanhã
- **Pronto quando:** casos 11.x passam. ✅

## Fase 12 — Pronto para abrir ✅ (concluída em 2026-11-13)
- [x] Seeders: `FinanceiroSeeder` só com o real (aluguel a partir da abertura prevista, 12/2026); o cenário de exemplo virou `CenarioExemploSeeder` (testes e demonstração, fora do `db:seed`)
- [x] `olivia:limpar-exemplo` (e botão nos Primeiros passos): remove o exemplo que não foi mexido (conta sem pagamento e sem vencimento, meio sem fechamento, configuração igual ao exemplo; as duas faixas do aluguel juntas), com backup antes
- [x] **Primeiros passos** no Início: dados de exemplo, abertura, meios de pagamento, contas com vencimento, insumos com compra, fichas com preço, inventário inicial, primeiro backup; some quando tudo estiver feito
- [x] Backup: `olivia:backup` (`VACUUM INTO`, últimos 30 em `storage/app/backups`), diário pelo agendador; tela **Sistema → Backups** (fazer e baixar)
- [x] **Sistema → Usuários** (todos com acesso completo) e página de Perfil para trocar a própria senha
- [x] Uso local: `iniciar-olivia.bat` (backup, migrations, agendador e servidor na rede local para o celular) e `docs/07-uso-local.md`

## Fase 13 — Perfis, colaborador e registro de ações ✅ (concluída em 2026-11-13)
- [x] Perfis **dono** (tudo) e **colaborador** (dia a dia, sem custo, CMV, margem nem financeiro): menu e endereço direto bloqueados (`SoDono`)
- [x] Colaborador: Início só com "Hoje"; fechamento só de hoje e ontem (os antigos nem aparecem); compras; contagem de inventário (não fecha nem reabre); entradas/saídas avulsas; produção do dia; **Receitas** (fichas sem custo, com modo de preparo). Excluir é só do dono
- [x] Usuários com perfil e **ativo** (desativado não entra; o histórico fica); sempre sobra um dono ativo; quem já tem registro não é excluído, só desativado
- [x] **Registro de ações** (`registros_atividade`, trait `RegistraAtividade` em 24 models, sem pacote): quem, quando, o quê, campos alterados (sem senha e sem caches de custo); entrada, saída e login que falhou; backup, limpeza do exemplo, rascunho e aplicação do cardápio. Só leitura, guardado para sempre; tela com filtros e "Histórico" de cada registro

## Fase 14 — Planejamento com ideias e mix estimado ✅ (concluída em 2026-11-15)
- [x] **Ideias** no rascunho (sem ficha): nome, preço planejado e custo estimado opcional; CMV pela estimativa ou "custo a definir"; Aplicar ignora as ideias
- [x] **Criar ficha** a partir da ideia: produto inativo com nome, preço e categoria = seção; o rascunho passa a apontar para ele
- [x] **Mix estimado**: vendas por dia de cada item → faturamento, CMV ponderado e margem por dia (por seção e no total), quanto cobre da meta do dia e o resultado do mês (`ResumoMix`, `ProjecaoMix`)
- [x] Casos 14.1–14.3 em `05-casos-de-teste.md`

## Fase 15 — Importar compra do cupom fiscal (NFC-e) ✅ (concluída em 2026-11-18)
- [x] Ler o link do QR code do cupom (leitor USB, celular ou chave digitada) e validar a chave de acesso (DV módulo 11); a SEFAZ-DF exige captcha, então a pessoa abre o cupom, copia a página e cola (`LeitorCupomNfce` lê o texto: layout do DF e padrão `tabResult`)
- [x] Rateio do desconto/acréscimo da nota pelos itens (`CalculadoraCupom`); fornecedor achado ou criado pelo CNPJ do emitente; chave gravada na compra (não importa duas vezes)
- [x] De-para aprendido por fornecedor + código do produto: embalagem e fator (embalagens por unidade do cupom) ou "não importar"
- [x] Tela **Compras → Importar cupom (QR code)** com revisão dos itens; a compra é registrada como uma digitada (snapshot, recálculo em cascata, aviso de alta)
- [x] Casos 15.1–15.2 em `05-casos-de-teste.md`; manual atualizado
- [x] **Insumo novo pelo cupom** (só o dono): "+" no insumo da revisão, com nome, unidade base e embalagem sugeridos pela descrição e unidade do item (`SugestorInsumoCupom`)
- [x] Conferido com um cupom real da SEFAZ-DF (`tests/fixtures/cupons/cupom-df.html`, CPF zerado)
- [ ] Conferir um Ctrl+A/Ctrl+C real colado do navegador (o teste usa um texto montado a partir da página)

## Fase 16 — Lista de ingredientes ✅ (concluída em 2026-11-28)
- [x] Tela **Lista de ingredientes**: insumos usados pelas fichas ativas (direto e dentro das preparações, em cascata), por categoria, com embalagem de compra e os produtos que usam cada um; sem custos (aberta ao colaborador)
- [x] `App\Domain\Compras\ListaIngredientes` sobre o `ExplosorFicha` (a mesma explosão da baixa pelas vendas); ficha inválida vira aviso
- [x] **Marca na embalagem**: insumo com nome genérico; a marca é da embalagem (mesma embalagem pode existir em marcas diferentes); **marca em uso** = a da última compra (em cinza na lista de insumos e na lista de ingredientes); a ficha continua usando o insumo genérico
- [x] **Cadastro rápido** (só o dono): "+" no insumo da compra, do cupom e da ficha técnica (na ficha, a embalagem é opcional) e "+" na embalagem da compra e do cupom (outra marca ou tamanho), já escolhidos na linha (`CadastroRapido`, `CadastroInsumoService`)

## Fase 17 — Lista de compras com quantidades ✅ (concluída em 2026-12-11)
Evolução da fase 16, a partir dos coeficientes por unidade que o `ExplosorFicha` já calcula (seção 17 de `docs/02`):
- [x] Entrada: média de vendas dos fechamentos dos últimos 28 dias × N dias (padrão 7), para cima, editável por produto; Refazer pela média e Zerar tudo
- [x] Quantidade necessária de cada insumo (Σ produtos × consumo por unidade), somando o mesmo insumo de várias fichas (`App\Domain\Compras\ListaCompras`)
- [x] Descontar o saldo esperado do estoque (desligado por padrão)
- [x] Converter em embalagens de compra, arredondando para cima, com a sobra
- [x] Custo estimado (só o dono), Imprimir e Copiar como texto; o colaborador usa sem custos
- [x] Casos 17.1 e 17.2; manual (insumos e compras, equipe) e "Como usar"

## Fase 18 — Combos ✅ (concluída em 2026-11-29)
- [x] Cadastro de combos (só o dono): produtos com quantidade, preço do combo (opcional) e CMV alvo
- [x] `App\Domain\Custos\CalculadoraCombo` (seção 14 de `02-dominio-e-calculos.md`): custo, preço avulso, desconto, CMV e status, preço sugerido, desconto máximo, margem do combo × margem avulsa, markup; custo incompleto vira aviso
- [x] Card Resumo com a composição do custo por produto; lista com preço, avulso, desconto, custo, CMV, sugerido e margem
- [x] Produto em combo não pode ser excluído
- [ ] Depois: lançar combo vendido no fechamento do dia (contar no CMV geral, na baixa do estoque e no ABC pelos produtos do combo)

## Fase 19 — PDV (venda no balcão)
Módulo **à parte**, que não pode comprometer o que já funciona (seção 15 de `02-dominio-e-calculos.md`):
- só tabelas novas; nenhuma coluna, regra ou cálculo existente muda
- desligado por padrão (`pdv_ativo`); desligado, menu, permissões e Início ficam iguais — a única coisa a mais é **Sistema → Configuração do PDV**, só para o dono, onde ele é ligado
- único contato com o sistema: **fechar o caixa gera o fechamento do dia**, pelos models do fechamento; fechamento já existente só é substituído com confirmação (sobras, horas e observações ficam)
- **outro módulo**: painel Filament próprio em `/pdv` (`PdvPanelProvider`, telas em `app/Filament/Pdv/`), menu no alto; seletor **Gestão | PDV** ao lado da logo nos dois painéis (só com o PDV ligado). O menu da Gestão não ganha telas do PDV; a configuração do PDV fica na Gestão (Sistema)
- feito no branch `pdv`; a suíte inteira e os casos de `05-casos-de-teste.md` verdes em cada commit
- não é fiscal (sem NFC-e), sem integração com maquininha (TEF), sem impressora térmica

### 19a — Caixa e venda ✅ (concluída em 2026-12-03)
- [x] Migrations das tabelas do PDV e chaves `pdv_ativo`, `pdv_meio_dinheiro_id`, `pdv_desconto_max_colaborador`
- [x] Domínio puro `app/Domain/Vendas/`: `CalculadoraVenda` (itens, desconto e rateio, total, pagamentos e troco), `ConferenciaCaixa` (dinheiro esperado e diferença), `ConsolidadorDia` (vendas pagas → dados do fechamento, combo pela composição gravada)
- [x] Tela **PDV** (tablet/celular): grade por categoria, carrinho com quantidade, observação e desconto, combos, cortesia, Receber com vários meios e troco
- [x] Caixa: abrir com fundo, sangria e suprimento, fechar contando o dinheiro (esperado × contado); lista de vendas do caixa com cancelamento
- [x] Fechar caixa → gera ou atualiza o fechamento do dia (com prévia da diferença se já existir)
- [x] Permissões: colaborador vende e opera o caixa; desconto acima do limite e cancelar venda paga só o dono; nada de custo para o colaborador
- [x] Configuração do PDV (ligar, meio dinheiro, limite de desconto); produto e combo com venda não podem ser excluídos
- [x] Testes: casos 19.x; PDV desligado não muda menu nem permissões; fechamento gerado dá os mesmos índices que o digitado
- [x] Manual (capítulo PDV, manual da equipe) e "Como usar"
- **Pronto quando:** casos 19.x passam e a suíte anterior continua verde.

### 19b — Relatório e impressão ✅ (concluída em 2026-12-03)
- [x] **Relatório do PDV** (Gestão → CMV geral; só o dono, só com o PDV ligado): CMV praticado × a preço de tabela, com descontos e cortesias, no total e por produto/combo (`CalculadoraCmvPraticado`, seção 15.7)
- [x] Faturamento médio por dia, por hora, com atendimentos e ticket (`VendasPorHora`, seção 15.8): barras + tabela
- [x] Impressão para impressora térmica de **58 mm** pelo navegador (seção 15.9): comprovante, pedido para o preparo (sem preços; na mesa, só o lançamento) e conta da mesa (dividida em partes iguais, se escolhido)
- [x] Casos 19.15–19.17; manual (Imprimir, Relatório do PDV)

### 19c — Mesas ✅ (concluída em 2026-12-03)
Decisões do dono (2026-12-03): número da mesa variável, conta **por mesa**, **sem taxa de serviço**, **dividir a conta**.
- [x] Mesa sem cadastro fixo: abre-se uma conta digitando o número (qualquer, ex.: 7, 12, "Varanda 2"); só uma conta aberta por número; a mesa "existe" enquanto a conta está aberta
- [x] Tela **Mesas** no PDV: mapa (grade de cartões) das mesas abertas, com tempo desde a abertura, nº de itens e total até agora; botão "Abrir mesa"
- [x] Conta da mesa = venda `aberta` ligada ao número (`vendas.mesa`, nova coluna só na tabela do PDV); tocar na mesa abre a tela de venda com os itens dela e "Lançar na mesa" (grava sem receber); trocar o número (transferir) e juntar duas mesas
- [x] **Dividir a conta**: em partes iguais (N pessoas, centavos no primeiro) ou por itens (escolhe os itens de cada parte); cada parte é recebida com seus meios e troco; a conta fecha quando tudo foi pago
- [x] Regras: caixa não fecha com mesa aberta (já vale); só a venda paga entra no fechamento do dia; desconto e cortesia como no balcão
- [x] Casos 19.10–19.14 (divisão igual e por itens com rateio de desconto, troco, fechamento do dia, troca e junção de mesas); telas Mesas e conta da mesa conferidas no navegador

### 19d — Mapa do salão ✅ (concluída em 2026-12-03)
Decisões do dono (2026-12-03): criar N mesas, mapa em **grade de cartões** (verde livre, vermelho ocupada, amarelo reservada), **reserva só do dia**.
- [x] Cadastro **Mesas do salão** (Gestão → Sistema; só o dono, só com o PDV ligado): criar várias (da mesa X até a Y, até 100), nova mesa com nome livre, área e lugares, ordem arrastando, "aparece no mapa"
- [x] Tabela nova `mesas` (com a reserva do dia); a conta continua ligada pelo número (`vendas.mesa`): mesa avulsa continua funcionando ("Fora do mapa")
- [x] Situação calculada (`MapaSalao`, seção 15.6): ocupada se tem conta aberta, reservada se a reserva é de hoje, senão livre; atraso da reserva
- [x] Mapa no PDV agrupado por área: abrir conta (a reserva acaba), reservar, editar e cancelar a reserva; sugestões de mesas livres em "Trocar de mesa"
- [x] Mesa com conta aberta não muda de número nem é excluída; sem mesas cadastradas a tela fica como na 19c
- [x] Casos 19.18–19.21; manual (Mapa do salão) e "Como usar"

## Fase 20 — Validade e alerta de vencimento ✅ (concluída em 2026-12-06)
Pedido do dono (2026-12-06), depois do primeiro dia com o PDV na cafeteria.
- [x] Validade opcional no item da compra (formulário e importação do cupom); colunas novas em `compra_itens`, nada existente muda
- [x] `CalculadoraValidade` pura (seção 16): quanto resta de cada compra pelo saldo esperado (o mais antigo sai primeiro), situação pelos dias de aviso
- [x] Tela **Estoque → Validades** (dono e colaborador): Já acabou, Descartar (saída avulsa de perda do que resta)
- [x] Avisos: cartão no Início (só quando há aviso), aviso no alto do PDV → Vender, número no menu; prazo em Configuração financeira (padrão 3 dias)
- [x] Caso 20.1; manual (Validades, equipe e dono) e "Como usar"

### 20b — Feito na casa ✅ (concluída em 2026-12-06)
- [x] Prazo (**Validade (dias)**) opcional nas fichas de produto e preparação; aparece nas Receitas
- [x] Tabela `lotes_producao`; **Registrar produção** em Validades (e atalho **Registrar** na Produção do dia) com a validade pelo prazo
- [x] Lista **Feito na casa** (Acabou, Descartado) e os lotes nos mesmos avisos (Início, PDV, menu)
- [x] **Etiqueta** de 58 mm (nome, feito em, validade, quantidade, responsável), sem o rodapé fiscal; só precisa de login
- [x] Caso 20.2; manual (estoque, equipe, fichas, produção do dia)

## Fase 21 — Equipe
Pedido do dono (2026-12-11). Equipe mista (diária, hora e mensal), pagamento mensal. Módulo aditivo: só tabelas novas; o custo da equipe só entra nas metas quando ligado.

### 21a — Ficha do colaborador ✅ (concluída em 2026-12-11)
- [x] Tabelas `colaboradores` (pessoa, com ou sem login) e `colaborador_remuneracoes` (forma, valor, encargos %, vigência)
- [x] Domínio puro em `app/Domain/Equipe/`: remuneração vigente na data, períodos que se cruzam, CPF (dígitos verificadores)
- [x] Tela **Equipe → Colaboradores** (só o dono): ficha, acesso ao sistema (liga a um usuário), remuneração; **Novo valor** encerra a atual na véspera
- [x] Casos 21.1 e 21.2; manual (Pessoas → Colaboradores) e "Como usar"

### 21b — Login mais simples ✅ (concluída em 2026-12-11)
- [x] Entrar com **usuário ou e-mail** no mesmo campo (`users.usuario`, minúsculas; e-mail opcional, mas um dos dois é obrigatório)
- [x] **PIN** (4–6 dígitos, guardado com hash) em Usuários e no Perfil; **Trocar operador** no alto do PDV, só num aparelho já logado, 5 tentativas por minuto na sessão e 10 a cada 15 minutos por operador (sessão nova não dá mais chances), PIN errado no registro de ações
- [x] **Perfil → Minha ficha**: o colaborador vê os próprios dados (só leitura)
- [x] Caso 21.3; manual (pessoas, equipe, PDV)

### 21c — Escala e pagamento ✅ (concluída em 2026-12-11)
- [x] Tabelas `escala_turnos`, `colaborador_lancamentos` e `colaborador_pagamentos`; `CalculadoraPagamento` e `Turnos` puros (seção 7 dos índices)
- [x] Tela **Equipe → Escala**: semana × pessoa, novo turno em vários dias, copiar semana anterior, ponto (trabalhou/faltou/horas reais), **Conferir dia**; custo previsto (só o dono); o colaborador consulta
- [x] Tela **Equipe → Pagamentos** (só o dono): cálculo do mês, extras e descontos, **Fechar e pagar** (trava o mês da pessoa), **Recibo** A4, **Reabrir**
- [x] Casos 21.4 a 21.6; manual (pessoas e equipe) e "Como usar"

### 21d — Custo da equipe nas metas ✅ (concluída em 2026-12-11)
- [x] Chave `equipe_nas_metas` (padrão desligada) em Configuração financeira → Metas
- [x] `CustoEquipe` puro: mensal (proporcional) + encargos; diária e hora pela média das últimas 4 semanas da escala × dias do mês ÷ 7 + encargos (sem histórico, a escala do mês)
- [x] Linhas "Equipe: nome" (categoria Equipe) nos custos fixos dos índices: ponto de equilíbrio, metas, projeção e simulador
- [x] Aviso no Painel do mês de conta fixa de Pessoas (fora o pró-labore) que contaria duas vezes; **Previsto nas metas** ao lado do pago em Pagamentos
- [x] Caso 21.7; manual (pessoas e metas)

## Atualizar preços e custo projetado ✅ (concluída em 2026-12-13)
- [x] Tela **Atualizar preços** (só o dono): todos os insumos ativos por categoria, com o último preço; preço por embalagem + quantidade → uma compra só (cascata, histórico, alerta de alta e estoque como na compra digitada)
- [x] **Custo projetado** para insumo ainda não comprado (`insumos.custo_projetado`): entra nas fichas no lugar do "custo incompleto", com aviso "custo projetado"; a primeira compra substitui
- [x] Filtro de custo na lista de insumos (incompleto, projetado, com compra); casos 22.1–22.2; manual (insumos e compras)

## Comparar maquininhas ✅ (concluída em 2026-12-13)
- [x] Cadastro de maquininhas (empresa, plano, taxas de débito, crédito, parcelado e Pix, mensalidade, máquina diluída, prazo, data da consulta, atual)
- [x] Modalidade em cada meio de pagamento; volume do mês pelos fechamentos (ou pela meta), editável
- [x] Tela **Comparar maquininhas**: custo do mês, taxa efetiva, economia contra a atual, ponto de virada; **Usar estas taxas** nos meios de pagamento
- [x] `ComparadorMaquininhas` puro; casos 23.1–23.2; manual (metas)

## PDV: item avulso e dividir pagamento ✅ (concluída em 2026-12-15)
- [x] **+ Item avulso** no balcão e na mesa: descrição e preço digitados, sem custo; fatura, mas não entra nas vendas por produto; no CMV praticado, numa linha só com aviso
- [x] **Dividir pagamento**: todos os meios com valor vazio, **Resto** põe o que falta (ex.: dinheiro + débito)
- [x] **Corrigir contagem** de caixa fechado (só o dono, justificativa obrigatória, nas observações e no registro de ações)
- [x] **Comandas** separadas para cozinha e barista (campo Preparo no produto), na mesma impressora com corte entre elas, automáticas ao receber e ao lançar na mesa
- [x] Testes em `PdvVendaTest`, `PdvCaixaTest`, `PdvMesasTest`, `PdvRelatorioImpressaoTest` e `ComandasTest`; manual (PDV, fichas, equipe)

## Fase final — Manual de uso ✅ (concluída em 2026-11-13)
- [x] Manual em Markdown em `docs/manual/` (um arquivo por capítulo), mostrado na página **Ajuda** do sistema (`Str::markdown`, sem pacote novo)
- [x] **Manual da equipe** (o único que o colaborador vê) e manual do dono por tarefa: começar e backup, insumos e compras, fichas, CMV geral, metas, contas, dia a dia, estoque, cardápio, alta de custo, pessoas, perguntas comuns, glossário
- [x] Link **Como usar** no alto de cada tela, para a seção certa do perfil (`App\Support\Manual::TELAS`)
- [x] Testes: capítulos por perfil, todo "Como usar" e todo link entre capítulos aponta para uma seção que existe

## Ideias depois
- Publicar num servidor online (guia em `docs/07-uso-local.md`)
- Cardápio público gerado das fichas ativas (não por enquanto)
