O PDV é a venda no balcão: a tela de venda, o caixa e o troco. É **controle interno**, não emite nota fiscal. Ao fechar o caixa, o PDV lança sozinho o [fechamento do dia](?capitulo=dia-a-dia#fechamento-do-dia), e daí em diante metas, CMV geral e estoque funcionam como sempre. A equipe tem o passo a passo no [Manual da equipe](?capitulo=equipe#vender-no-pdv).

## Ligar o PDV

**Sistema → Configuração do PDV** (só o dono):

- **Usar o PDV**: desligado, o PDV não aparece para ninguém e o sistema fica como antes. Vendas já feitas continuam guardadas.
- **Meio de pagamento que é o dinheiro**: obrigatório para ligar. Só ele aceita troco e entra na conta da gaveta. Cadastre os meios antes em [Meios de pagamento](?capitulo=metas#meios-de-pagamento).
- **Desconto máximo do colaborador**: sobre o valor da venda, cortesia incluída (padrão 10%). Acima disso, só o dono dá.

## Gestão e PDV

Com o PDV ligado, aparece ao lado da logo o seletor **GESTÃO | PDV**: um toque troca de módulo. O PDV tem menu próprio no alto (**Vender** e **Caixa**), e o menu da Gestão não muda. No celular, o seletor fica no alto do menu (botão ☰).

O endereço do PDV é o mesmo do sistema trocando `/admin` por `/pdv` (ex.: `http://192.168.0.10:8000/pdv`). Vale deixar o tablet do balcão já nele.

## Caixa

**PDV → Caixa**. Um caixa aberto por vez; vários aparelhos vendem nele.

- **Abrir caixa**: informe o **fundo de troco** (o dinheiro que já está na gaveta). Vem sugerido o mesmo do último caixa.
- **Suprimento**: dinheiro que entra na gaveta fora das vendas (mais troco). **Sangria**: dinheiro que sai (depósito, pagar um fornecedor). Os dois pedem o motivo e ficam com o nome de quem lançou.
- O quadro mostra as vendas, o total, quanto entrou em dinheiro e o **esperado na gaveta** = fundo + dinheiro das vendas (já sem o troco) + suprimentos − sangrias.
- **Fechar caixa**: conte o dinheiro da gaveta (com o fundo de troco). Enquanto você digita, aparece o esperado e a diferença: **confere**, **sobra** ou **falta**. Não fecha com venda em aberto.
- **Caixas anteriores**: esperado, contado e diferença dos últimos caixas.

## Vender

**PDV → Vender** (só com o caixa aberto):

1. Toque nos produtos para montar o pedido. Os produtos ativos com preço aparecem por categoria; os **combos** ativos com preço, em creme. Dá para buscar pelo nome. Toque várias vezes para somar: nenhum toque se perde.
2. No pedido, use **−** e **+** para a quantidade. Toque no nome do item para a **observação** ("sem açúcar"), o **desconto** em R$, a **cortesia** ou **remover**.
3. **Desconto na venda**, em R$ ou %: é dividido entre os itens na proporção de cada um.
4. Toque no meio de pagamento: ele recebe o que falta pagar. Para dividir (parte no Pix, parte no cartão), toque no segundo meio e corrija os valores. No dinheiro, preencha **Recebido** e o sistema mostra o **troco**.
5. **Receber** fica liberado quando o pago bate com o total. O aviso mostra o número da venda e o troco.

O preço é sempre o da ficha do produto (ou do combo) na hora da venda. A venda guarda uma cópia do preço e do custo daquele momento. No combo, guarda também os produtos que ele tinha.

No celular, a barra amarela no pé da tela mostra o total e leva até o pedido.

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
