#!/usr/bin/env bash
# ---------------------------------------------------------------------------
# Instala y levanta el Sistema de Servicios Escolares (UPM) en Linux o macOS.
#
#   ./instalar.sh                 # verifica/instala Git y Docker, levanta todo
#   ./instalar.sh --sin-demo      # sin usuarios ni datos de demostración
#   ./instalar.sh --reiniciar     # borra la base local y la recrea
#   ./instalar.sh --sin-actualizar
#
# Es el equivalente de instalar.bat. Se puede ejecutar las veces que sea.
# ---------------------------------------------------------------------------
set -euo pipefail

SIN_DEMO=0; REINICIAR=0; ACTUALIZAR=1
for a in "$@"; do
  case "$a" in
    --sin-demo) SIN_DEMO=1 ;;
    --reiniciar) REINICIAR=1 ;;
    --sin-actualizar) ACTUALIZAR=0 ;;
    -h|--help) sed -n '2,11p' "$0"; exit 0 ;;
    *) echo "opción desconocida: $a" >&2; exit 2 ;;
  esac
done

paso() { printf '\n\033[36m==> %s\033[0m\n' "$*"; }
ok() { printf '    \033[32m[ok]\033[0m %s\n' "$*"; }
aviso() { printf '    \033[33m[!]\033[0m %s\n' "$*"; }
detener() { printf '\n    \033[31m[x]\033[0m %s\n' "$*"; exit 1; }
existe() { command -v "$1" >/dev/null 2>&1; }

SUDO=""; [ "$(id -u)" -ne 0 ] && existe sudo && SUDO="sudo"
cd "$(dirname "$(readlink -f "$0" 2>/dev/null || echo "$0")")"
[ -f docker-compose.dev.yml ] && [ -f src/artisan ] || detener "Ejecuta este script desde la raíz del repositorio."

paso "Git"
if ! existe git; then
  if existe apt-get; then $SUDO apt-get update -qq && $SUDO apt-get install -y -qq git
  elif existe dnf; then $SUDO dnf install -y -q git
  elif existe brew; then brew install git
  else detener "Instala Git y vuelve a ejecutar."; fi
fi
ok "$(git --version)"

paso "Docker"
if ! existe docker; then
  if [ "$(uname -s)" = "Linux" ]; then
    existe curl || { existe apt-get && $SUDO apt-get install -y -qq curl; }
    echo "    Instalando Docker Engine (get.docker.com)..."
    curl -fsSL https://get.docker.com | $SUDO sh
    $SUDO systemctl enable --now docker 2>/dev/null || true
    [ -n "$SUDO" ] && $SUDO usermod -aG docker "$USER" || true
  else
    detener "Instala Docker Desktop (https://www.docker.com/products/docker-desktop/), ábrelo y vuelve a ejecutar."
  fi
fi
DOCKER="docker"; docker info >/dev/null 2>&1 || DOCKER="$SUDO docker"
if ! $DOCKER info >/dev/null 2>&1; then
  [ "$(uname -s)" = "Darwin" ] && open -a Docker 2>/dev/null || $SUDO systemctl start docker 2>/dev/null || true
  for _ in $(seq 1 48); do $DOCKER info >/dev/null 2>&1 && break; sleep 5; done
  $DOCKER info >/dev/null 2>&1 || detener "Docker no arranca. Inícialo y vuelve a ejecutar."
fi
$DOCKER compose version >/dev/null 2>&1 || detener "Falta el plugin 'docker compose'. Actualiza Docker."
ok "Docker $($DOCKER version --format '{{.Server.Version}}'), compose $($DOCKER compose version --short)"
DC="$DOCKER compose -f docker-compose.dev.yml"

if [ "$ACTUALIZAR" -eq 1 ] && [ -d .git ]; then
  paso "Actualización"
  if [ "$(git rev-parse --abbrev-ref HEAD)" = "main" ] && [ -z "$(git status --porcelain)" ]; then
    git pull --ff-only && ok "$(git log -1 --format='%h %s')" || aviso "No se pudo actualizar; sigo con la versión local."
  else aviso "No actualizo (otra rama o cambios sin guardar)."; fi
fi

paso "Puertos"
libre() { ! (exec 3<>"/dev/tcp/127.0.0.1/$1") 2>/dev/null; }
if [ -n "$($DC ps -q app 2>/dev/null)" ]; then
  export ESCOLARES_PUERTO="$($DC port app 8000 | sed 's/.*://')"
  export ESCOLARES_PUERTO_BD="$($DC port db 5432 | sed 's/.*://')"
else
  for p in 8000 8080 8081 8090 8888; do libre "$p" && { export ESCOLARES_PUERTO=$p; break; }; done
  for p in 5433 5434 5435 55432; do libre "$p" && { export ESCOLARES_PUERTO_BD=$p; break; }; done
fi
[ -n "${ESCOLARES_PUERTO:-}" ] && [ -n "${ESCOLARES_PUERTO_BD:-}" ] || detener "No hay puertos libres."
URL="http://localhost:$ESCOLARES_PUERTO"
ok "Sistema en $URL · PostgreSQL en localhost:$ESCOLARES_PUERTO_BD"

paso "Contenedores (PHP 8.3 + PostgreSQL 16)"
[ -f src/.env ] || { cp src/.env.example src/.env; ok "src/.env creado"; }
[ "$REINICIAR" -eq 1 ] && { aviso "Borrando la base local..."; $DC down -v; }
$DC up -d --build
echo "    Esperando al servidor PHP (la primera vez instala dependencias)..."
for _ in $(seq 1 300); do curl -s -o /dev/null "$URL/up" && break; sleep 3; done
curl -s -o /dev/null "$URL/up" || { $DC logs --tail 40 app; detener "El contenedor app no respondió."; }
$DC exec -T app composer install --no-interaction --prefer-dist --no-progress
grep -q '^APP_KEY=base64:' src/.env || $DC exec -T app php artisan key:generate --force
$DC exec -T db psql -U escolares -d escolares -tAc "SELECT 1 FROM pg_database WHERE datname='escolares_testing'" | grep -q 1 \
  || $DC exec -T db createdb -U escolares escolares_testing
if [ "$REINICIAR" -eq 1 ]; then $DC exec -T app php artisan migrate:fresh --force; else $DC exec -T app php artisan migrate --force; fi
[ "$SIN_DEMO" -eq 1 ] || $DC exec -T app php artisan db:seed --force
ok "Base de datos lista"

paso "Estilos (Vite)"
if [ -f src/public/build/manifest.json ] && [ -z "$(find src/resources src/package.json src/vite.config.js -newer src/public/build/manifest.json -type f 2>/dev/null | head -1)" ]; then
  ok "Ya compilados"
else
  ./node-build.sh && ok "Compilados"
fi
$DC exec -T app php artisan optimize:clear >/dev/null

paso "Verificación"
for r in / /login /oferta; do
  c="$(curl -s -o /dev/null -w '%{http_code}' "$URL$r")"
  [ "$c" = "200" ] && ok "$r responde 200" || detener "$r responde $c"
done
printf '\n\033[32mListo: %s\033[0m\n' "$URL"
[ "$SIN_DEMO" -eq 1 ] || echo "Cuentas demo (contraseña password): admin@demo.test, control.escolar@demo.test, docente@demo.test, alumno@demo.test, aspirante@demo.test"
echo "Apagar: docker compose -f docker-compose.dev.yml down"
