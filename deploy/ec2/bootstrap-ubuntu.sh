#!/usr/bin/env bash

set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/constructionpos}"
PHP_VERSION="${PHP_VERSION:-8.3}"
SITE_NAME="${SITE_NAME:-constructionpos}"
NGINX_CONF_SOURCE="${NGINX_CONF_SOURCE:-$APP_DIR/deploy/nginx/constructionpos.conf}"
NGINX_CONF_TARGET="/etc/nginx/sites-available/${SITE_NAME}"

if [[ "${EUID}" -ne 0 ]]; then
    echo "Run this script as root or with sudo."
    exit 1
fi

apt-get update
apt-get install -y nginx unzip curl git composer mysql-server \
    "php${PHP_VERSION}" \
    "php${PHP_VERSION}-cli" \
    "php${PHP_VERSION}-fpm" \
    "php${PHP_VERSION}-mysql" \
    "php${PHP_VERSION}-mbstring" \
    "php${PHP_VERSION}-xml" \
    "php${PHP_VERSION}-curl" \
    "php${PHP_VERSION}-intl" \
    "php${PHP_VERSION}-zip" \
    "php${PHP_VERSION}-gd"

mkdir -p "$APP_DIR"
mkdir -p "$APP_DIR/writable/session"
mkdir -p "$APP_DIR/writable/cache"
mkdir -p "$APP_DIR/writable/logs"
mkdir -p "$APP_DIR/writable/uploads"

chown -R www-data:www-data "$APP_DIR/writable"
find "$APP_DIR/writable" -type d -exec chmod 775 {} \;
find "$APP_DIR/writable" -type f -exec chmod 664 {} \;

cp "$NGINX_CONF_SOURCE" "$NGINX_CONF_TARGET"
ln -sf "$NGINX_CONF_TARGET" "/etc/nginx/sites-enabled/${SITE_NAME}"
rm -f /etc/nginx/sites-enabled/default

phpenmod mbstring xml curl intl zip gd mysqli
systemctl enable mysql
systemctl enable "php${PHP_VERSION}-fpm"
systemctl enable nginx
systemctl restart mysql
nginx -t
systemctl restart "php${PHP_VERSION}-fpm"
systemctl restart nginx

echo "Bootstrap complete."
echo "Next steps:"
echo "1. Copy .env.production.example to .env and fill in real values."
echo "2. Run mysql_secure_installation and create the application database/user if MySQL is local."
echo "3. Run composer install --no-dev --optimize-autoloader in $APP_DIR."
echo "4. Run php spark key:generate, php spark migrate --all, and any needed seeders."
