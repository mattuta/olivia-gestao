#!/usr/bin/env bash
# Instala a Olívia num Ubuntu Desktop (notebook que fica ligado na cafeteria).
# Roteiro completo: docs/08-servidor-ubuntu.md
# Uso (na pasta do projeto, com o usuário normal, não root):  bash servidor/ubuntu/instalar.sh
set -euo pipefail

if [ "$(id -u)" -eq 0 ]; then
    echo "Rode com o seu usuário (o script pede a senha do sudo quando precisa)." >&2
    exit 1
fi

PASTA="$(cd "$(dirname "$0")/../.." && pwd)"
USUARIO="$(id -un)"
PHP_VERSAO="8.4"
SOCKET="/run/php/olivia.sock"
cd "$PASTA"

echo "==> Pacotes"
sudo apt-get update
# PHP 8.4: do próprio Ubuntu quando houver; senão, do PPA ondrej/php
if ! apt-cache show "php${PHP_VERSAO}-fpm" >/dev/null 2>&1; then
    sudo apt-get install -y software-properties-common
    sudo add-apt-repository -y ppa:ondrej/php
    sudo apt-get update
fi
sudo apt-get install -y nginx git unzip sqlite3 ufw composer \
    "php${PHP_VERSAO}-fpm" "php${PHP_VERSAO}-cli" "php${PHP_VERSAO}-sqlite3" "php${PHP_VERSAO}-mbstring" \
    "php${PHP_VERSAO}-xml" "php${PHP_VERSAO}-curl" "php${PHP_VERSAO}-zip" "php${PHP_VERSAO}-intl" \
    "php${PHP_VERSAO}-gd" "php${PHP_VERSAO}-bcmath"
sudo update-alternatives --set php "/usr/bin/php${PHP_VERSAO}" || true

echo "==> PHP-FPM (pool da Olívia, usuário ${USUARIO})"
sed -e "s#__USUARIO__#${USUARIO}#g" -e "s#__SOCKET__#${SOCKET}#g" servidor/ubuntu/php-fpm.conf \
    | sudo tee "/etc/php/${PHP_VERSAO}/fpm/pool.d/olivia.conf" >/dev/null
sudo systemctl enable --now "php${PHP_VERSAO}-fpm"
sudo systemctl restart "php${PHP_VERSAO}-fpm"

echo "==> Nginx"
# O Nginx (www-data) precisa atravessar as pastas até public/ (ex.: /home/<usuário>)
DIR="$PASTA"
while [ "$DIR" != "/" ]; do
    sudo chmod o+x "$DIR"
    DIR="$(dirname "$DIR")"
done
sed -e "s#__PASTA__#${PASTA}#g" -e "s#__SOCKET__#${SOCKET}#g" servidor/ubuntu/nginx.conf \
    | sudo tee /etc/nginx/sites-available/olivia >/dev/null
sudo ln -sf /etc/nginx/sites-available/olivia /etc/nginx/sites-enabled/olivia
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t
sudo systemctl enable --now nginx
sudo systemctl reload nginx

echo "==> Configuração (.env) e banco"
if [ ! -f .env ]; then
    cp .env.example .env
    composer install --no-dev --optimize-autoloader --no-interaction
    php artisan key:generate
    echo "!! .env novo criado. O ideal é copiar o .env do Windows (mesma APP_KEY): veja docs/08-servidor-ubuntu.md"
fi
if [ ! -f database/database.sqlite ]; then
    echo "!! database/database.sqlite não encontrado: copie o banco do Windows antes (docs/08-servidor-ubuntu.md)." >&2
    exit 1
fi
chmod -R u+rwX storage bootstrap/cache database

echo "==> Atualizando (dependências, migrations, caches)"
bash servidor/ubuntu/atualizar.sh

echo "==> Agendador (backup diário): cron do usuário ${USUARIO}"
LINHA="* * * * * cd ${PASTA} && php artisan schedule:run >> /dev/null 2>&1"
( crontab -l 2>/dev/null | grep -vF "artisan schedule:run" || true; echo "$LINHA" ) | crontab -

echo "==> Notebook sempre ligado (tampa fechada e inatividade não suspendem)"
sudo mkdir -p /etc/systemd/logind.conf.d
printf '[Login]\nHandleLidSwitch=ignore\nHandleLidSwitchExternalPower=ignore\nHandleLidSwitchDocked=ignore\n' \
    | sudo tee /etc/systemd/logind.conf.d/olivia.conf >/dev/null
if command -v gsettings >/dev/null 2>&1; then
    gsettings set org.gnome.settings-daemon.plugins.power sleep-inactive-ac-type 'nothing' || true
    gsettings set org.gnome.settings-daemon.plugins.power sleep-inactive-battery-type 'nothing' || true
fi

echo "==> Firewall: porta 80 só para a rede local"
for REDE in 10.0.0.0/8 172.16.0.0/12 192.168.0.0/16; do
    sudo ufw allow from "$REDE" to any port 80 proto tcp
done
sudo ufw --force enable

echo
echo "Pronto. Neste notebook: http://127.0.0.1/admin"
for IP in $(hostname -I); do
    case "$IP" in *:*) ;; *) echo "No celular (mesmo Wi-Fi): http://${IP}/admin" ;; esac
done
echo "A regra da tampa vale depois de reiniciar o notebook."
