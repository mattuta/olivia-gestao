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

- **Nome**, **E-mail (login)** e **Senha** (na edição, senha em branco = mantém a atual).
- **Perfil**: usuário novo vem como **colaborador**.
- **Ativo**: desligado = não entra mais no sistema.

Regras:

- Sempre fica pelo menos **um dono ativo**: não dá para rebaixar ou desativar o último.
- Ninguém desativa a si mesmo.
- Quem já fez alguma coisa no sistema não pode ser excluído, só **desativado**: o histórico dele continua no registro.

Quando alguém sai da equipe, desative no mesmo dia.

Esqueceram a senha? Abra o usuário, digite uma senha nova e passe para a pessoa. Ela troca depois em **Perfil**.

## Registro de ações

**Sistema → Registro de ações** mostra quem fez o quê e quando:

- criar, alterar e excluir em todos os cadastros e lançamentos, com os campos alterados (ex.: "preco venda: 3.25 → 3.50");
- entrada e saída do sistema, e **tentativa de login que falhou** (com o e-mail tentado);
- ações especiais: backup, remoção dos dados de exemplo, rascunho salvo e cardápio aplicado.

Filtros: **pessoa**, **ação**, **cadastro** e **período**. O botão **Histórico** de cada linha mostra tudo o que aconteceu com aquele registro (ex.: todas as mudanças de preço de um produto).

O que não aparece:

- senhas: só "senha: alterada";
- recálculos automáticos de custo, porque a ação que os causou já está lá;
- cada linha contada no inventário e cada linha do rascunho do cardápio (o inventário e o "salvou o rascunho" aparecem);
- o que roda sem ninguém logado, exceto o backup e a limpeza do exemplo, que aparecem como **Sistema**.

O registro não pode ser alterado nem apagado, e fica guardado para sempre.
