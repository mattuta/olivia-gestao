Como ligar o sistema, deixar tudo pronto para a abertura e não perder dados.

## Ligar e desligar

O sistema roda num computador da cafeteria e é acessado pelo navegador, no próprio computador ou no celular (no mesmo Wi-Fi).

- **Ligar**: dois cliques em `iniciar-olivia.bat`, na pasta do projeto. Ele faz um backup, atualiza o banco se houver novidade, abre o **agendador** (minimizado) e sobe o sistema. A janela mostra os endereços.
- **Neste computador**: `http://127.0.0.1:8000/admin`.
- **No celular**: o endereço `http://192.168.x.x:8000/admin` que aparece na janela. Na primeira vez, o Windows pergunta se o PHP pode usar a rede: permita em **redes privadas**.
- **Desligar**: feche a janela do sistema e a do agendador.
- **Ligar junto com o Windows**: coloque um atalho do `iniciar-olivia.bat` na pasta `shell:startup` (Win + R, digite `shell:startup`).

Se o celular parar de abrir de um dia para o outro, o IP do computador mudou (acontece quando o roteador reinicia). Use o endereço novo da janela, ou reserve o IP do computador no roteador para ele não mudar mais.

## Primeiros passos

Enquanto falta algo para a abertura, o **Início** mostra a lista **Primeiros passos**. Cada item some quando fica pronto, e a lista inteira some no fim:

1. **Remover os dados de exemplo** (veja abaixo).
2. **Data de abertura e dias de funcionamento**: em [Configuração financeira](?capitulo=metas#configuracao-financeira).
3. **Meios de pagamento com as taxas reais**: Pix, débito, crédito… com a taxa da maquininha e quanto do faturamento passa por cada um ([Meios de pagamento](?capitulo=metas#meios-de-pagamento)).
4. **Contas fixas com dia de vencimento**: aluguel, energia, internet, DAS, pró-labore ([Contas fixas](?capitulo=contas)).
5. **Insumos com compra registrada**: sem compra, o insumo entra como R$ 0 nas fichas ([Insumos e compras](?capitulo=insumos-e-compras)).
6. **Fichas técnicas com preço de venda** ([Fichas técnicas](?capitulo=fichas)).
7. **Inventário inicial fechado**: a contagem do estoque antes de abrir, ponto de partida do CMV real ([Inventário](?capitulo=estoque#inventario)).
8. **Primeiro backup**.

## Remover os dados de exemplo

O banco antigo veio com um cenário de exemplo (contas, meios de pagamento, um equipamento e metas inventadas) para mostrar como as telas funcionam. Para tirar:

- No Início, em **Primeiros passos**, clique em **Remover** no item **Remover os dados de exemplo**, ou
- rode `php artisan olivia:limpar-exemplo`: ele lista o que vai sair e pede confirmação.

Só sai o que ainda está **igual ao exemplo e nunca foi usado**. Uma conta que você editou ou pagou, ou um meio de pagamento usado num fechamento, fica. Um backup é feito antes.

## Backup

O banco inteiro é um arquivo (`database/database.sqlite`). O backup é uma cópia dele com data e hora no nome.

- **Automático**: ao ligar pelo `iniciar-olivia.bat` e todo dia ao meio-dia, enquanto o agendador estiver aberto.
- **Manual**: **Sistema → Backups → Fazer backup agora**.
- Ficam os **últimos 30**, em `storage/app/backups/`.
- **Guarde fora do computador**: uma vez por semana, clique em **Baixar** no backup mais recente e copie para um pen drive ou para a nuvem. Se o computador estragar, é essa cópia que salva os dados.

### Restaurar um backup

1. Desligue o sistema (feche as duas janelas).
2. Copie o `database/database.sqlite` atual para outro lugar, por segurança.
3. Copie o backup escolhido para `database/database.sqlite` (renomeie o arquivo).
4. Ligue de novo pelo `iniciar-olivia.bat`.

Tudo o que foi lançado depois daquele backup se perde: lance de novo.

## Sua senha e seu perfil

Clique no seu nome (canto de cima, à direita) → **Perfil** para trocar nome, e-mail e senha. Para cadastrar outras pessoas, veja [Pessoas e perfis](?capitulo=pessoas).

## Aparência

**Sistema → Aparência** troca o visual do sistema inteiro (Gestão, PDV e a tela de entrada), para todo mundo:

- **Neo brutalista**: o visual de sempre, com as cores da marca e sombras duras.
- **Bauhaus**: formas geométricas (círculo, quadrado, triângulo), amarelo, azul, vermelho e preto, cantos retos e sem sombras.
- **Clean**: no estilo do iPhone e do Mac: fundo cinza-claro, cartões brancos bem arredondados, linhas finas no lugar das bordas, sombras suaves, topo translúcido, botões em pílula, abas e escolhas como controle segmentado e liga/desliga verde. O azul da marca é a cor de destaque; o amarelo fica na logo.

Só muda o visual: telas, regras e números continuam iguais. As cores que avisam alguma coisa (mesa livre, ocupada ou reservada; erro; acima do alvo) são as mesmas em todos. A impressão de 58 mm e o cardápio impresso não mudam. Dá para voltar a qualquer hora.

## Uso real: ajustes do arquivo .env

Para a cafeteria, o `.env` deve ter `APP_ENV=production` e `APP_DEBUG=false`: com o debug ligado, um erro mostra detalhes internos na tela. O `ADMIN_EMAIL` e o `ADMIN_PASSWORD` só servem para criar o primeiro usuário; depois, troque a senha pelo Perfil.

## Como o sistema se organiza

| Menu | Para quê |
|---|---|
| **Dia a dia** | Fechamento, produção, acompanhamento do mês, receitas |
| **Produtos, Insumos, Preparações, Compras, Planejar cardápio** | Cadastros, fichas técnicas (custo e CMV de cada produto) e o rascunho do próximo cardápio |
| **Metas** | Painel do mês, projeção, simuladores, comparativo por dia |
| **CMV geral** | Períodos de venda, CMV pelo mix, simulador de insumo, engenharia de cardápio |
| **Estoque** | Saldo, inventários, entradas e saídas avulsas, CMV real |
| **Financeiro** | Configuração financeira, contas fixas, pagamentos, equipamentos, meios de pagamento, feriados |
| **Sistema** | Backups, usuários, registro de ações, aparência, esta ajuda |

Em cada tela, **Como usar** (no alto, à direita) abre a parte deste manual sobre ela.
