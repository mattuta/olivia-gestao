#!/usr/bin/env bash
# Instala a Olívia num VPS Ubuntu (1 GB), com domínio e HTTPS. Antes: servidor/vps/preparar.sh (como root).
# Roteiro completo: docs/09-servidor-vps.md
# Uso (na pasta do projeto, com o usuário do sistema, não root):
#   bash servidor/vps/instalar.sh olivia.ofotograma.uk [seu@email.com]   (e-mail opcional: aviso do certificado)
set -euo pipefail

if [ "$(id -u)" -eq 0 ]; then
    echo "Rode com o usuário do sistema (o script pede a senha do sudo quando precisa)." >&2
    exit 1
fi
if [ $# -lt 1 ]; then
    echo "Uso: bash servidor/vps/instalar.sh <domínio> [e-mail para o certificado]" >&2
    exit 1
fi

DOMINIO="$1"
EMAIL="${2:-}"
# sem e-mail, o certificado sai igual (só não chega o aviso de vencimento; a renovação é automática)
if [ -n "$EMAIL" ]; then CONTATO=(-m "$EMAIL"); else CONTATO=(--register-unsafely-without-email); fi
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
sudo apt-get install -y nginx unzip sqlite3 composer certbot python3-certbot-nginx \
    "php${PHP_VERSAO}-fpm" "php${PHP_VERSAO}-cli" "php${PHP_VERSAO}-sqlite3" "php${PHP_VERSAO}-mbstring" \
    "php${PHP_VERSAO}-xml" "php${PHP_VERSAO}-curl" "php${PHP_VERSAO}-zip" "php${PHP_VERSAO}-intl" \
    "php${PHP_VERSAO}-gd" "php${PHP_VERSAO}-bcmath"
sudo update-alternatives --set php "/usr/bin/php${PHP_VERSAO}" || true

echo "==> PHP-FPM (pool da Olívia, usuário ${USUARIO}, 4 processos)"
sed -e "s#__USUARIO__#${USUARIO}#g" -e "s#__SOCKET__#${SOCKET}#g" servidor/vps/php-fpm.conf \
    | sudo tee "/etc/php/${PHP_VERSAO}/fpm/pool.d/olivia.conf" >/dev/null
# o pool padrão (www) só gastaria memória
sudo rm -f "/etc/php/${PHP_VERSAO}/fpm/pool.d/www.conf"
sudo systemctl enable --now "php${PHP_VERSAO}-fpm"
sudo systemctl restart "php${PHP_VERSAO}-fpm"

echo "==> Nginx (${DOMINIO})"
# O Nginx (www-data) precisa atravessar as pastas até public/ (ex.: /home/<usuário>)
DIR="$PASTA"
while [ "$DIR" != "/" ]; do
    sudo chmod o+x "$DIR"
    DIR="$(dirname "$DIR")"
done
sed -e "s#__PASTA__#${PASTA}#g" -e "s#__SOCKET__#${SOCKET}#g" -e "s#__DOMINIO__#${DOMINIO}#g" servidor/vps/nginx.conf \
    | sudo tee /etc/nginx/sites-available/olivia >/dev/null
sudo ln -sf /etc/nginx/sites-available/olivia /etc/nginx/sites-enabled/olivia
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t
sudo systemctl enable --now nginx
sudo systemctl reload nginx

echo "==> Configuração (.env)"
if [ ! -f .env ]; then
    cp .env.example .env
    COMPOSER_MEMORY_LIMIT=-1 composer install --no-dev --optimize-autoloader --no-interaction
    php artisan key:generate
    echo "!! .env novo criado. O ideal é copiar o .env do Windows (mesma APP_KEY): veja docs/09-servidor-vps.md"
fi
definir() {
    if grep -q "^$1=" .env; then
        sed -i "s#^$1=.*#$1=$2#" .env
    else
        echo "$1=$2" >> .env
    fi
}
# caminhos do Windows (C:\…, D:\…) não valem aqui: sem eles, o padrão aponta para a pasta do projeto
sed -i -E '/^(DB_DATABASE|OLIVIA_BACKUPS)=.*[A-Za-z]:\\/d' .env
definir APP_ENV production
definir APP_DEBUG false
definir APP_URL "https://${DOMINIO}"
definir SESSION_SECURE_COOKIE true

if [ ! -f database/database.sqlite ]; then
    echo "!! database/database.sqlite não encontrado: envie o banco antes (docs/09-servidor-vps.md)." >&2
    exit 1
fi
chmod -R u+rwX storage bootstrap/cache database
# Banco, backups, logs e .env só do usuário do sistema (o Nginx só lê public/)
chmod -R o-rwx storage bootstrap/cache database
chmod 600 .env
chmod g-w,o-w "$PASTA"

echo "==> Atualizando (dependências, migrations, caches)"
COMPOSER_MEMORY_LIMIT=-1 bash servidor/ubuntu/atualizar.sh

echo "==> Agendador (backup diário): cron do usuário ${USUARIO}"
LINHA="* * * * * cd ${PASTA} && php artisan schedule:run >> /dev/null 2>&1"
( crontab -l 2>/dev/null | grep -vF "artisan schedule:run" || true; echo "$LINHA" ) | crontab -

echo "==> HTTPS (certificado grátis Let's Encrypt, renova sozinho)"
IP_VPS="$(curl -s4 https://api.ipify.org || true)"
IP_DNS="$(getent ahostsv4 "$DOMINIO" | awk 'NR==1 {print $1}' || true)"
if [ -n "$IP_VPS" ] && [ "$IP_VPS" = "$IP_DNS" ]; then
    sudo certbot --nginx -d "$DOMINIO" --non-interactive --agree-tos "${CONTATO[@]}" --redirect
    echo
    echo "Pronto: https://${DOMINIO}/admin  (PDV: https://${DOMINIO}/pdv)"
else
    echo "!! ${DOMINIO} ainda não aponta para este VPS (DNS: ${IP_DNS:-nenhum}; VPS: ${IP_VPS:-?})."
    echo "!! Ajuste o DNS (docs/09-servidor-vps.md, passo 4), espere alguns minutos e rode:"
    echo "   sudo certbot --nginx -d ${DOMINIO} --non-interactive --agree-tos ${CONTATO[*]} --redirect"
    echo "   (como root, se o sudo sem senha já tiver saído)"
fi

# Fim da instalação: o sudo sem senha volta a ser só o reload do PHP (preparar.sh)
sudo rm -f /etc/sudoers.d/olivia-instalacao
