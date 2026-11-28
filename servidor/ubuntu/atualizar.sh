#!/usr/bin/env bash
# Atualiza a Olívia no Ubuntu: backup, código novo, dependências, banco e caches.
# Uso (na pasta do projeto, com o usuário normal):  bash servidor/ubuntu/atualizar.sh
set -euo pipefail

PASTA="$(cd "$(dirname "$0")/../.." && pwd)"
cd "$PASTA"
PHP_VERSAO="${PHP_VERSAO:-8.4}"

if [ -f database/database.sqlite ] && [ -d vendor ]; then
    echo "==> Backup do banco"
    php artisan olivia:backup
fi

# Com o código num repositório remoto (GitHub), puxa a versão nova; sem remoto, o código já foi copiado
if git remote get-url origin >/dev/null 2>&1; then
    echo "==> Código novo (git pull)"
    git pull --ff-only
fi

echo "==> Dependências"
composer install --no-dev --optimize-autoloader --no-interaction

echo "==> Banco"
php artisan migrate --force

echo "==> Caches"
php artisan optimize:clear >/dev/null
php artisan optimize
php artisan filament:optimize

echo "==> Recarregando o PHP"
sudo systemctl reload "php${PHP_VERSAO}-fpm"

echo "Pronto."
