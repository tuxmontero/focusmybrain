#!/bin/sh
set -eu

APP_BASE_DIR="${APP_BASE_DIR:-/var/www/html}"
DATA_DIR="${DATA_DIR:-/data}"
PUID="${PUID:-1000}"
PGID="${PGID:-1000}"
DB_FILE="$DATA_DIR/database/database.sqlite"

log() {
    printf '[focusmybrain] %s\n' "$*"
}

log "inicializando (PUID=$PUID, PGID=$PGID)"

# El contenedor arranca como root sólo para preparar permisos; PHP-FPM y NGINX
# corren como www-data (remapeado a PUID/PGID).
if [ "$(id -u)" -eq 0 ]; then
    if command -v groupmod >/dev/null 2>&1 && [ "$(id -g www-data)" != "$PGID" ]; then
        groupmod -g "$PGID" www-data || log "aviso: no se pudo cambiar el GID de www-data"
    fi

    if command -v usermod >/dev/null 2>&1 && [ "$(id -u www-data)" != "$PUID" ]; then
        usermod -u "$PUID" www-data || log "aviso: no se pudo cambiar el UID de www-data"
    fi
fi

mkdir -p \
    "$DATA_DIR/database" \
    "$DATA_DIR/logs" \
    "$APP_BASE_DIR/storage/app/public" \
    "$APP_BASE_DIR/storage/framework/cache/data" \
    "$APP_BASE_DIR/storage/framework/sessions" \
    "$APP_BASE_DIR/storage/framework/views" \
    "$APP_BASE_DIR/storage/logs" \
    "$APP_BASE_DIR/bootstrap/cache"

if [ ! -f "$DB_FILE" ]; then
    touch "$DB_FILE"
    log "database.sqlite creada"
fi

chown -R "$PUID:$PGID" \
    "$DATA_DIR/database" \
    "$DATA_DIR/logs" \
    "$APP_BASE_DIR/storage" \
    "$APP_BASE_DIR/bootstrap/cache"

chmod 775 "$DATA_DIR/database" "$DATA_DIR/logs"
chmod 664 "$DB_FILE"

# APP_KEY: si no viene por entorno, se genera una sola vez y se persiste en
# ./data/storage (bind mount), de modo que sobreviva a recrear el contenedor.
KEY_FILE="$APP_BASE_DIR/storage/app/app-key"

if [ -z "${APP_KEY:-}" ]; then
    if [ ! -s "$KEY_FILE" ]; then
        (umask 077; php -r 'echo "base64:".base64_encode(random_bytes(32)), PHP_EOL;' > "$KEY_FILE")
        chown "$PUID:$PGID" "$KEY_FILE"
        log "APP_KEY generada en data/storage/app-key"
    fi

    APP_KEY="$(tr -d '\r\n' < "$KEY_FILE")"
    export APP_KEY
fi

cd "$APP_BASE_DIR"

# Limpia cachés de una ejecución anterior antes de leer el entorno actual.
php artisan config:clear --no-interaction
php artisan route:clear --no-interaction
php artisan view:clear --no-interaction
php artisan event:clear --no-interaction

php artisan migrate --force --no-interaction
php artisan focus:ensure-admin --no-interaction
php artisan focus:seed-demo --no-interaction
php artisan storage:link --force --no-interaction
php artisan optimize --no-interaction
php artisan filament:optimize --no-interaction

chown -R "$PUID:$PGID" \
    "$APP_BASE_DIR/storage" \
    "$APP_BASE_DIR/bootstrap/cache"

log "listo: http://localhost:${APP_PORT:-8080}"
