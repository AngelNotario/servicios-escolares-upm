SHELL := /bin/bash
COMPOSE := docker compose

.DEFAULT_GOAL := help

help: ## Muestra esta ayuda
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN{FS=":.*?## "}{printf "  \033[36m%-14s\033[0m %s\n", $$1, $$2}'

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
	docker run --rm -it -v "$(PWD)/src:/app" -w /app node:22-alpine sh -c "npm ci && npm run build"

ca: ## Exporta el certificado raíz de Caddy a ./caddy-root.crt
	$(COMPOSE) cp caddy:/data/caddy/pki/authorities/local/root.crt ./caddy-root.crt
	@echo "Instalado en: $(PWD)/caddy-root.crt"

db-backup: ## Respalda PostgreSQL en ./backups/
	@mkdir -p backups
	docker exec escolares-db-1 pg_dump -U escolares -d escolares | gzip > backups/escolares-$$(date +%Y%m%d-%H%M%S).sql.gz
	@ls -lh backups | tail -3
