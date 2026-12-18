# Modelo de dados (proposta — ajustar no plano da fase 1)

> **Decisões da fase 1 (implementadas):**
> - `insumos.nome` é único; `insumos.custo_unitario_atual` **null = custo incompleto** (sem compra válida). As fichas tratam null como R$ 0 + aviso.
> - `embalagens`: único por (`insumo_id`, `nome`); `conteudo_base` null = pendente; só uma `padrao_compra` por insumo (o model desmarca as outras).
> - `compra_itens`: snapshot do conteúdo tirado ao criar o item ou trocar a embalagem; o model calcula `quantidade_total_base` e `custo_unitario_base` ao salvar. O formulário converte preço por embalagem → `preco_total`.
> - "Última compra" = maior `compras.data`, desempate pelo maior `compras.id`; vários itens do mesmo insumo na mesma compra são somados (Σ preço ÷ Σ quantidade base).
> - **Fase 2:** `preparacoes.custo_unitario_base` é `decimal(20,10)` (exceção à regra das 6 casas): o custo por ml de um lote (0,0032985) precisa de mais casas. Nos cálculos, a linha que usa preparação é `qtd_bruta × custo_lote ÷ rendimento_base`, dividindo por último e arredondando a 6 casas — assim 100 ml de café coado = 0,329850 (caso 3.1). Também há `preparacoes.custo_incompleto` (cache).
> - `componentes.dono_type`/`item_type` usam os aliases do morph map (`insumo`, `preparacao`; `produto` na fase 3). Sem FK: a exclusão é bloqueada pelo model quando o item está em uso.
> - **Fase 3:** `produtos` ganhou `status_cmv` (cache: `ok` | `acima_do_alvo` | `sem_preco`, calculado com o CMV sem arredondar) e `custo_incompleto` (cache). `categoria` é texto livre (com sugestões), sem tabela própria. `cmv_percentual` fica null quando não há preço de venda. A margem de contribuição não é cacheada (depende da taxa de venda global).
> - **Fase 4:** `periodos_venda` ganhou `observacoes`; `vendas_periodo` é único por (`periodo_venda_id`, `produto_id`) e `produto_id` é `restrictOnDelete`. Nada é cacheado: o CMV geral é recalculado com o custo/preço vigentes a cada consulta (MVP).
> - **Fase 5:** o domínio dos índices fica em `app/Domain/Indices/` (separado de `Custos`). `contas_fixas.recorrencia` = `mensal` | `anual` | `eventual`; uma conta vigente em qualquer dia do mês entra com o valor cheio (sem pró-rata); valor que muda = nova linha com nova vigência. `contas_fixas` ganhou `observacoes`; `equipamentos` ganhou `observacoes` e não tem `ativo` (desmarque `entra_no_pe`); a depreciação só conta do mês da aquisição até o fim da vida útil. `meios_pagamento` ganhou `ativo`. `calendario_excecoes.data` é única. Chaves novas em `configuracoes`: `data_abertura`, `dias_funcionamento` (JSON, 0 = domingo), `pesos_dia` (JSON objeto), `lucro_desejado_mensal`, `perdas_percentual`, `outros_variaveis_percentual`, `cmv_padrao`, `cmv_periodo_venda_id` (usa o CMV geral do período), `ticket_medio_estimado`, `investimento_inicial`. Nada de índice é cacheado.
> - **Fase 6:** `producao_sobras` pertence ao fechamento (`fechamento_diario_id` no lugar de `data`) e guarda `custo_unitario` (cópia do custo do produto no dia). `fechamento_pagamentos` e `fechamento_vendas` são únicos por (fechamento, meio/produto). `periodos_venda` ganhou `automatico` (período do mês mantido pelos fechamentos; somente leitura). Perda real = só sobras com destino `descarte`.
> - **Fase 7:** `produtos.producao_antecipada` (bool) marca o que entra na sugestão de produção; chave `margem_seguranca_producao` (padrão 0.10). Nada novo é cacheado: ABC, matriz, sugestão e comparativo são calculados a cada consulta.
> - **Fase 8:** o domínio fica em `app/Domain/Estoque/`. O saldo **não é guardado**: é calculado de `compra_itens` (entradas com valor), `movimentos_estoque` (só entradas/saídas **avulsas**: `tipo` = `entrada` | `saida`, `motivo` = `perda` | `consumo_interno` | `doacao` | `correcao` | `outro`, quantidade na unidade base) e dos itens de `inventarios` **fechados** (a contagem redefine o saldo). Assim, editar ou lançar compra retroativa nunca deixa saldo velho. `inventarios`: `data` única, `status` = `aberto` | `fechado`, `fechado_em`. `inventario_itens`: uma linha por embalagem contada (`embalagem_id` null = quantidade solta na unidade base), com `conteudo_base_snapshot`, `quantidade_base` e `custo_unitario_base` (custo do insumo na data, gravado ao fechar; null = sem custo). Inventário fechado não pode ser alterado nem excluído (reabrir antes). Insumo com movimento/inventário e embalagem usada em inventário não podem ser excluídos. A **baixa pelas vendas** também não é guardada: sai dos fechamentos (`fechamento_vendas` + `producao_sobras`) explodidos pelas fichas vigentes a cada consulta.
> - **Fase 9:** nada novo é gravado: o histórico de custo sai de `compra_itens` a cada consulta. Chave nova `alerta_alta_insumo` (fração, padrão 0.10; 0 desliga).
> - **Fase 10:** rascunho único do cardápio: `cardapio_secoes` (nome, ordem) e `cardapio_itens` (`cardapio_secao_id` cascade, `produto_id` único e cascade — produto excluído sai do rascunho, `preco_planejado` decimal(12,2) null = mantém o atual, ordem). Nada é calculado e guardado: a prévia usa o custo vigente das fichas.
> - **Fase 11:** `contas_fixas` ganhou `dia_vencimento`, `mes_vencimento` (só anual), `dia_desconto` e `valor_com_desconto` (todos opcionais). Tabela `pagamentos_contas` (`conta_fixa_id` restrict, `competencia` "Y-m", `data`, `valor`, `observacoes`; única por conta e competência). A agenda (vencimentos, situação, totais) não é guardada.
> - **Fase 12:** sem tabelas novas. Backups são arquivos (`config('olivia.backups')`, padrão `storage/app/backups`), cópias do SQLite com `VACUUM INTO`.
> - **Fase 13:** `users` ganhou `perfil` (`dono` | `colaborador`, padrão `dono` para os já existentes) e `ativo`. Tabela `registros_atividade` (`user_id` null = Sistema, `acao` = `criou` | `alterou` | `excluiu` | `entrou` | `saiu` | `falha_login` | `acao`, `modelo` + `modelo_id` = nome curto da classe e id, `descricao`, `alteracoes` JSON `{campo: [antes, depois]}`, `ip`, `created_at`); só inserção.
> - **Fase 14:** `cardapio_itens.produto_id` passou a ser opcional; item sem produto é uma **ideia** (`nome_ideia`, `custo_estimado` decimal(14,6) null = a definir). `quantidade_dia` decimal(12,3) (mix estimado, null = fora do mix). O mix e a projeção não são guardados.
> - **Fase 15:** `fornecedores.cnpj` (14 dígitos, único, opcional) e `compras.chave_acesso` (44 dígitos, única, opcional: cupom importado). Tabela `cupom_mapeamentos` (`cnpj` + `codigo` únicos, `descricao`, `embalagem_id` cascade, `fator` decimal(14,6), `ignorar`): o de-para aprendido na importação do cupom. O domínio fica em `app/Domain/Compras/`; a ponte em `App\Services\ImportacaoCupomService`.
> - **Fase 16:** a marca saiu de `insumos` e foi para `embalagens.marca` (nullable; a migration copiou a marca do insumo para as embalagens dele). O insumo é genérico ("Chocolate em pó"); embalagens únicas por (`insumo_id`, `nome`, `marca`). **Marca em uso** = marca da embalagem da última compra (mesma ordem do custo: data, id da compra, id do item), senão a da embalagem padrão (`CustoInsumoService::marcasEmUso`); não é guardada.
> - **Fase 18:** `combos` (`nome` único, `preco_venda` decimal(12,2) padrão 0 = sem preço, `cmv_alvo` fração, `ativo`, `observacoes`) e `combo_itens` (`combo_id` cascade, `produto_id` restrict, `quantidade` decimal(12,3), `ordem`; único por combo e produto). Nada é cacheado: o combo é calculado (`CalculadoraCombo`) com os caches de custo dos produtos.
> - **Fase 19 (PDV, proposta):** só tabelas novas, nenhuma coluna existente alterada; ligado por `pdv_ativo` em `configuracoes` (padrão desligado). Domínio em `app/Domain/Vendas/`. `caixas` guarda o vínculo com o fechamento gerado (`fechamento_diario_id`); `fechamentos_diarios` não muda. Chaves novas: `pdv_ativo`, `pdv_meio_dinheiro_id`, `pdv_desconto_max_colaborador` (0.10). Produto e combo com venda no PDV não podem ser excluídos (restrict, como nos fechamentos). O PDV é um painel Filament próprio (`/pdv`, `PdvPanelProvider`).
> - **Fase 19c (mesas):** `vendas.mesa` (string 30, null = balcão) e `venda_itens.pago_em` (item pago na divisão por itens). A mesa não tem tabela: existe enquanto há venda `aberta` com aquele número. Pagamentos parciais ficam em `venda_pagamentos` da venda aberta; ela vira `paga` quando a soma bate com o total.
> - **Comandas:** `produtos.setor_preparo` (`cozinha` | `barista` | `nenhum`, padrão `cozinha`). As comandas não são guardadas: saem dos itens da venda a cada impressão (`App\Domain\Vendas\Comandas`).
> - **Item avulso do PDV:** `venda_itens.descricao` (string 60, nullable). Item sem `produto_id` e sem `combo_id` é avulso: o nome é a descrição, o preço fica em `preco_unitario`, `custo_unitario` null.
> - **Fase 19d (mapa do salão):** tabela `mesas` (`numero` único, sem diferenciar maiúsculas pelo model; `area`, `lugares`, `ordem`, `ativo`; reserva do dia em `reserva_nome`, `reserva_em`, `reserva_obs`). Sem FK com `vendas`: a conta continua ligada pelo número, e conta em número fora do cadastro aparece "fora do mapa". A situação (livre/ocupada/reservada) não é guardada. Reserva de outro dia é ignorada (vale só no dia); abrir a conta apaga a reserva.
> - **Fase 20 (validade):** `compra_itens` ganhou `validade` (date, null = sem validade) e `validade_encerrada_em` (datetime: "Já acabou" ou descartado). Chave nova `validade_dias_aviso` (padrão 3). Quanto resta de cada lote não é guardado: sai do saldo esperado a cada consulta (seção 16).
> - **Fase 20b (feito na casa):** `produtos.validade_dias` e `preparacoes.validade_dias` (opcionais). Tabela `lotes_producao` (`item_type`/`item_id` morph `produto` | `preparacao` sem FK, cópia do `nome`, `quantidade` e `unidade` opcionais, `feito_em`, `validade`, `observacao`, `user_id` nullOnDelete, `encerrado_em` + `descartado`).
> - **Sinal Cardápio:** `produtos.no_cardapio` (bool, padrão false): só marca o que está no cardápio (livro verde na lista de produtos). Não entra em cálculo nem muda o PDV; a cópia de **Duplicar** nasce sem o sinal. `produtos.eh_porcao` (bool, padrão false = unidade): no Cardápio da loja, as unidades vêm antes das porções em cada categoria. `produtos.subcategoria` (texto livre, opcional): no Cardápio da loja a categoria com subcategorias ganha um subtítulo por subcategoria (os sem subcategoria vêm primeiro, sem subtítulo) no lugar de Unidades/Porções.
> - **Livreto de cafés:** só tabelas novas e só texto (nada entra em cálculo). `metodos_preparo` (`nome` único, `subtitulo`, `descricao` = como é feito, `historia`, características curtas `moagem`, `proporcao`, `tempo`, `temperatura`, `perfil`; `foto` = caminho no disco `fotos` (`public/uploads`, sem storage:link; o arquivo antigo é apagado ao trocar ou excluir); `ordem`, `ativo`). `cafes_especiais` (`mes` "Y-m", `nome`, `produtor`, `regiao`, `variedade`, `processo`, `altitude`, `torra`, `notas`, `pontuacao` decimal(4,1), `descricao`, `ordem`). `cafe_experiencias` (`cafe_especial_id` cascade, `metodo_preparo_id` restrict, `produto_id` nullOnDelete = só o preço do livreto; único por café e método).
> - **Fase 17 (lista de compras):** sem tabelas novas; a lista é calculada a cada consulta (`ListaComprasService`) com as fichas vigentes, os fechamentos e o saldo esperado.
> - **Fase 21a (equipe):** só tabelas novas. `colaboradores` (`nome`, `apelido`, `funcao`, `telefone`, `cpf` só dígitos, único e opcional, `chave_pix`, `contato_emergencia`, `admissao`, `desligamento`, `user_id` único e nullOnDelete = login opcional, `observacoes`, `ativo`) e `colaborador_remuneracoes` (`colaborador_id` cascade, `forma` = `diaria` | `hora` | `mensal`, `valor` decimal(12,2), `encargos_percentual` fração decimal(6,4) padrão 0, `vigencia_inicio`, `vigencia_fim` null = sem fim). Os períodos de um colaborador não se cruzam (validado no formulário pelo domínio `Remuneracoes`). Novo valor = linha nova; a anterior termina na véspera.
> - **Fase 21b (login simples):** `users` ganhou `usuario` (string 30, único, minúsculas; null = entra só pelo e-mail) e `pin` (hash; null = sem troca de operador); `email` passou a aceitar null (um dos dois é obrigatório no formulário). O login identifica pelo `@`: com ele é e-mail, sem ele é usuário.
> - **Fase 21c (escala e pagamento):** só tabelas novas. `escala_turnos` (`colaborador_id` restrict, `data`, `inicio`/`fim` "H:i", `intervalo_minutos`, `horas` decimal(5,2) calculada ao salvar, `presenca` = `trabalhou` | `faltou` | null = a conferir, `horas_reais` null = as da escala, `observacao`). `colaborador_lancamentos` (`colaborador_id` restrict, `data`, `tipo` = `extra` | `desconto`, `descricao`, `valor`). `colaborador_pagamentos` (`colaborador_id` restrict, `competencia` "Y-m", único por pessoa e competência; `data_pagamento`, `meio` texto livre, `base`, `extras`, `descontos`, `total`, `detalhes` JSON = cópia das linhas e lançamentos, `user_id`). Mês com pagamento trava os turnos e lançamentos da pessoa (`TravaMesPago`); colaborador com histórico não é excluído.
> - **Fase 21d:** sem tabelas novas. Chave `equipe_nas_metas` ("1" liga; padrão "0"). O custo previsto da equipe não é guardado: sai da remuneração e da escala a cada consulta e entra como `LinhaCustoFixo` com origem `equipe`.
> - **Atualizar preços / custo projetado:** `insumos` ganhou `custo_projetado` (decimal 14,6, por unidade base), `preco_projetado` (decimal 12,2, por embalagem) e `embalagem_projetada_id` (sem FK; só para mostrar). Null = sem projeção. A projeção só vale enquanto o insumo não tem compra até a data (`CustoInsumoService::custoNaData`); a tela grava as compras como compras comuns.
> - **Comparar maquininhas:** tabela `maquininhas` (`nome` = empresa, `plano`, `taxa_debito`, `taxa_credito`, `taxa_parcelado`, `taxa_pix` frações decimal(6,4), `mensalidade`, `preco_maquina` decimal(12,2), `meses_diluir`, `prazo_recebimento` texto, `consultado_em`, `atual` (só uma; o model desmarca as outras), `ativo` = entra na comparação, `observacoes`). `meios_pagamento.modalidade` = `debito` | `credito` | `parcelado` | `pix` | `fora` (a migration adivinhou pelo nome; meio novo sem modalidade também). A comparação não é guardada.
> - `configuracoes` tem padrões em `Configuracao::PADROES` (`politica_custo = ultima_compra`, `taxas_venda_percentual = 0`, `cmv_alvo_padrao = 0.30`).

## categorias_insumo
- id, nome (Ingrediente, Embalagem, Descartável, Limpeza…)

## insumos
- id, nome (genérico, sem marca), categoria_insumo_id
- unidade_base (`g` | `ml` | `un`)
- densidade (decimal nullable — g/ml, fase futura)
- custo_unitario_atual (decimal 14,6, cache — recalculável)
- ativo (bool), observacoes
- timestamps

## fornecedores (simples, opcional no MVP)
- id, nome, contato

## compras
- id, data, fornecedor_id (nullable), observacoes, timestamps

## embalagens (apresentações de compra de um insumo)
- id, insumo_id
- nome ("Sachê", "Pacote", "Caixa", "Fardo", "Milheiro"), marca (nullable — a marca é de como se compra)
- quantidade_contida (decimal 12,3, nullable enquanto pendente)
- unidade_contida (`g`,`kg`,`ml`,`l`,`un`) — nullable; usado quando contém unidade base
- embalagem_filha_id (nullable, FK embalagens do **mesmo** insumo) — usado quando contém outra embalagem
- conteudo_base (decimal 14,3, cache recalculável)
- padrao_compra (bool — pré-selecionada no formulário de compra)
- ativo, timestamps
- Restrição: exatamente um de `unidade_contida` / `embalagem_filha_id` preenchido.

## compra_itens
- id, compra_id, insumo_id, embalagem_id
- qtd_embalagens (decimal 12,3)
- conteudo_base_snapshot (decimal 14,3 — cópia do conteúdo da embalagem no momento da compra)
- quantidade_total_base (decimal 14,3)
- preco_total (decimal 12,2)
- custo_unitario_base (decimal 14,6, calculado ao salvar)

## preparacoes
- id, nome, descricao, modo_preparo (text)
- rendimento_qtd (decimal 12,3), rendimento_unidade
- custo_lote (cache), custo_unitario_base (cache)
- ativo, timestamps

## produtos (fichas de venda)
- id, nome, categoria (Bebidas quentes, Salgados, Doces…)
- porcao_descricao (ex.: "100 ml", "1 fatia")
- rendimento (decimal, padrão 1)
- preco_venda (decimal 12,2), cmv_alvo (decimal 6,4)
- custo_unitario (cache), cmv_percentual (cache)
- modo_preparo / montagem (text), foto (nullable)
- ativo, timestamps

## componentes (polimórfica: dono = preparacao | produto; item = insumo | preparacao)
- id
- dono_type, dono_id
- item_type, item_id
- quantidade (decimal 12,3), unidade
- fator_correcao (decimal 6,3, padrão 1)
- ordem (int), observacao

## custos_adicionais (por produto)
- id, produto_id, descricao ("água + energia"), valor (decimal 12,4), entra_no_cmv (bool, padrão true)

## periodos_venda / vendas_periodo (CMV geral teórico)
- periodos_venda: id, nome, data_inicio, data_fim
- vendas_periodo: id, periodo_venda_id, produto_id, quantidade

## configuracoes (chave/valor)
- politica_custo (`ultima_compra` | `media_ponderada`)
- taxas_venda_percentual
- cmv_alvo_padrao (ex.: 0.30)

## Índices (fase 5)
- contas_fixas: id, nome, categoria, valor, recorrencia (`mensal`|`anual`|`eventual`), vigencia_inicio, vigencia_fim (nullable), ativo
- equipamentos: id, nome, valor_compra, data_aquisicao, vida_util_meses, entra_no_pe (bool)
- meios_pagamento: id, nome, taxa_percentual, participacao_estimada (Σ = 1)
- calendario_excecoes: id, data, aberto (bool), motivo
- configuracoes (novas chaves): data_abertura, dias_funcionamento (json ex. [2,3,4,5,6,0]), pesos_dia (json), lucro_desejado_mensal, perdas_percentual, cmv_padrao, ticket_medio_estimado, investimento_inicial

## Fechamento diário (fase 6)
- fechamentos_diarios: id, data (unique), faturamento_total, num_vendas, horas_abertas, observacoes
- fechamento_pagamentos: id, fechamento_id, meio_pagamento_id, valor
- fechamento_vendas: id, fechamento_id, produto_id, quantidade (opcional)
- producao_sobras: id, data, produto_id, produzido, sobra, destino (`descarte`|`consumo`|`reaproveitado`)

## Estoque (fase 8)
- movimentos_estoque: id, insumo_id, data, tipo (`entrada`|`saida`), quantidade (unidade base), motivo, observacoes — só avulsos
- inventarios: id, data (unique), status (`aberto`|`fechado`), fechado_em, observacoes
- inventario_itens: id, inventario_id, insumo_id, embalagem_id (nullable), quantidade, conteudo_base_snapshot, quantidade_base, custo_unitario_base (gravado ao fechar)

## PDV (fase 19)
- caixas: id, aberto_em, fechado_em (null = aberto; um aberto por vez), user_abertura_id, user_fechamento_id, fundo_troco (12,2), dinheiro_contado (12,2, null até fechar), fechamento_diario_id (nullable, nullOnDelete), observacoes, timestamps
- caixa_movimentos: id, caixa_id (cascade), tipo (`sangria`|`suprimento`), valor (12,2), motivo, user_id, timestamps
- vendas: id, caixa_id (restrict), numero (sequencial do dia), mesa (19c; null = balcão), status (`aberta`|`paga`|`cancelada`; `aberta` = conta de mesa), subtotal, desconto, total (12,2), motivo_cancelamento, cancelada_por_id, user_id, pago_em, timestamps
- venda_itens: id, venda_id (cascade), produto_id | combo_id (restrict; no máximo um; nenhum = item avulso), descricao (60, só avulso), quantidade (12,3), preco_unitario (12,2, cópia), desconto (12,2, do item), desconto_rateado (12,2), valor (12,2), custo_unitario (14,6, cópia; null = custo incompleto), composicao (JSON, só combo: `[{produto_id, quantidade}]`), observacao, ordem, pago_em (19c)
- venda_pagamentos: id, venda_id (cascade), meio_pagamento_id (restrict), valor (12,2), valor_recebido (12,2, nullable; só dinheiro)
- mesas (19d): id, numero (30, único), area (40, nullable), lugares (nullable), ordem, ativo, reserva_nome (60), reserva_em (datetime), reserva_obs, timestamps
