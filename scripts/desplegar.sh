#!/usr/bin/env bash
# Despliegue en el CT de producción (S2-04). Lo ejecuta el runner como usuario «servicios».
# Uso: scripts/desplegar.sh <sha-del-commit>
set -euo pipefail

APP_DIR="/opt/servicios-escolares/app"
SHA="${1:?Falta el SHA del commit a desplegar}"

cd "$APP_DIR"

echo "==> Modo mantenimiento"
php artisan down --retry=15 || true

trap 'echo "!! Falló el despliegue; la app sigue en mantenimiento. Revisar y ejecutar: php artisan up"' ERR

echo "==> Código $SHA"
git fetch --quiet origin main
git checkout --quiet --force "$SHA"

echo "==> Dependencias"
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-progress
npm ci --no-audit --no-fund
npm run build

echo "==> Migraciones (usuario dueño del esquema)"
php artisan migrate --force --database=pgsql_migraciones
php artisan db:seed --class=RolesPermisosSeeder --force

echo "==> Cachés"
php artisan optimize
php artisan queue:restart || true

echo "==> Arriba"
php artisan up
trap - ERR
echo "Despliegue de $SHA terminado."
