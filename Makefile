DOCKER_COMPOSE ?= docker compose
APP_SERVICE ?= app

.PHONY: help setup up down logs shell migrate seed test check format

help:
	@printf "%s\n" "Commands:"
	@printf "%s\n" "  make setup    Build and start project from scratch"
	@printf "%s\n" "  make up       Start containers"
	@printf "%s\n" "  make down     Stop containers"
	@printf "%s\n" "  make logs     Follow logs"
	@printf "%s\n" "  make shell    Open app shell"
	@printf "%s\n" "  make migrate  Run migrations"
	@printf "%s\n" "  make seed     Create demo user"
	@printf "%s\n" "  make test     Run tests"
	@printf "%s\n" "  make check    Run style, PHPStan and tests"
	@printf "%s\n" "  make format   Format code"

setup:
	test -f .env || cp .env.example .env
	$(DOCKER_COMPOSE) build
	$(DOCKER_COMPOSE) run --rm $(APP_SERVICE) composer install
	$(DOCKER_COMPOSE) run --rm $(APP_SERVICE) php artisan key:generate
	$(DOCKER_COMPOSE) up -d pgsql
	$(DOCKER_COMPOSE) run --rm $(APP_SERVICE) php artisan migrate --force
	$(DOCKER_COMPOSE) up -d app queue scheduler

up:
	$(DOCKER_COMPOSE) up -d

down:
	$(DOCKER_COMPOSE) down

logs:
	$(DOCKER_COMPOSE) logs -f

shell:
	$(DOCKER_COMPOSE) exec $(APP_SERVICE) sh

migrate:
	$(DOCKER_COMPOSE) run --rm $(APP_SERVICE) php artisan migrate

seed:
	$(DOCKER_COMPOSE) run --rm $(APP_SERVICE) php artisan db:seed --force

test:
	$(DOCKER_COMPOSE) run --rm $(APP_SERVICE) composer test

check:
	$(DOCKER_COMPOSE) run --rm $(APP_SERVICE) composer check

format:
	$(DOCKER_COMPOSE) run --rm $(APP_SERVICE) composer format
