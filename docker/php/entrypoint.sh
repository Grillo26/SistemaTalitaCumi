#!/bin/sh
set -eu

cd /var/www/html

# Evita cachés de paquetes generados con otro vendor/.
rm -f bootstrap/cache/*.php

# ---------------------------------------------------------------------------
# .env y APP_KEY
# ---------------------------------------------------------------------------
if [ ! -f .env ]; then
    cp .env.example .env
fi

if ! grep -qE '^APP_KEY=base64:' .env; then
    echo "[talitacumi] Generando APP_KEY..."
    php artisan key:generate --force
fi

# ---------------------------------------------------------------------------
# Permisos de escritura en el bind mount
# ---------------------------------------------------------------------------
mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chmod -R ug+rwX storage bootstrap/cache 2>/dev/null || true

# ---------------------------------------------------------------------------
# Dependencias PHP (volumen vendor vacío en el primer arranque)
# ---------------------------------------------------------------------------
if [ ! -f vendor/autoload.php ]; then
    echo "[talitacumi] vendor/ vacío; ejecutando composer install..."
    composer install \
        --prefer-dist \
        --no-interaction \
        --no-progress \
        --optimize-autoloader
fi

# ---------------------------------------------------------------------------
# Migraciones, seed y storage link (idempotentes)
# ---------------------------------------------------------------------------
attempt=0
until php artisan migrate --force; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 5 ]; then
        echo "[talitacumi] No se pudieron ejecutar las migraciones." >&2
        exit 1
    fi
    echo "[talitacumi] Reintentando migraciones ($attempt/5)..." >&2
    sleep 2
done

if [ "${SEED_DATABASE:-false}" = "true" ]; then
    php artisan db:seed --force || true
fi

if [ ! -L public/storage ]; then
    php artisan storage:link --force || true
fi

# Enlace relativo: válido dentro del contenedor y en el bind mount del host.
if [ -L public/storage ] && [ "$(readlink public/storage)" != "../storage/app/public" ]; then
    ln -sfn ../storage/app/public public/storage
fi

echo "[talitacumi] Iniciando: $*"
exec "$@"
