DOCKER_COMPOSE := $(shell command -v docker-compose 2>/dev/null && echo "docker-compose" || echo "docker compose")
APP = $(DOCKER_COMPOSE) exec -t app

up:
	$(DOCKER_COMPOSE) up -d

start:
	$(DOCKER_COMPOSE) up --build -d

down:
	$(DOCKER_COMPOSE) down

app-bash:
	$(DOCKER_COMPOSE) exec -t app bash

cc:
	$(APP) php bin/console cache:clear

migrate:
	$(APP) php bin/console doctrine:migrations:migrate --no-interaction

parse:
	$(APP) bash -c "php bin/console app:parse-invoices data/invoices_*"

install:
	$(APP) composer install

update:
	$(APP) composer update

test:
	$(APP) php vendor/bin/phpunit tests/Unit
