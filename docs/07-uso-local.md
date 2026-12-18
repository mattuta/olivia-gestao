# Uso local (fase 12)

Por enquanto o sistema roda **num computador da cafeteria**, acessível pelo celular no mesmo Wi-Fi. Publicar num servidor online fica para depois.

## Ligar e desligar
- Dê dois cliques em **`iniciar-olivia.bat`** (na pasta do projeto). Ele:
  1. faz um backup do banco;
  2. aplica as migrations novas, se houver (`migrate --force`);
  3. liga o **modo produção** e prepara os caches (config, rotas, eventos, views);
  4. abre o **agendador** numa janela minimizada (backup diário ao meio-dia enquanto estiver ligado);
  5. sobe o sistema na porta 8000 e mostra os endereços.
- Neste computador: `http://127.0.0.1:8000/admin`. No celular: o endereço `http://192.168.x.x:8000/admin` que aparece na janela.
- Na primeira vez, o Windows pergunta se o **Apache HTTP Server** (ou o PHP) pode acessar a rede: permita em **redes privadas**. Sem isso o celular não acessa.
- **Depois de atualizar o código, feche e abra de novo** o `iniciar-olivia.bat`: rotas e configurações ficam em cache até reiniciar.

### Servidor (Apache)
- O sistema roda num **Apache só da Olívia**: usa os binários do WAMP (`C:\wamp64\bin\apache\apache2.4.62.1` + o módulo do PHP 8.4.27), com a configuração de `servidor/apache.conf`. A configuração do WAMP não é alterada e ele não precisa estar ligado.
- Diferente do `artisan serve` (uma requisição por vez no Windows), o Apache atende várias ao mesmo tempo: PC e celular juntos não fazem fila.
- Só aceita acesso deste computador e da rede local (`10.x`, `172.16–31.x`, `192.168.x`). Erros do Apache: `storage/logs/apache-error.log`.
- Se o Apache não existir ou a configuração tiver erro, o bat volta sozinho para o `artisan serve` (aparece "Servidor: artisan serve" na janela).
- O modo produção (`APP_ENV=production`, `APP_DEBUG=false`) é ligado pelo próprio bat, sem mexer no `.env`. Os caches ficam em `storage/framework/servidor/` (não em `bootstrap/cache`), então `php artisan test` e o desenvolvimento continuam sem cache.

### Como aplicativo
- No Edge ou Chrome, com o sistema aberto em `http://127.0.0.1:8000/admin`: menu **⋯ → Aplicativos → Instalar este site como aplicativo** (Chrome: ícone de instalar na barra de endereço). Abre em janela própria, com o ícone da Olívia na barra de tarefas e no menu Iniciar.
- No celular: menu do navegador → **Adicionar à tela inicial** (pelo IP da rede o navegador cria um atalho, não instala como app: isso exige HTTPS).
- O IP do computador pode mudar quando o roteador reinicia. Para fixar, reserve o IP no roteador (DHCP reservado) para este computador.
- Para desligar: feche a janela do sistema e a do agendador.
- Para ligar junto com o Windows: atalho do `iniciar-olivia.bat` na pasta `shell:startup`.

## Ajustes do `.env` para uso real
- `APP_ENV` e `APP_DEBUG` podem ficar como no desenvolvimento: o `iniciar-olivia.bat` já liga `production` / `false` para o uso real (com debug ligado, um erro mostra detalhes internos na tela).
- `APP_URL=http://127.0.0.1:8000`.
- `ADMIN_EMAIL` / `ADMIN_PASSWORD`: usados só para criar o primeiro usuário no `db:seed`. Depois, troque a senha em **Perfil** (menu do usuário) e cadastre outras pessoas em **Sistema → Usuários**.
- Com `APP_ENV=production`, comandos destrutivos (`migrate:fresh`) pedem confirmação.

## Manual
O manual de uso fica no próprio sistema: **Sistema → Ajuda** (para o colaborador, em **Dia a dia → Ajuda**, só o manual da equipe). Cada tela tem o link **Como usar**. Os textos estão em `docs/manual/`.

## Usuários e perfis
- **Sistema → Usuários**: cadastre cada pessoa com o próprio login (usuário curto como `ana`, ou e-mail) e, para o balcão, um PIN para trocar de operador no PDV. Perfil **dono** vê tudo; **colaborador** só o dia a dia (fechamento de hoje e ontem, produção, receitas, compras, contagem de inventário, perdas), sem custos nem financeiro.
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

## Acesso pelo domínio (Cloudflare Tunnel)
`https://olivia.ofotograma.uk/admin` abre o sistema de qualquer lugar (notebook na cafeteria, celular no 4G), sem abrir porta no roteador.
- O `cloudflared` (em `C:\Program Files (x86)\cloudflared\`) leva o domínio até `http://127.0.0.1:8000`. Configuração em `%USERPROFILE%\.cloudflared\config.yml` (túnel `ba3d37d2…`, também com `mtic.ofotograma.uk`); o DNS foi criado com `cloudflared tunnel route dns <túnel> olivia.ofotograma.uk`.
- O `iniciar-olivia.bat` liga o túnel numa janela minimizada quando acha o `cloudflared` e o `config.yml`. O computador com o sistema precisa ficar ligado e com o `.bat` aberto.
- O sistema confia no proxy local (`trustProxies` em `bootstrap/app.php`) para gerar os links em https.
- Fica aberto na internet: só a tela de login protege. Senhas fortes; para uma segunda barreira, ative o **Cloudflare Access** (Zero Trust → Access → Applications, com código por e-mail só para os e-mails da equipe).
- Não ligue o túnel com o `composer run dev` rodando na porta 8000: no desenvolvimento o `APP_DEBUG` fica ligado e mostra detalhes de erro.

## Publicar online (futuro)
Quando decidir: VPS com PHP 8.4, HTTPS, `APP_DEBUG=false`, `php artisan optimize`, cron com `php artisan schedule:run` a cada minuto e backup copiado para fora do servidor.
