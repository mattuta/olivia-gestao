# Servidor na nuvem (VPS)

Um VPS Linux de **1 GB** (2 vCPUs, 40 GB de disco) é o **servidor**: guarda o banco, faz os backups e atende o PC do balcão, o tablet e o celular, na cafeteria ou de fora, pelo endereço `https://olivia.ofotograma.uk`.

- **Nginx + PHP-FPM 8.4**, 4 processos (cabem em 1 GB com folga), mais **2 GB de swap** para os picos (composer, atualizações).
- **HTTPS** com certificado grátis (Let's Encrypt), renovado sozinho. Pelo `https://` o tablet e o celular instalam o sistema como app.
- **Agendador** pelo cron (backup diário ao meio-dia), fuso de São Paulo.
- Mesmo banco **SQLite** de hoje (`database/database.sqlite`).
- Firewall com só SSH, HTTP e HTTPS; atualizações de segurança automáticas; bloqueio de quem erra a senha do SSH.

Arquivos: `servidor/vps/preparar.sh` (como root, uma vez: swap, usuário, firewall), `servidor/vps/instalar.sh` (instala a Olívia com domínio e HTTPS), `servidor/vps/nginx.conf` e `servidor/vps/php-fpm.conf` (modelos). Para atualizar depois, o mesmo `servidor/ubuntu/atualizar.sh` do notebook.

> **Um banco só.** Depois de passar para o VPS, não use mais o sistema do Windows (`iniciar-olivia.bat`) nem o do notebook: cada um teria o seu banco e os lançamentos se perderiam.

> **Internet obrigatória.** Sem internet na loja, o PDV não abre. Plano B: o celular roteando 4G (o sistema gasta pouca banda).

## 1. Contratar
- Sistema operacional: **Ubuntu 24.04** (ou a LTS mais nova). Sem painel (cPanel etc.).
- Anote o **IP** do VPS e a **senha do root** (ou cadastre a sua chave SSH no painel da empresa).

## 2. Preparar o VPS (uma vez, como root)
No PowerShell do Windows:
```powershell
scp D:\SysCafe\servidor\vps\preparar.sh root@IP_DO_VPS:
ssh root@IP_DO_VPS
```
Já dentro do VPS:
```bash
bash preparar.sh
```
O usuário `olivia` não tem senha: entra com a mesma chave SSH do root. O `sudo` dele fica sem senha só durante a instalação (o `instalar.sh` tira no fim); depois, só o recarregar do PHP do `atualizar.sh`. Para administrar (pacotes, certificado), entre como root. Saia (`exit`) e entre como `olivia`:
```powershell
ssh olivia@IP_DO_VPS
```

## 3. Levar o código (GitHub)
No Windows, o trabalho junto na `main` e `git push` (o VPS usa a `main`). No VPS, uma **chave de leitura** do repositório privado:
```bash
ssh-keygen -t ed25519 -N "" -f ~/.ssh/id_ed25519
cat ~/.ssh/id_ed25519.pub
```
No GitHub: repositório → **Settings → Deploy keys → Add deploy key**, cole a chave, **sem** marcar "Allow write access". Depois:
```bash
git clone git@github.com:mattuta/olivia-gestao.git ~/olivia
```

## 4. Apontar o domínio (Cloudflare)
Hoje `olivia.ofotograma.uk` vai pelo túnel até o PC do Windows. Para ir ao VPS:
1. **Zero Trust → Networks → Tunnels** → o túnel da Olívia → **Public Hostname**: apague `olivia.ofotograma.uk` (isso apaga o registro CNAME do túnel).
2. **DNS → Records → Add record**: tipo **A**, nome `olivia`, IPv4 = IP do VPS, **Proxy status: DNS only** (nuvem cinza).

Nuvem cinza porque o certificado é do próprio VPS e o sistema só confia em proxy local (`bootstrap/app.php`). A mudança leva alguns minutos; confira com `ping olivia.ofotograma.uk` (tem que responder o IP do VPS).

Daqui em diante o endereço não abre mais o Windows: faça os passos 4 a 6 com a cafeteria fechada.

## 5. Levar os dados (no Windows, por último)
1. Avise a equipe e não lance mais nada no Windows.
2. **Sistema → Backups → Fazer backup agora** (ou `php artisan olivia:backup`).
3. No PowerShell do Windows (troque o nome do backup pelo mais novo):
   ```powershell
   scp D:\SysCafe\storage\app\backups\olivia-AAAA-MM-DD-HHMMSS.sqlite olivia@IP_DO_VPS:olivia/database/database.sqlite
   scp D:\SysCafe\.env olivia@IP_DO_VPS:olivia/.env
   scp -r D:\SysCafe\storage\app\backups olivia@IP_DO_VPS:olivia/storage/app/
   ```
   - o `.env` leva a mesma `APP_KEY`: usuários, senhas e PINs continuam valendo. O instalador ajusta o resto (`APP_ENV`, `APP_DEBUG`, `APP_URL`, cookie seguro) e tira caminhos do Windows;
   - a pasta `public/uploads/` (fotos do livreto), se existir: `scp -r D:\SysCafe\public\uploads olivia@IP_DO_VPS:olivia/public/`.

## 6. Instalar
No VPS:
```bash
cd ~/olivia
bash servidor/vps/instalar.sh olivia.ofotograma.uk seu@email.com
```
O e-mail é opcional, só para o aviso de vencimento do certificado (a renovação é automática). Pede a senha do `sudo`. Faz: pacotes (Nginx, PHP 8.4, Composer, SQLite, certbot), pool do PHP com 4 processos, site do Nginx só para o domínio (pelo IP não abre), `.env`, dependências, migrations, caches, cron do agendador e o HTTPS.

Se o domínio ainda não apontar para o VPS, o script avisa e mostra o comando do certificado para rodar depois. Até ter HTTPS o login não funciona (o cookie é só para `https://`).

Conferir: abra `https://olivia.ofotograma.uk/admin`, entre e veja se os insumos e as fichas estão lá. Em **Sistema → Backups**, "Fazer backup agora".

## 7. Depois da mudança
- **Windows:** não abra mais o `iniciar-olivia.bat`. Desligue o túnel antigo (o atalho do bat liga o `cloudflared`; sem o Public Hostname ele não abre nada, mas é melhor nem rodar).
- **PC do balcão, tablet e celular:** `https://olivia.ofotograma.uk/pdv`. No Chrome: menu → **Instalar app** (ou Adicionar à tela inicial).
- **Impressão:** a térmica fica no aparelho que vende; para as comandas saírem sem confirmar, o Chrome do PC com `--kiosk-printing` (ver `docs/manual/pdv.md`).
- **Segurança:** o sistema fica aberto na internet, só a tela de login protege. Senhas fortes; para uma segunda barreira, Cloudflare Access (precisa da nuvem laranja; fica para depois).

## 8. Atualizar o sistema
No Windows: commit e `git push` na `main`. No VPS:
```bash
cd ~/olivia
bash servidor/ubuntu/atualizar.sh
```
Faz backup, `git pull`, dependências, migrations, caches e recarrega o PHP.

## 9. Backup fora do VPS
Os backups ficam em `~/olivia/storage/app/backups/` (os 30 últimos), **no mesmo servidor do banco**. Toda semana: **Sistema → Backups → Baixar** o mais novo no PC. Se o VPS ou a conta tiverem problema, o backup baixado é o banco.

## 10. Segurança
O que já vem configurado:
- **SSH só com chave**: senha desligada, root só com chave, 3 tentativas por conexão; fail2ban bloqueia quem erra várias vezes. Perder a chave do PC (`~/.ssh/olivia_vps`) = entrar pelo console do painel da Locaweb.
- **Firewall**: só 22, 80 e 443. Atualizações de segurança do Ubuntu automáticas.
- **Site**: só pelo domínio (pelo IP a conexão é recusada), HTTPS com TLS 1.2+, HSTS, sem abrir dentro de outro site, sem versão do Nginx/PHP nos cabeçalhos; `.env`, `.git`, banco, logs e backups fora do alcance (só `public/` é servido); PHP não roda dentro de `uploads/`.
- **Permissões**: banco, backups, logs e `.env` só do usuário `olivia`.
- **Sistema**: login com limite de tentativas (Filament), PIN com limite por sessão e por operador, impressões e downloads só com login, cookies `secure`/`httponly`, `APP_DEBUG=false`.

Rotina:
- **Dependências**: no PC, `composer audit` de vez em quando (e `composer update` + testes quando houver alerta), depois o `atualizar.sh`.
- **Senhas**: fortes e diferentes para o sistema, GitHub, Cloudflare, Locaweb e e-mail; **verificação em duas etapas** nesses quatro. Quem sai da equipe: desativar o usuário no mesmo dia.
- **Registro de ações** (Sistema): falhas de login e de PIN aparecem lá.

## 11. Problemas comuns
| Sintoma | O que ver |
|---|---|
| Não entra (volta para o login) | Sem HTTPS ainda: rode o comando do certbot (passo 6) |
| 502 Bad Gateway | `sudo systemctl status php8.4-fpm`; erros em `storage/logs/laravel.log` |
| Lento, ou 502 de vez em quando | Memória: `free -h`. Se o swap vive cheio, o plano de 2 GB resolve |
| Tela/rota nova dá erro depois de atualizar | Rode o `atualizar.sh` de novo (refaz os caches) |
| Backup diário não acontece | `crontab -l` deve ter a linha do `schedule:run`; fuso: `timedatectl` |
| Certificado venceu | `sudo certbot renew --dry-run` (a renovação é automática) |
| Bloqueado no SSH depois de errar a senha | Espere 10 minutos (fail2ban) ou entre pelo console do painel da empresa |
