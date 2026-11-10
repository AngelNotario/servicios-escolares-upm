#!/usr/bin/env bash
# ---------------------------------------------------------------------------
# Despliegue del entorno de pruebas de Servicios Escolares.
#
#   ./deploy.sh            # trae origin/main y despliega si hay cambios
#   ./deploy.sh --force    # redespliega el mismo commit
#
# Lo llama el timer escolares-deploy.timer cada 3 minutos; a mano funciona
# igual. Nunca edites los archivos en el servidor: cualquier cambio local
# aborta el despliegue a propósito.
# ---------------------------------------------------------------------------
set -euo pipefail

cd "$(dirname "$(readlink -f "$0")")"
BRANCH="${DEPLOY_BRANCH:-main}"
COMPOSE=(docker compose)
FORCE=0

for arg in "$@"; do
  case "$arg" in
    --force) FORCE=1 ;;
    -h|--help) sed -n '2,9p' "$0"; exit 0 ;;
    *) echo "argumento desconocido: $arg" >&2; exit 2 ;;
  esac
done

log() { printf '[deploy %s] %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*"; }
die() { log "ERROR: $*"; exit 1; }

# Un solo despliegue a la vez (el timer y una corrida manual pueden coincidir).
exec 9>/var/lock/escolares-deploy.lock
flock -n 9 || { log "ya hay un despliegue en curso, salgo"; exit 0; }

git remote get-url origin >/dev/null 2>&1 \
  || die "no hay remoto 'origin'; configura el repo y vuelve a intentar (docs/desarrollo.md)"

if [ -n "$(git status --porcelain)" ]; then
  die "el árbol de trabajo tiene cambios locales; el servidor no se edita a mano:
$(git status --short)"
fi

PREV="$(git rev-parse HEAD)"
log "revisando origin/$BRANCH (local en ${PREV:0:7})"
git fetch --prune --quiet origin || die "no se pudo hacer git fetch (¿llave de despliegue?)"
TARGET="$(git rev-parse --verify "origin/$BRANCH" 2>/dev/null)" || die "no existe origin/$BRANCH"

if [ "$PREV" = "$TARGET" ] && [ "$FORCE" -eq 0 ]; then
  log "sin cambios: ya está en ${TARGET:0:7}"
  exit 0
fi

CHANGED="$(git diff --name-only "$PREV" "$TARGET" || true)"
touched() { printf '%s\n' "$CHANGED" | grep -qE "$1"; }
changed_any() {
  [ -z "$CHANGED" ] && return 0
  touched "$1"
}

log "desplegando ${PREV:0:7} → ${TARGET:0:7}"
git merge --ff-only --quiet "$TARGET" \
  || die "origin/$BRANCH no desciende de HEAD (¿commits hechos en el servidor?)"

# --- imagen / compose -------------------------------------------------------
if [ "$FORCE" -eq 1 ] || changed_any '(^|/)docker/|^docker-compose\.yml$'; then
  log "imagen o compose cambiaron: reconstruyo"
  "${COMPOSE[@]}" up -d --build
else
  "${COMPOSE[@]}" up -d
fi

# --- dependencias PHP -------------------------------------------------------
if [ "$FORCE" -eq 1 ] || changed_any '^src/composer\.(json|lock)$'; then
  log "composer install"
  "${COMPOSE[@]}" exec -T app composer install --no-interaction --prefer-dist --no-progress
fi

# --- migraciones ------------------------------------------------------------
log "migraciones"
"${COMPOSE[@]}" exec -T app php artisan migrate --force

# --- assets -----------------------------------------------------------------
if [ "$FORCE" -eq 1 ] || changed_any '^src/package(-lock)?\.json$|^src/resources/.*\.(css|js)$|^src/vite\.config\.js$'; then
  log "compilando assets (Vite)"
  ./node-build.sh
fi

# --- cachés y workers -------------------------------------------------------
"${COMPOSE[@]}" exec -T app php artisan optimize:clear >/dev/null
"${COMPOSE[@]}" restart queue scheduler >/dev/null
log "cachés limpias y workers reiniciados"

# --- humo -------------------------------------------------------------------
humo() {
  "${COMPOSE[@]}" exec -T app php artisan about --only=environment >/dev/null 2>&1 || return 1
  "${COMPOSE[@]}" exec -T app php artisan migrate:status >/dev/null 2>&1 || return 1
  return 0
}

if humo; then
  log "OK: ${TARGET:0:7} desplegado y la aplicación responde"
  exit 0
fi

# --- reversión --------------------------------------------------------------
log "el humo falló; revierto el código a ${PREV:0:7}"
git reset --hard --quiet "$PREV"
"${COMPOSE[@]}" up -d --build >/dev/null 2>&1 || true
"${COMPOSE[@]}" exec -T app php artisan optimize:clear >/dev/null 2>&1 || true
"${COMPOSE[@]}" restart queue scheduler >/dev/null 2>&1 || true
log "código revertido. OJO: las migraciones NO se revierten solas."
log "revisa 'make psql' y, si la migración nueva dejó la base a medias,"
log "'make artisan CMD=\"migrate:rollback --step=1\"' y corrige el commit."
exit 1
