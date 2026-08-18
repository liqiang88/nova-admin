#!/bin/sh
set -eu

APP_DEBUG="${APP_DEBUG:-false}"
DB_HOST="${DB_HOST:-mysql}"
DB_PORT="${DB_PORT:-3306}"
DB_NAME="${DB_NAME:-nova_admin}"
DB_USER="${DB_USER:-nova}"
DB_PASS="${DB_PASS:-}"
JWT_SECRET="${JWT_SECRET:-nova-admin-jwt-secret-change-me-please-use-32bytes+}"
JWT_TTL="${JWT_TTL:-7200}"

cat > /var/www/html/.env <<EOF
APP_DEBUG = ${APP_DEBUG}

DB_TYPE = mysql
DB_HOST = ${DB_HOST}
DB_NAME = ${DB_NAME}
DB_USER = ${DB_USER}
DB_PASS = ${DB_PASS}
DB_PORT = ${DB_PORT}
DB_CHARSET = utf8mb4
DB_PREFIX =

DEFAULT_LANG = zh-cn

JWT_SECRET = ${JWT_SECRET}
JWT_TTL = ${JWT_TTL}
EOF

mkdir -p /var/www/html/runtime/log \
         /var/www/html/runtime/cache \
         /var/www/html/public/storage

chown -R www-data:www-data /var/www/html/runtime /var/www/html/public/storage
chmod -R u+rwX,go+rX /var/www/html/runtime /var/www/html/public/storage

exec docker-php-entrypoint "$@"
