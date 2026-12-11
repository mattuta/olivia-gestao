# Servidor no notebook com Ubuntu

O notebook fica ligado na cafeteria e é o **servidor**: guarda o banco, faz os backups e atende o PC, o celular e ele mesmo (o Ubuntu tem interface gráfica, dá para usar o sistema nele também).

- **Nginx + PHP-FPM 8.4**, rodando como serviços: ligam sozinhos com o notebook, sem janela aberta.
- **Agendador** pelo cron (backup diário ao meio-dia).
- Mesmo banco **SQLite** de hoje (`database/database.sqlite`).
- Endereço: `http://127.0.0.1/admin` no notebook e `http://192.168.x.x/admin` na rede (porta 80, sem `:8000`).

Arquivos: `servidor/ubuntu/instalar.sh` (instala e configura tudo), `servidor/ubuntu/atualizar.sh` (atualiza depois), `servidor/ubuntu/nginx.conf` e `servidor/ubuntu/php-fpm.conf` (modelos).

> **Um banco só.** Depois de passar para o notebook, não use mais o sistema do Windows (`iniciar-olivia.bat`): cada um teria o seu banco e os lançamentos se perderiam.

## 1. Instalar o Ubuntu
- **Ubuntu Desktop LTS** (26.04 ou 24.04), instalação normal. Crie o seu usuário e conecte no Wi-Fi da cafeteria.
- Em **Configurações → Energia**: modo "Equilibrado"; o instalador da Olívia já desliga a suspensão automática e a suspensão ao fechar a tampa.
- No roteador, **reserve o IP** do notebook (DHCP reservado). Sem isso o endereço do celular muda.

## 2. Levar o código
Escolha um caminho:
- **GitHub privado (recomendado):** no Windows, junte o trabalho na `main` e faça `git push` (o notebook usa a `main`). No notebook: `sudo apt install git` e `git clone <url> ~/olivia`. Atualizar depois é só um `git pull` (o `atualizar.sh` já faz).
- **Pen drive:** copie a pasta do projeto **sem** `vendor/`, `node_modules/` e `storage/framework/servidor/` para `~/olivia` no notebook.

## 3. Levar os dados (no Windows, por último)
1. Avise a equipe e não lance mais nada no Windows.
2. **Sistema → Backups → Fazer backup agora** (ou `php artisan olivia:backup`).
3. Copie para o notebook:
   - o backup mais novo de `storage/app/backups/` → `~/olivia/database/database.sqlite`;
   - a pasta `storage/app/backups/` inteira (histórico de backups) → `~/olivia/storage/app/backups/`;
   - a pasta `public/uploads/`, se existir (fotos dos métodos do livreto; fica fora do git e do backup) → `~/olivia/public/uploads/`;
   - o `.env` → `~/olivia/.env` (mantém a mesma `APP_KEY`, usuários e senhas continuam valendo).
4. No `.env` do notebook, ajuste:
   ```
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=http://127.0.0.1
   ```
   Se houver `DB_DATABASE` ou `OLIVIA_BACKUPS` com caminho do Windows (`C:\…`, `D:\…`), apague a linha (o padrão já aponta para a pasta do projeto).

## 4. Instalar
No terminal do notebook:
```bash
cd ~/olivia
bash servidor/ubuntu/instalar.sh
```
Pede a senha do `sudo`. Faz: pacotes (Nginx, PHP 8.4, Composer, SQLite), pool do PHP com o seu usuário, site do Nginx, dependências, migrations, caches, cron do agendador, regra da tampa e firewall (porta 80 só para a rede local). No fim mostra os endereços. **Reinicie o notebook** uma vez para a regra da tampa valer.

Conferir: abra `http://127.0.0.1/admin`, entre e veja se os insumos e fichas estão lá. Em **Sistema → Backups**, "Fazer backup agora".

## 5. Usar
- **No notebook:** Google Chrome (pacote `.deb` do site do Google) ou Chromium. No menu **⋮ → Transmitir, salvar e compartilhar → Instalar página como app**: abre em janela própria, com o ícone da Olívia no dock. (O Firefox não instala sites como app.)
- **No PC e no celular:** `http://<IP do notebook>/admin`. No celular, "Adicionar à tela inicial".

## 6. Atualizar o sistema
Com código novo (pelo `git pull` ou copiado):
```bash
cd ~/olivia
bash servidor/ubuntu/atualizar.sh
```
Faz backup, puxa o código (se houver GitHub), instala dependências, roda as migrations, refaz os caches e recarrega o PHP.

## 7. Backup fora do notebook
Os backups ficam em `~/olivia/storage/app/backups/` (os 30 últimos). Toda semana copie o mais novo para fora do notebook: pen drive, ou **Sistema → Backups → Baixar** pelo PC. Se o notebook quebrar, o backup é o banco.

## 8. Problemas
| Sintoma | Ver |
|---|---|
| Página não abre no notebook | `systemctl status nginx php8.4-fpm` |
| Erro 500 | `tail -50 ~/olivia/storage/logs/laravel.log` |
| Erro 502 (Bad Gateway) | PHP parado: `sudo systemctl restart php8.4-fpm` |
| Celular não acessa | mesmo Wi-Fi? `sudo ufw status`; IP mudou? (`hostname -I`) |
| Backup diário não acontece | `crontab -l` deve ter a linha do `schedule:run` |

## Acesso de fora da cafeteria (opcional, depois)
**Tailscale** (grátis): instala no notebook e no celular/PC de casa e eles se enxergam como se estivessem no mesmo Wi-Fi, sem abrir porta no roteador. Com o HTTPS do Tailscale, o celular também consegue instalar como app de verdade.
