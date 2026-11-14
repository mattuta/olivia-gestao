# Uso local (fase 12)

Por enquanto o sistema roda **num computador da cafeteria**, acessível pelo celular no mesmo Wi-Fi. Publicar num servidor online fica para depois.

## Ligar e desligar
- Dê dois cliques em **`iniciar-olivia.bat`** (na pasta do projeto). Ele:
  1. faz um backup do banco;
  2. aplica as migrations novas, se houver (`migrate --force`);
  3. abre o **agendador** numa janela minimizada (backup diário ao meio-dia enquanto estiver ligado);
  4. sobe o sistema na porta 8000 e mostra os endereços.
- Neste computador: `http://127.0.0.1:8000/admin`. No celular: o endereço `http://192.168.x.x:8000/admin` que aparece na janela.
- Na primeira vez, o Windows pergunta se o PHP pode acessar a rede: permita em **redes privadas**. Sem isso o celular não acessa.
- O IP do computador pode mudar quando o roteador reinicia. Para fixar, reserve o IP no roteador (DHCP reservado) para este computador.
- Para desligar: feche a janela do sistema e a do agendador.
- Para ligar junto com o Windows: atalho do `iniciar-olivia.bat` na pasta `shell:startup`.

## Ajustes do `.env` para uso real
- `APP_ENV=production` e `APP_DEBUG=false` (com debug ligado, um erro mostra detalhes internos na tela).
- `APP_URL=http://127.0.0.1:8000`.
- `ADMIN_EMAIL` / `ADMIN_PASSWORD`: usados só para criar o primeiro usuário no `db:seed`. Depois, troque a senha em **Perfil** (menu do usuário) e cadastre outras pessoas em **Sistema → Usuários**.
- Com `APP_ENV=production`, comandos destrutivos (`migrate:fresh`) pedem confirmação.

## Manual
O manual de uso fica no próprio sistema: **Sistema → Ajuda** (para o colaborador, em **Dia a dia → Ajuda**, só o manual da equipe). Cada tela tem o link **Como usar**. Os textos estão em `docs/manual/`.

## Usuários e perfis
- **Sistema → Usuários**: cadastre cada pessoa com o próprio login. Perfil **dono** vê tudo; **colaborador** só o dia a dia (fechamento de hoje e ontem, produção, receitas, compras, contagem de inventário, perdas), sem custos nem financeiro.
- Quem sai da equipe é **desativado** (não entra mais; o histórico fica). Sempre sobra pelo menos um dono ativo.
- **Sistema → Registro de ações**: quem fez o quê e quando (inclusive entradas no sistema e senha errada).

## Backup
- Automático: `olivia:backup` ao ligar e todo dia ao meio-dia (enquanto o agendador estiver aberto). Ficam os últimos 30 em `storage/app/backups/`.
- Manual: **Sistema → Backups** → "Fazer backup agora" e **Baixar**. Guarde uma cópia fora do computador (pen drive, nuvem) toda semana.
- Restaurar: com o sistema desligado, copie o backup por cima de `database/database.sqlite` (guarde o atual antes).

## Começar com os dados reais
1. Banco novo: `php artisan migrate --seed` cria o usuário admin, insumos e fichas da planilha e o aluguel (sem o cenário de exemplo).
2. Banco que já tinha o exemplo (seeder antigo): no Início, "Primeiros passos" → **Remover os dados de exemplo** (ou `php artisan olivia:limpar-exemplo`). Remove só o que ainda está igual ao exemplo e não foi usado; faz backup antes.
3. Siga a lista **Primeiros passos** no Início até ela sumir: abertura, meios de pagamento, contas fixas com vencimento, insumos com compra, fichas com preço, inventário inicial fechado e o primeiro backup.

O cenário de exemplo (`CenarioExemploSeeder`) continua existindo para os testes e para demonstração: `php artisan db:seed --class=CenarioExemploSeeder`.

## Publicar online (futuro)
Quando decidir: VPS com PHP 8.4, HTTPS, `APP_DEBUG=false`, `php artisan optimize`, cron com `php artisan schedule:run` a cada minuto e backup copiado para fora do servidor.
