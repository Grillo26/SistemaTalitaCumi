SHELL := /bin/bash
DC := docker compose

.PHONY: up down stop restart ps logs shell artisan composer npm migrate seed fresh test build type-check docs-db

up: ## Construye y levanta todo el stack
	$(DC) up -d --build

down: ## Detiene y elimina los contenedores (conserva la BD)
	$(DC) down

stop: ## Detiene los contenedores sin eliminarlos
	$(DC) stop

restart: ## Reinicia los contenedores
	$(DC) restart

ps: ## Estado de los servicios
	$(DC) ps

logs: ## Logs en vivo (make logs S=app)
	$(DC) logs -f $(S)

shell: ## Shell dentro del contenedor app
	$(DC) exec app sh

artisan: ## php artisan (make artisan ARGS="route:list")
	$(DC) exec app php artisan $(ARGS)

composer: ## composer (make composer ARGS="require paquete")
	$(DC) exec app composer $(ARGS)

npm: ## npm dentro del contenedor vite (make npm ARGS="install paquete")
	$(DC) exec vite npm $(ARGS)

migrate: ## Ejecuta migraciones
	$(DC) exec app php artisan migrate

seed: ## Ejecuta los seeders
	$(DC) exec app php artisan db:seed

fresh: ## Recrea la BD y siembra datos
	$(DC) exec app php artisan migrate:fresh --seed

test: ## Ejecuta la suite de pruebas
	$(DC) exec app php artisan test

build: ## Build de producción del frontend
	$(DC) run --rm vite npm run build

type-check: ## Verificación de TypeScript
	$(DC) exec vite npm run type-check

docs-db: ## Regenera el visor docs/database.html desde docs/database.md
	python3 scripts/build-db-docs.py
