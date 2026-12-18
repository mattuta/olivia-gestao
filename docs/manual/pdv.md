O PDV é a venda no balcão: a tela de venda, o caixa e o troco. É **controle interno**, não emite nota fiscal. Ao fechar o caixa, o PDV lança sozinho o [fechamento do dia](?capitulo=dia-a-dia#fechamento-do-dia), e daí em diante metas, CMV geral e estoque funcionam como sempre. A equipe tem o passo a passo no [Manual da equipe](?capitulo=equipe#vender-no-pdv).

## Ligar o PDV

**Sistema → Configuração do PDV** (só o dono):

- **Usar o PDV**: desligado, o PDV não aparece para ninguém e o sistema fica como antes. Vendas já feitas continuam guardadas.
- **Meio de pagamento que é o dinheiro**: obrigatório para ligar. Só ele aceita troco e entra na conta da gaveta. Cadastre os meios antes em [Meios de pagamento](?capitulo=metas#meios-de-pagamento).
- **Desconto máximo do colaborador**: sobre o valor da venda, cortesia incluída (padrão 10%). Acima disso, só o dono dá.

## Gestão e PDV

Com o PDV ligado, aparece ao lado da logo o seletor **GESTÃO | PDV**: um toque troca de módulo. O PDV tem menu próprio no alto (**Vender**, **Mesas** e **Caixa**), e o menu da Gestão não muda. No celular, o seletor fica no alto do menu (botão ☰).

O endereço do PDV é o mesmo do sistema trocando `/admin` por `/pdv` (ex.: `http://192.168.0.10:8000/pdv`). Vale deixar o tablet do balcão já nele.

## Trocar operador

No alto do PDV, ao lado do menu do usuário, aparece o nome de quem está vendendo. Toque nele, escolha quem vai vender e digite o **PIN** dessa pessoa: o sistema troca o login ali mesmo, sem sair, e volta para **Vender**. As vendas, sangrias e o fechamento do caixa ficam no nome de quem está logado.

- Só aparece com o PDV ligado e com pelo menos outra pessoa **ativa com PIN** (o PIN é cadastrado em [Usuários](?capitulo=pessoas#usuarios) ou pela própria pessoa em **Perfil**).
- Só funciona num aparelho onde alguém já entrou com senha: o PIN sozinho não abre o sistema.
- Depois de **5 PINs errados**, espera 1 minuto. Cada PIN errado fica no [registro de ações](?capitulo=pessoas#registro-de-acoes).
- Troque com o pedido vazio: o pedido que estava sendo montado na tela se perde.

## Caixa

**PDV → Caixa**. Um caixa aberto por vez; vários aparelhos vendem nele.

- **Abrir caixa**: informe o **fundo de troco** (o dinheiro que já está na gaveta). Vem sugerido o mesmo do último caixa.
- **Suprimento**: dinheiro que entra na gaveta fora das vendas (mais troco). **Sangria**: dinheiro que sai (depósito, pagar um fornecedor). Os dois pedem o motivo e ficam com o nome de quem lançou.
- O quadro mostra as vendas, o total, quanto entrou em dinheiro e o **esperado na gaveta** = fundo + dinheiro das vendas (já sem o troco) + suprimentos − sangrias.
- **Fechar caixa**: conte o dinheiro da gaveta (com o fundo de troco). Enquanto você digita, aparece o esperado e a diferença: **confere**, **sobra** ou **falta**. Não fecha com venda em aberto.
- **Corrigir contagem** (só o dono): errou o valor contado ao fechar? Em **Caixas anteriores**, toque em **Corrigir contagem** no caixa, digite o valor certo e a **justificativa** (obrigatória). Muda só a conferência da gaveta: as vendas e o fechamento do dia ficam como estão. A correção aparece embaixo do caixa (valor antigo, novo, quando, quem e por quê) e fica no [registro de ações](?capitulo=pessoas#registro-de-acoes).
- **Caixas anteriores**: esperado, contado e diferença dos últimos caixas.

## Vender

**PDV → Vender** (só com o caixa aberto):

1. Toque nos produtos para montar o pedido. Os produtos ativos com preço aparecem por categoria; os **combos** ativos com preço, em creme. Dá para buscar pelo nome. Toque várias vezes para somar: nenhum toque se perde.
2. **+ Item avulso** (ao lado das categorias): para vender algo sem ficha (água da geladeira, uma encomenda, vela de aniversário). Digite a **descrição** e o **preço** e toque em **Adicionar**. Ele entra no pedido marcado "Avulso" e funciona como os outros itens (quantidade, desconto, cortesia), mas não tem custo nem baixa o estoque.
3. No pedido, use **−** e **+** para a quantidade. Toque no nome do item para a **observação** ("sem açúcar"), o **desconto** em R$, a **cortesia** ou **remover**.
4. **Desconto na venda**, em R$ ou %: é dividido entre os itens na proporção de cada um.
5. Toque no meio de pagamento: ele recebe o que falta pagar. No dinheiro, preencha **Recebido** e o sistema mostra o **troco**.
6. **Dividir pagamento** (dinheiro + débito, Pix + cartão…): abre todos os meios com o valor vazio. Digite quanto vai em cada um; o aviso mostra quanto **falta**. **Resto** põe o que falta naquele meio (ex.: digite 20,00 no Dinheiro e toque em Resto no Débito). **Um meio só** volta ao normal. Mudar o pedido desfaz a divisão.
7. **Receber** fica liberado quando o pago bate com o total. O aviso mostra o número da venda e o troco.

O preço é sempre o da ficha do produto (ou do combo) na hora da venda; só o item avulso tem o preço digitado. A venda guarda uma cópia do preço e do custo daquele momento. No combo, guarda também os produtos que ele tinha.

O **item avulso** entra no faturamento e nos pagamentos do fechamento do dia, mas não nas vendas por produto (não tem ficha). No [relatório do PDV](#relatorio-do-pdv), os avulsos ficam juntos na linha **Itens avulsos (sem ficha)**, sem custo e com o aviso. Se algo é vendido sempre, cadastre a ficha.

No celular, a barra amarela no pé da tela mostra o total e leva até o pedido.

## Mesas

**PDV → Mesas** mostra as contas de mesa abertas: número, total até agora, quantos itens, há quanto tempo está aberta e, se já pagou uma parte, quanto falta.

- **Abrir mesa**: digite o número (qualquer um: 7, 12, "Varanda 2"). Não dá para abrir duas contas no mesmo número. Com o mapa do salão (abaixo), toque em **Abrir conta** na mesa; o botão de digitar vira **Abrir mesa avulsa**, para uma mesa extra fora do cadastro.
- Toque na mesa para abrir a conta. Monte o pedido na grade, como no balcão, e toque em **Lançar na mesa**. Dá para lançar quantas vezes precisar. O preço e o custo são os da hora do lançamento.
- **Na mesa** lista o que já foi lançado; **✕** tira um item que ainda não foi pago.
- **Desconto na conta** (R$ ou %), só antes do primeiro pagamento. Fica dividido entre os itens, como no balcão.
- **Trocar de mesa** muda o número (a mesa nova precisa estar livre; as mesas livres do mapa aparecem como sugestão). **Juntar com outra mesa** leva os itens e o que já foi pago para a outra conta.
- **Cancelar conta** é só do dono.

Não há taxa de serviço.

## Mapa do salão

Cadastre as mesas em **Gestão → Sistema → Mesas do salão** (só o dono, com o PDV ligado) e a tela **Mesas** do PDV vira o mapa do salão:

- **Criar várias mesas**: "da mesa 1 até a 12" cria as doze de uma vez (até 100 por vez; números que já existem ficam como estão). Dá para dar uma **área** (Salão, Varanda) e os **lugares**.
- **Nova mesa** cria uma com nome livre ("Varanda 2", "Balcão alto"). Arraste as linhas para mudar a ordem no mapa. Desmarque **Aparece no mapa** para tirar uma mesa sem excluir.
- Mesa com a conta aberta não muda de número nem pode ser excluída.

No mapa, as mesas ficam agrupadas por área, na ordem do cadastro, cada uma com a cor e a palavra:

- **Verde, Livre**: **Abrir conta** ou **Reservar**.
- **Vermelho, Ocupada**: total, itens, tempo aberta e quanto falta. Toque para entrar na conta.
- **Amarelo, Reservada**: nome e horário da reserva (e "atrasada" depois do horário). **Abrir conta** (a reserva acaba), **Editar** ou **Cancelar reserva**.

A reserva é **só do dia**: nome, horário e uma observação. No dia seguinte a mesa volta a ficar livre sozinha. O colaborador também reserva. Uma conta aberta num número fora do cadastro aparece em **Fora do mapa**.

## Dividir a conta

Em **Receber**, escolha como a próxima parte é paga:

- **Tudo**: o que falta, de uma vez.
- **Partes iguais**: escolha em quantas pessoas dividir o que falta. Os centavos que sobram vão para a primeira parte (R$ 17,50 por 3 = 5,84 + 5,83 + 5,83). A cada parte recebida, uma pessoa a menos.
- **Por itens**: marque os itens de quem está pagando. Eles ficam como **pago** e não podem ser pagos de novo nem tirados da conta.

Cada parte é recebida com os seus meios e troco, como uma venda de balcão, e o dinheiro já conta na gaveta. Dá para misturar: uma pessoa paga os itens dela e o resto divide em partes iguais. A conta fecha sozinha quando tudo foi pago e volta para o mapa.

No fechamento do dia, cada mesa conta como **um** atendimento, com o total da conta.

O caixa não fecha com mesa aberta: receba ou cancele antes.

## Desconto e cortesia

- **Cortesia** é o item com 100% de desconto: sai do estoque (conta como vendido), mas não fatura e não conta como atendimento.
- O colaborador dá desconto até o limite da configuração (cortesia é 100%, então só o dono). Acima disso, a tela avisa "só o dono pode dar" e não recebe.

## Cancelar uma venda

Em **PDV → Caixa → Vendas deste caixa**, **Cancelar** (só o dono, com motivo). A venda cancelada sai do caixa, do dinheiro esperado e do fechamento do dia, e fica no [registro de ações](?capitulo=pessoas#registro-de-acoes). Depois de fechado o caixa, não dá mais para cancelar: corrija pelo fechamento do dia.

## O fechamento do dia pelo PDV

Ao fechar o caixa, o PDV soma as vendas pagas dos caixas fechados daquele dia (o dia do caixa é o da **abertura**):

- **pagamentos por meio**, **faturamento** e **atendimentos** (vendas pagas com valor; cortesia não conta);
- **vendas por produto**, com cada combo aberto nos produtos dele (alimentam o mix do mês, a engenharia de cardápio, a sugestão de produção e a baixa do estoque);
- **horas aberto** = tempo dos caixas do dia, num fechamento novo.

Casos:

- **Sem fechamento no dia**: é criado.
- **Segundo caixa no mesmo dia**: se o fechamento foi lançado pelo PDV e ninguém mexeu, é atualizado direto.
- **Já havia fechamento digitado** (ou alguém corrigiu à mão): nada é trocado sozinho. O Caixa mostra **Fechamento de dd/mm a decidir**, com a diferença **no fechamento × no PDV**. **Atualizar com o PDV** troca pagamentos, vendas por produto, faturamento e atendimentos; **Manter o fechamento atual** deixa como está.
- **Sobras, horas abertas e observações** do fechamento nunca são trocadas pelo PDV. Lance as sobras no fechamento como sempre.

O fechamento continua editável como qualquer outro.

## Imprimir (58 mm)

O PDV imprime pelo navegador numa impressora térmica de 58 mm. Nada é instalado no sistema: basta a impressora instalada no computador ou no tablet, como impressora padrão. Os impressos dizem **"não é documento fiscal"**.

- **Comprovante**: itens, descontos, total, pagamentos e troco. Botão **Comprovante** no aviso depois de receber (balcão) ou de fechar a mesa, e **Imprimir** em cada venda de **PDV → Caixa**.
- **Comandas** para quem prepara, uma para a **COZINHA** e outra para o **BARISTA**, uma embaixo da outra (a impressora corta entre elas): itens, observações e "BALCÃO" ou "MESA 7" em destaque, **sem preços**. Saem **sozinhas** ao **Receber** no balcão e a cada **Lançar** na mesa (só o que acabou de ser lançado).
  - Cada produto vai para o setor do campo **Preparo** da ficha (Cozinha, Barista ou Nenhum). Combo é aberto: no "café com pão de queijo", o pão vai para a cozinha e o café para o barista.
  - Não vão para comanda: produto com Preparo **Nenhum** (sai pronto, como água fechada) e **item avulso**. Setor sem itens não imprime; pedido sem nada para preparar não abre a impressão.
  - Para imprimir de novo: **Comandas de novo** no aviso do balcão, **Imprimir comandas de novo** no aviso da mesa.
- **Conta da mesa**: **Mesa → Imprimir conta** mostra os itens, o total, o que já foi pago e o que falta. Com **Partes iguais** escolhido, a conta já sai dividida por pessoa.

Ao abrir, a janela de impressão aparece sozinha (as comandas abrem a impressão sem sair da tela de venda). Na primeira vez, configure no navegador: impressora térmica, papel **58 mm** (ou "rolo"), margens **nenhuma** e escala **100%**. O navegador guarda a escolha. Para não precisar confirmar a cada impressão no Chrome/Edge, dá para abrir o navegador do balcão com a opção `--kiosk-printing`.

## Relatório do PDV

**Gestão → CMV geral → Relatório do PDV** (só o dono, só com o PDV ligado), por período (pelo dia do pagamento; canceladas ficam de fora):

- **CMV praticado × a preço de tabela**: o custo das vendas (copiado na hora de cada venda) sobre o que foi **cobrado** e sobre o **preço de tabela**. A diferença, em pontos percentuais, é quanto os **descontos** e as **cortesias** pesam no CMV. Por produto e combo (o combo aparece pelo preço dele). Item vendido com custo incompleto entra como R$ 0, com aviso.
- **Faturamento médio por dia, por hora**: para cada hora do dia, quanto se vende em média por dia de venda, com atendimentos e ticket médio (passe o mouse na barra; a tabela tem os números). Mesa conta na hora em que a conta fechou. Serve para escalar a equipe e decidir horário.

O CMV teórico das fichas e o [CMV geral](?capitulo=cmv-geral) não mudam: este relatório é só do que passou pelo PDV.
