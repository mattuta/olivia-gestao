Cada pessoa tem o próprio login, e o sistema registra o que cada uma faz.

## Perfis

| Perfil | Vê e faz |
|---|---|
| **Dono** | Tudo. |
| **Colaborador** | Só o dia a dia: Início (só o quadro Hoje), fechamento de hoje e de ontem, produção do dia, receitas (sem custo), compras, contagem de inventário (não fecha nem reabre), entradas e saídas avulsas, e o [Manual da equipe](?capitulo=equipe). Não vê custos de ficha, CMV, metas do mês nem financeiro, e não exclui nada. |

As telas do dono não aparecem no menu do colaborador, e o endereço direto delas é bloqueado.

O colaborador vê os preços das compras que ele mesmo lança. É o necessário para lançar a nota.

## Usuários

**Sistema → Usuários → Criar usuário**:

- **Nome**, **Usuário** e/ou **E-mail** e **Senha** (na edição, senha em branco = mantém a atual). Precisa de pelo menos um dos dois: a pessoa entra com qualquer um deles no mesmo campo. O usuário é curto (ex.: `ana`), sem acento nem espaço, e maiúsculas não importam.
- **PIN do PDV** (opcional): de 4 a 6 números, para [trocar de operador](?capitulo=pdv#trocar-operador) no balcão sem sair do sistema. Em branco = mantém o atual. A pessoa também pode criar ou trocar o próprio PIN em **Perfil**.
- **Perfil**: usuário novo vem como **colaborador**.
- **Ativo**: desligado = não entra mais no sistema.

Regras:

- Sempre fica pelo menos **um dono ativo**: não dá para rebaixar ou desativar o último.
- Ninguém desativa a si mesmo.
- Quem já fez alguma coisa no sistema não pode ser excluído, só **desativado**: o histórico dele continua no registro.

Quando alguém sai da equipe, desative no mesmo dia.

Esqueceram a senha? Abra o usuário, digite uma senha nova e passe para a pessoa. Ela troca depois em **Perfil**.

## Colaboradores

**Equipe → Colaboradores** guarda a ficha de cada pessoa da equipe. A ficha existe mesmo para quem não entra no sistema (ex.: um freelancer de fim de semana). Só o dono vê esta tela.

- **Pessoa**: nome completo, apelido (o nome do dia a dia), função, telefone, CPF (o sistema confere os dígitos), chave Pix e contato de emergência.
- **Trabalho**: admissão, desligamento e **Acesso ao sistema**, que liga a ficha a um login de [Usuários](#usuarios). Um login só pode estar numa ficha.
- **Remuneração**: forma (**por diária**, **por hora** ou **mensal**), valor e **encargos** (para quem é registrado: INSS, FGTS, férias e 13º estimados em %; diarista fica com 0). Cada linha vale de uma data até outra (vazio = sem fim), e os períodos não podem se cruzar.

Para dar aumento, use **Novo valor** na lista. Informe o valor e a data: a linha atual termina na véspera e a nova começa nessa data. Assim o que já foi pago continua com o valor antigo.

Quem tem ficha ligada ao login vê os próprios dados em **Perfil → Minha ficha** (só leitura, sem os dos outros).

A lista mostra a **remuneração de hoje** e, por padrão, só os ativos. Quando alguém sai, preencha o **desligamento**, desligue o **Ativo** e desative também o login em Usuários.

## Escala

**Equipe → Escala** mostra a semana (segunda a domingo) com os turnos de cada pessoa. Use as setas ou a data para mudar de semana.

- **+ turno** na célula (ou **Novo turno** no alto): horário de início e fim, intervalo em minutos e uma observação. Marque vários dias para repetir o mesmo horário. Turno que passa da meia-noite (22:00–02:00) vale.
- **Copiar semana anterior**: repete os turnos da semana passada nesta, sem o ponto.
- Clique no turno para mudar o horário, **excluir** ou fazer o **ponto**: **Trabalhou** ou **Faltou**, e as **horas reais** se forem diferentes da escala.
- **Conferir dia**: marca de uma vez como "trabalhou" todos os turnos ainda a conferir do dia. Depois, corrija só as faltas e as horas diferentes.

A coluna **Custo previsto** soma as diárias e as horas da semana (falta não conta; quem é mensal já está pago no mês). O colaborador vê a escala, sem custos e sem mudar nada.

## Pagamento da equipe

**Equipe → Pagamentos** calcula o mês de cada pessoa pela remuneração vigente em cada dia:

- **por diária**: dias com turno "trabalhou" × diária (dois turnos no mesmo dia contam uma diária);
- **por hora**: horas trabalhadas (as reais, se houver) × valor da hora;
- **mensal**: o valor do mês, proporcional aos dias de vínculo quando a pessoa entrou ou saiu no meio do mês (ex.: R$ 2.000 com admissão em 10/12 = 22 de 31 dias = R$ 1.419,35). Mudou o valor no meio do mês? Cada parte entra pelo seu período.

**Lançar** na linha da pessoa registra um **extra** (bônus, ajuda de transporte) ou um **desconto** (adiantamento, vale, consumo), com a data do mês em que entra. Os encargos da ficha não entram aqui: são o custo para as metas, não o que a pessoa recebe.

**Fechar e pagar** grava o pagamento (data e meio) com uma cópia do cálculo e **trava** a escala e os lançamentos daquele mês da pessoa. Não fecha com turno a conferir nem com total negativo. Depois aparecem:

- **Recibo**: página A4 para imprimir e a pessoa assinar;
- **Reabrir**: apaga o pagamento (fica no registro de ações) e destrava o mês.

Se a escala mudar depois de fechado (só reabrindo), a linha avisa quanto o cálculo de hoje daria.

## Custo da equipe nas metas

Em **Financeiro → Configuração financeira → Metas**, ligue **Custo da equipe nas metas** para o custo de cada colaborador entrar nos **custos fixos** do mês, numa linha "Equipe: nome", com os **encargos** da ficha. Assim o ponto de equilíbrio e a meta do dia já contam a equipe. Desligado (o padrão), nada muda.

- **Mensal**: o valor do mês (proporcional se a pessoa entra ou sai no meio do mês) + encargos. Ex.: R$ 2.000 + 20% = **R$ 2.400**.
- **Diária e hora**: a média das **últimas 4 semanas** completas da escala (só as semanas em que a pessoa teve turno; faltas não contam), levada para o mês: média por semana × dias do mês ÷ 7, + encargos. Ex.: 3 diárias de R$ 120 por semana em dezembro = 360 × 31 ÷ 7 = **R$ 1.594,29**. Sem escala nessas semanas, vale a escala do próprio mês como está.

Se a equipe já estava numa **conta fixa** da categoria Pessoas, o Painel do mês avisa: desative a conta para não contar duas vezes. O **pró-labore** continua como conta fixa.

Com a chave ligada, **Equipe → Pagamentos** mostra também o **Previsto nas metas** de cada pessoa, ao lado do que foi pago.

## Registro de ações

**Sistema → Registro de ações** mostra quem fez o quê e quando:

- criar, alterar e excluir em todos os cadastros e lançamentos, com os campos alterados (ex.: "preco venda: 3.25 → 3.50");
- entrada e saída do sistema (inclusive a troca de operador no PDV), **tentativa de login que falhou** (com o usuário ou e-mail tentado) e **PIN errado** na troca de operador;
- ações especiais: backup, remoção dos dados de exemplo, rascunho salvo e cardápio aplicado.

Filtros: **pessoa**, **ação**, **cadastro** e **período**. O botão **Histórico** de cada linha mostra tudo o que aconteceu com aquele registro (ex.: todas as mudanças de preço de um produto).

O que não aparece:

- senhas: só "senha: alterada";
- recálculos automáticos de custo, porque a ação que os causou já está lá;
- cada linha contada no inventário e cada linha do rascunho do cardápio (o inventário e o "salvou o rascunho" aparecem);
- o que roda sem ninguém logado, exceto o backup e a limpeza do exemplo, que aparecem como **Sistema**.

O registro não pode ser alterado nem apagado, e fica guardado para sempre.
