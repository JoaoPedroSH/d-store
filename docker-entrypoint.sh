#!/bin/sh
set -eu
cd /var/www/html
: "${APP_KEY:?Defina APP_KEY no Dokploy}"
: "${APP_URL:?Defina APP_URL no Dokploy}"
case "$APP_URL" in
    https://*) ;;
    *) echo 'Use uma APP_URL com HTTPS.' >&2; exit 1 ;;
esac
chown www-data:www-data storage/app/public
su -s /bin/sh www-data -c 'php artisan migrate --force --no-interaction'
if [ "${INICIALIZAR_LOJA:-false}" = true ]; then
    su -s /bin/sh www-data -c 'php artisan db:seed --force --no-interaction'
fi
unset ADMIN_SENHA ADMIN_EMAIL
su -s /bin/sh www-data -c 'php artisan optimize --no-interaction'
exec docker-php-entrypoint "$@"
