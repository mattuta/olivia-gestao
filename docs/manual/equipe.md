Este é o manual de quem trabalha no balcão e na cozinha. Ele cobre tudo o que o perfil **colaborador** faz no sistema. Custos, preços de custo e financeiro ficam com o dono.

## Entrar no sistema

1. No computador da cafeteria, abra `http://127.0.0.1:8000/admin`. No celular, use o endereço que o dono passar, parecido com `http://192.168.0.10:8000/admin`. O celular precisa estar no Wi-Fi da cafeteria.
2. Entre com o seu **usuário** (ou e-mail) e a sua senha. Cada pessoa tem o próprio login: não use o de outra pessoa, porque o sistema registra quem fez cada coisa.
3. Para trocar a senha ou o **PIN do PDV**, clique no seu nome (canto de cima, à direita) e depois em **Perfil**. Lá também fica **Minha ficha**, com os seus dados.

Se o sistema não abrir, veja se o computador da cafeteria está ligado e com a janela do sistema aberta. Se a senha não entrar, fale com o dono: ele pode cadastrar uma nova.

## Início

A tela **Início** mostra o quadro **Hoje**:

- **Meta do dia**: quanto a cafeteria precisa vender hoje.
- **Vendido**: o faturamento do fechamento de hoje ("não lançado" enquanto ninguém lançou).
- **Falta**: quanto ainda falta para a meta. Quando a meta é batida, aparece **Meta batida** e quanto passou.
- **≈ clientes**: quantos atendimentos, em média, fazem a meta.
- **Produzir hoje**: a sugestão de produção (veja abaixo).
- O botão **Lançar fechamento** (ou **Editar fechamento**) leva direto ao fechamento de hoje.

Em dia fechado no calendário (feriado, folga), aparece "Sem meta hoje".

## Fechamento do dia

No fim do expediente, lance o fechamento em **Dia a dia → Fechamentos do dia → Lançar fechamento** (ou pelo botão do Início). Um dia tem um fechamento só.

1. **Data**: hoje já vem preenchido. Você pode lançar hoje ou ontem.
2. **Por meio de pagamento**: um valor para cada meio (Pix, débito, crédito, dinheiro…), pelo relatório da maquininha e pelo caixa.
3. **Faturamento**: é preenchido com a soma dos meios. Só corrija se souber que está diferente.
4. **Atendimentos**: quantas vendas (cupons, clientes atendidos).
5. **Horas aberto**: quantas horas a loja ficou aberta.
6. **Vendas por produto** (opcional): a quantidade vendida de cada produto, se o dono pedir. É isso que mostra o que mais vende.
7. **Produção e sobras** (opcional): para o que foi feito antes de abrir (pão de queijo, bolo…): quanto foi **produzido**, quanto **sobrou** e o **destino** da sobra:
   - **Descartado**: foi para o lixo.
   - **Consumo (funcionário)**: a equipe comeu.
   - **Reaproveitado**: vai ser vendido amanhã.
8. **Observações**: qualquer coisa fora do normal (faltou luz, choveu, evento na rua).

Enquanto você preenche, a linha de resumo mostra a meta do dia, quanto dela foi atingido e se a soma dos meios bate com o faturamento.

Errou? Abra o fechamento e corrija. O colaborador corrige o de **hoje** e o de **ontem**. Os mais antigos só o dono corrige. Excluir um fechamento também é só com o dono.

## Produção do dia

**Dia a dia → Produção do dia** diz quanto produzir de cada item feito antes de abrir. A conta é a média vendida no mesmo dia da semana nas últimas 4 semanas, mais uma margem de segurança, menos a sobra reaproveitável do último fechamento.

- **Produzir**: a quantidade sugerida.
- **Média vendida**: a média das últimas semanas e de quantos dias ela saiu.
- **Reaproveitável**: a sobra de ontem que vai ser vendida hoje.
- As colunas com datas mostram quanto foi vendido em cada um daqueles dias ("—" = sem fechamento).

Troque o **Dia** no alto para ver a sugestão de amanhã. A sugestão só fica boa se as sobras forem lançadas no fechamento.

## Receitas

**Dia a dia → Receitas** tem a ficha de cada produto e de cada preparação: ingredientes, quantidades, observações e modo de preparo.

- Os produtos aparecem agrupados pela categoria; as **preparações** (lotes, como o café coado) aparecem no fim da lista.
- Dentro de um produto, clique no nome de uma preparação para abrir a receita do lote.
- **FC** (fator de correção) ao lado da quantidade quer dizer que já está contada a perda de limpeza. Ex.: FC 1,25 = compre e separe 25% a mais.

Siga a quantidade da ficha: é ela que define o custo e o estoque. Se a receita mudou na prática, avise o dono para corrigir a ficha.

## Lista de ingredientes

**Lista de ingredientes** (no menu) tem todos os insumos que as fichas do cardápio usam, inclusive o que vai dentro das preparações, agrupados por categoria. Para cada um: a embalagem em que se compra e em quais produtos ele entra. Use para conferir o que falta antes de ir às compras.

## Lista de compras

**Lista de compras** (no menu) diz quanto comprar de cada insumo para os próximos dias, já em embalagens ("3 × Pacote de 500 g"), pela média de vendas. Ajuste em **Quanto vai vender** se tiver encomenda ou evento. **Copiar como texto** copia a lista para mandar no WhatsApp; **Imprimir** sai só com a lista.

## Compras

Toda compra que chega é lançada em **Compras → Criar compra**, com a nota ou o cupom na mão.

1. **Data** da compra e **Fornecedor** (se não existir, crie pelo **+** ao lado).
2. Em **Itens**, uma linha por produto comprado:
   - **Insumo**: o que foi comprado.
   - **Embalagem**: como veio (Pacote, Caixa…). A compra é sempre por embalagem: 2 caixas, não "800 unidades".
   - **Qtd. embalagens**: quantas embalagens.
   - **Preço informado**: escolha **Total** (o valor da linha na nota) ou **Por embalagem** (o preço de uma).
   - **Preço**: o valor.
   - **Validade** (opcional): a data impressa na embalagem, para o que estraga (leite, queijo, frios). Com ela, o sistema avisa antes de vencer.
3. Confira a linha de baixo de cada item (quantidade total e custo por unidade) e o **Total da compra**, que deve bater com a nota.

Se a embalagem certa não aparece (outro tamanho ou outra **marca**), ou o insumo não existe, avise o dono: só ele cadastra insumos e embalagens. Não lance com outra embalagem "parecida", porque isso estraga o custo.

**Cupom fiscal com QR code?** Use **Compras → Importar cupom (QR code)**: leia o QR code (com o leitor ou copiando o link do celular) e clique em **Continuar**. Clique em **Abrir cupom no site da SEFAZ**, passe pela verificação "não sou robô" e, com os itens na tela, aperte **Ctrl+A** e **Ctrl+C**. Volte, cole na caixa (**Ctrl+V**), clique em **Ler cupom** e confira os itens. Os itens que já foram importados antes vêm preenchidos. Escolha insumo e embalagem dos outros, desligue **Importar este item** no que não é insumo e clique em **Registrar compra**. Se um insumo do cupom ainda não existe no sistema, ou veio de uma marca que não aparece nas embalagens, avise o dono (o cadastro de insumo e de embalagem, no **+**, é só dele).

## Inventário

A contagem do estoque é feita em **Estoque → Inventários → Novo inventário**, no **fim do dia**, depois das compras e das vendas.

1. **Data da contagem**: a data de hoje.
2. Em **Contagem**, uma linha por insumo e embalagem:
   - Conte pelas embalagens fechadas: "2 Caixas".
   - O que está solto vai numa linha **sem embalagem** (Solta), na unidade do insumo: "37 un", "350 g".
   - Pode ter várias linhas do mesmo insumo: o sistema soma (2 Caixas + 37 un).
   - **Quantidade em branco** = não contado. **0** = contado e não tem nenhum.
3. Salve. Dá para salvar no meio e continuar depois.

Quem **fecha** o inventário é o dono: depois de fechado, ele passa a valer e não muda mais.

## Perdas e consumo interno

O que sai do estoque sem ser vendido é lançado em **Estoque → Entradas e saídas avulsas → Lançar entrada ou saída**:

- **Tipo**: **Saída** (quase sempre) ou **Entrada**.
- **Insumo** e **Quantidade** na unidade do insumo (g, ml ou un). Ex.: 1 litro de leite = 1000 ml.
- **Motivo**: **Perda / vencimento**, **Consumo interno** (café da equipe), **Doação / brinde**, **Correção** ou **Outro**.
- **Observações**: o que aconteceu ("leite azedou", "caiu no chão").

As sobras de produtos prontos (pão de queijo, bolo) não vão aqui: elas são lançadas no fechamento do dia, em **Produção e sobras**.

## Validades

**Estoque → Validades** mostra o que foi comprado com validade e ainda tem, da data mais próxima para a mais distante. O que já venceu ou vence nos próximos dias também aparece no **Início** e num aviso amarelo no alto do **Vender**.

- Usou tudo? Clique em **Já acabou**: sai da lista.
- Venceu e vai para o lixo? Clique em **Descartar**: o sistema lança a perda do que sobrou (não precisa lançar em Perdas).

**Fez um bolo, uma massa, uma calda?** Clique em **Registrar produção** (ou em **Registrar** na Produção do dia): escolha o que foi feito, a quantidade se quiser, e confira a validade (vem pelo prazo da receita). Depois clique em **Imprimir etiqueta** e cole a etiqueta no pote ou na forma. Quando acabar, clique em **Acabou**; se for para o lixo, **Descartado** (e lance a sobra no fechamento do dia, como sempre).

## Vender no PDV

Quando o dono liga o PDV, aparece ao lado da logo o seletor **GESTÃO | PDV** (no celular, no alto do menu ☰). Toque em **PDV**.

1. Se o caixa estiver fechado, vá em **Caixa → Abrir caixa** primeiro (veja abaixo).
2. Em **Vender**, toque nos produtos. Toque de novo para somar; use **−** e **+** no pedido.
3. Toque no nome do item para escrever uma **observação** ("sem açúcar", "para viagem") ou tirar o item.
   - Algo que não está na tela? **+ Item avulso**: escreva o que é e o preço.
4. Toque no meio de pagamento (**Pix**, **Débito**, **Crédito**, **Dinheiro**…). Se o cliente pagar com dois meios (ex.: dinheiro + débito), toque em **Dividir pagamento**, digite o valor do dinheiro e toque em **Resto** no Débito.
5. No **Dinheiro**, preencha **Recebido** com a nota que o cliente deu: o sistema mostra o **troco**.
6. Toque em **Receber**. O aviso mostra o número da venda e o troco, e as **comandas** da cozinha e do barista saem sozinhas na impressora (confirme a impressão se o navegador pedir).

**Trocou de turno?** Toque no nome de quem está vendendo (no alto, ao lado do menu), escolha o seu nome e digite o seu **PIN**. As próximas vendas ficam no seu nome. Não use o PIN de outra pessoa.

Desconto: só até o limite que o dono definiu. Cortesia (item de graça) e desconto maior, só o dono. Errou uma venda já recebida? Chame o dono: só ele cancela.

## Mesas

**PDV → Mesas** mostra as mesas abertas, com o total e há quanto tempo estão abertas. Se o dono cadastrou as mesas do salão, a tela é um mapa: **verde** livre, **vermelho** ocupada, **amarelo** reservada.

1. **Abrir conta** na mesa livre (ou reservada: a reserva acaba). Sem o mapa, ou numa mesa extra, **Abrir mesa** / **Abrir mesa avulsa** e digite o número.
2. Toque na mesa, monte o pedido na grade e toque em **Lançar na mesa**. Repita a cada novo pedido.
3. Na hora de pagar, em **Receber**:
   - **Tudo**: a mesa paga de uma vez.
   - **Partes iguais**: escolha em quantas pessoas dividir e receba uma parte de cada vez.
   - **Por itens**: marque os itens de quem está pagando e receba.
4. Cada parte é recebida como no balcão (meio de pagamento, recebido e troco). Quando tudo for pago, a mesa fica livre de novo.

Ligaram para reservar? Na mesa livre, **Reservar**: nome, horário e observação. A reserva vale só para hoje; **Cancelar reserva** libera a mesa.

Mudaram de mesa? **Trocar de mesa**. Juntaram duas mesas? **Juntar com outra mesa**. O caixa só fecha com todas as mesas pagas.

## Caixa

**PDV → Caixa**:

- **Abrir caixa**: conte o dinheiro que já está na gaveta e informe como **fundo de troco**.
- **Suprimento**: quando colocar dinheiro na gaveta (mais troco). **Sangria**: quando tirar dinheiro (depósito, pagar entrega). Sempre com o motivo.
- **Fechar caixa**, no fim do dia: conte **todo** o dinheiro da gaveta, com o fundo de troco, e digite. O sistema mostra se **confere**, se **sobrou** ou se **faltou**.

Ao fechar o caixa, o fechamento do dia é lançado sozinho com as vendas do PDV. Você só precisa abrir o [fechamento do dia](#fechamento-do-dia) para lançar **Produção e sobras** e as observações.

## Imprimir

Depois de receber, o aviso traz **Comprovante** (para o cliente) e **Pedido** (para quem prepara, sem preços). Na mesa, cada **Lançar na mesa** traz **Imprimir pedido**, e o menu **Mesa → Imprimir conta** imprime a conta (dividida, se estiver em partes iguais). A impressão abre sozinha; é só confirmar.

## Escala

**Equipe → Escala** mostra os seus turnos e os da equipe na semana. ✓ é dia trabalhado, ✗ é falta e sem marca ainda falta conferir. Quem monta e confere a escala é o dono: avise se o horário mudou ou se trocou de turno com alguém.

## O que fica com o dono

Cancelar venda do PDV, dar cortesia ou desconto acima do limite, excluir lançamentos, fechar e reabrir inventário, corrigir fechamentos antigos, e cadastrar insumos, fichas, preços e contas. Tudo o que você faz fica no registro de ações, com o seu nome.
