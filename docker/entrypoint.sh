#!/bin/sh
set -e

# Fix Laravel writable dirs (bind-mount from host often blocks www-data)
fix_permissions() {
    mkdir -p \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache

    if [ "$(id -u)" = "0" ]; then
        chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
        chmod -R ug+rwx storage bootstrap/cache 2>/dev/null || true
    fi
}

fix_permissions

if [ -f composer.json ] && [ ! -f vendor/autoload.php ]; then
    composer install --no-interaction --prefer-dist
    if [ "$(id -u)" = "0" ]; then
        chown -R www-data:www-data vendor 2>/dev/null || true
    fi
fi

if [ -f artisan ] && [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    if [ "$(id -u)" = "0" ]; then
        su -s /bin/sh www-data -c "php artisan migrate --force --no-interaction" || true
    else
        php artisan migrate --force --no-interaction || true
    fi
fi

exec docker-php-entrypoint "$@"
