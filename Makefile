SHELL := /bin/bash
COMPOSE := docker compose
DEV := docker compose -f docker-compose.dev.yml

.DEFAULT_GOAL := help

help: ## Muestra esta ayuda
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN{FS=":.*?## "}{printf "  \033[36m%-14s\033[0m %s\n", $$1, $$2}'

# --- servidor ---------------------------------------------------------------

up: ## Levanta la pila (construye la imagen)
	$(COMPOSE) up -d --build

down: ## Baja la pila (conserva los datos)
	$(COMPOSE) down

restart: ## Reinicia la pila
	$(COMPOSE) restart

ps: ## Estado de los contenedores
	$(COMPOSE) ps

logs: ## Logs en vivo (todas las piezas)
	$(COMPOSE) logs -f --tail=100

logs-app: ## Logs del contenedor app
	$(COMPOSE) logs -f --tail=100 app

shell: ## Shell dentro del contenedor app
	$(COMPOSE) exec app sh

artisan: ## Ejecuta artisan, p. ej. make artisan CMD="route:list"
	$(COMPOSE) exec app php artisan $(CMD)

migrate: ## Corre las migraciones
	$(COMPOSE) exec app php artisan migrate --force

fresh: ## Recrea la base desde cero (borra datos)
	$(COMPOSE) exec app php artisan migrate:fresh --force

psql: ## Consola de PostgreSQL
	$(COMPOSE) exec db psql -U escolares -d escolares

assets: ## Compila assets con Node (Vite)
	docker run --rm -u "$(shell id -u):$(shell id -g)" -e HOME=/tmp -e npm_config_cache=/tmp/.npm \
		-v "$(PWD)/src:/app" -w /app node:22-alpine \
		sh -c "npm install --no-audit --no-fund && npm run build"

ca: ## Exporta el certificado raíz de Caddy a ./caddy-root.crt
	$(COMPOSE) cp caddy:/data/caddy/pki/authorities/local/root.crt ./caddy-root.crt
	@echo "Instalado en: $(PWD)/caddy-root.crt"

db-backup: ## Respalda PostgreSQL en ./backups/
	@mkdir -p backups
	docker exec escolares-db-1 pg_dump -U escolares -d escolares | gzip > backups/escolares-$$(date +%Y%m%d-%H%M%S).sql.gz
	@ls -lh backups | tail -3

# --- despliegue -------------------------------------------------------------

deploy: ## Trae origin/main y despliega (lo mismo que hace el timer)
	./deploy.sh

deploy-force: ## Redespliega el commit actual aunque no haya cambios
	./deploy.sh --force

deploy-status: ## Últimas corridas del despliegue automático
	journalctl -u escolares-deploy.service --no-pager -n 40

# --- desarrollo local (laptop del alumno) -----------------------------------

dev: ## Levanta el entorno local en http://localhost:8000
	$(DEV) up -d --build

dev-init: ## Primera vez: APP_KEY, tablas y assets
	$(DEV) exec app php artisan key:generate
	$(DEV) exec app php artisan migrate --force
	$(MAKE) assets

dev-down: ## Apaga el entorno local (conserva la base)
	$(DEV) down

dev-reset: ## Borra la base local y la recrea
	$(DEV) down -v
	$(DEV) up -d --build
	$(DEV) exec app php artisan migrate --force

dev-logs: ## Logs del entorno local
	$(DEV) logs -f --tail=100 app

dev-shell: ## Shell en el contenedor local
	$(DEV) exec app sh

# --- calidad ----------------------------------------------------------------

test: ## Pruebas (PHPUnit) en la base escolares_testing (se crea si falta)
	@$(DEV) exec -T db psql -U escolares -d escolares -tAc "SELECT 1 FROM pg_database WHERE datname='escolares_testing'" | grep -q 1 \
		|| $(DEV) exec -T db createdb -U escolares escolares_testing
	$(DEV) exec -T app php artisan test

lint: ## Formatea el código con Pint
	$(DEV) exec -T app ./vendor/bin/pint

lint-check: ## Verifica el estilo sin modificar
	$(DEV) exec -T app ./vendor/bin/pint --test
