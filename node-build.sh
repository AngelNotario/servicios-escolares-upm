#!/usr/bin/env bash
# Compila los assets de Vite dentro de un contenedor Node, sin instalar Node
# en el servidor ni en la laptop del alumno.
set -euo pipefail

cd "$(dirname "$(readlink -f "$0")")"

docker run --rm \
  -u "$(id -u):$(id -g)" \
  -e HOME=/tmp \
  -e npm_config_cache=/tmp/.npm \
  -v "$PWD/src:/app" \
  -w /app \
  node:22-alpine \
  sh -c 'npm install --no-audit --no-fund && npm run build'
