## O CMV de um produto mudou e eu não mexi na ficha

O custo vem das compras. Uma compra nova (ou editada, ou com data antiga) de qualquer insumo da ficha muda o custo, inclusive de insumos dentro de preparações. Veja o [histórico de custo](?capitulo=custos) dos insumos da ficha. Trocar a política de custo também recalcula tudo.

## A ficha diz "custo incompleto"

Algum insumo não tem compra registrada, ou só tem embalagem sem conteúdo. Ele entra como R$ 0 e o CMV real é maior que o mostrado. Lance uma compra dele (com embalagem de conteúdo informado). O filtro **Custo** em Insumos mostra todos os que estão sem custo.

## A embalagem não aparece na compra

Só aparecem as embalagens com conteúdo informado. Abra o insumo, edite a embalagem e preencha a quantidade. Se a embalagem não existe, crie em **Embalagens de compra**.

## Lancei a compra com a embalagem errada

Abra a compra e corrija o item: o custo e as fichas são recalculados. O colaborador também pode corrigir; excluir é só com o dono.

## O celular não abre o sistema

1. O computador da cafeteria está ligado e com a janela do sistema aberta?
2. O celular está no Wi-Fi da cafeteria (não nos dados móveis)?
3. O endereço mudou? Veja o endereço atual na janela do sistema. Para ele parar de mudar, reserve o IP no roteador.
4. Na primeira vez, o Windows precisa permitir o PHP em redes privadas.

Veja [Ligar e desligar](?capitulo=comecar#ligar-e-desligar).

## Esqueci a senha

Outro dono troca em **Sistema → Usuários**. Se você é o único dono, rode `php artisan tinker` no computador da cafeteria e troque por lá, ou peça ajuda a quem instalou o sistema.

## O fechamento de um dia antigo está errado

Só o dono corrige fechamentos de antes de ontem. Abra **Fechamentos do dia**, encontre a data e edite. A mudança aparece no registro de ações.

## A meta do dia parece alta demais

Confira, em ordem:

1. **Contas fixas**: alguma com valor ou vigência errados? Uma anual cadastrada como mensal?
2. **Dias de funcionamento** e **feriados**: menos dias abertos = meta maior por dia.
3. **CMV, perdas e taxas**: quanto maiores, menor a margem e maior a meta.
4. **Lucro desejado**.

O [Painel do mês](?capitulo=metas#painel-do-mes) mostra cada parte da conta. O [Simulador de cenários](?capitulo=metas#simulador-de-cenarios) testa mudanças sem gravar.

## O saldo de um insumo está negativo

Saiu mais do que entrou: falta uma compra, a ficha tem quantidade maior que a real, ou a venda foi lançada a mais. Abra o extrato do insumo em [Saldo do estoque](?capitulo=estoque#saldo-do-estoque) para ver de onde veio.

## O CMV real está muito acima do teórico

Veja o desvio por insumo em [CMV real e teórico](?capitulo=estoque#cmv-real-e-teorico). Os culpados mais comuns: porção maior que a ficha (o barista põe mais café), desperdício e consumo da equipe não lançados, compra lançada errada, ou dias sem vendas por produto.

## Apaguei algo sem querer

Veja no [registro de ações](?capitulo=pessoas#registro-de-acoes) o que era (os campos excluídos ficam lá) e lance de novo. Se foi muita coisa, restaure um [backup](?capitulo=comecar#backup), mas tudo o que foi lançado depois dele se perde.

## Onde ficam os meus dados?

No arquivo `database/database.sqlite`, no computador da cafeteria, com cópias em `storage/app/backups/`. Nada vai para a internet. Por isso, guardar um backup fora do computador toda semana é importante.
