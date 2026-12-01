# Executables (local)
DOCKER_COMP = docker compose

# Docker containers
PHP_CONT = $(DOCKER_COMP) exec php

# Executables
PHP      = $(PHP_CONT) php
COMPOSER = $(PHP_CONT) composer
SYMFONY  = $(PHP) bin/console
NPM      = $(PHP_CONT) npm

.PHONY: help build up start down logs sh bash composer vendor sf test npm-install npm-build npm-watch npm-dev migrate migration test test-db check check-schema media-init media-check assets

## —— 🎵 🐳 The Symfony Docker Makefile 🐳 🎵 ——————————————————————————————————
help: ## Outputs this help screen
	@grep -E '(^[a-zA-Z0-9\./_-]+:.*?##.*$$)|(^##)' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}{printf "\033[32m%-30s\033[0m %s\n", $$1, $$2}' | sed -e 's/\[32m##/[33m/'

## —— Docker 🐳 ————————————————————————————————————————————————————————————————

build: ## Builds the Docker images
	@$(DOCKER_COMP) build

up: ## Start the docker hub in detached mode and init the S3 bucket
	$(DOCKER_COMP) up -d --remove-orphans
	@$(DOCKER_COMP) exec -T php php bin/console app:media:storage || \
		echo "S3 init skipped — run 'make media-init' after composer install"
	@$(MAKE) assets

start: ## Full project bootstrap: docker, deps, assets, migrations
	@$(MAKE) build
	@$(MAKE) up
	@$(MAKE) composer
	@$(MAKE) npm-install
	@$(MAKE) npm-build
	@$(MAKE) migrate
	@$(MAKE) media-init

down: ## Stop the docker hub
	@$(DOCKER_COMP) down --remove-orphans

logs: ## Show live logs
	@$(DOCKER_COMP) logs --tail=0 --follow

sh: ## Connect to the container
	@$(PHP_CONT) sh

bash: ## Connect to the container via bash so up and down arrows go to previous commands
	@$(PHP_CONT) bash

assets: ## Install node modules and build frontend assets on first run
	@if [ ! -d node_modules ]; then $(MAKE) npm-install; fi
	@if [ ! -f public/build/manifest.json ]; then $(MAKE) npm-build; fi

## —— Composer 🧙 ——————————————————————————————————————————————————————————————

composer: ## Install composer dependencies
	@$(COMPOSER) install

## —— Symfony 🎵 ———————————————————————————————————————————————————————————————
sf: ## List all Symfony commands or pass the parameter "c=" to run a given command, example: make sf c=about
	@$(eval c ?=)
	@$(SYMFONY) $(c)

cc: c=c:c ## Clear the cache
cc: sf

test: ## Runs the test suite (creates and migrates the test DB if needed)
	@$(DOCKER_COMP) up -d php
	@$(DOCKER_COMP) exec -T php sh -c 'php bin/console doctrine:database:create --env=test --if-not-exists && php bin/console doctrine:migrations:migrate --env=test --no-interaction --allow-no-migration && php bin/console cache:clear --env=test --no-warmup && php bin/phpunit'

test-db: ## Recreates the test database from scratch and runs migrations
	@$(DOCKER_COMP) exec -T php php bin/console doctrine:database:drop --env=test --force --if-exists
	@$(DOCKER_COMP) exec -T php php bin/console doctrine:database:create --env=test
	@$(DOCKER_COMP) exec -T php php bin/console doctrine:migrations:migrate --env=test --no-interaction

## —— Static analysis 🔍 ————————————————————————————————————————————————————————

check: ## Run static analysis (lint, CS Fixer, PHPStan, Deptrac, Rector, require-checker)
	@$(DOCKER_COMP) exec -T php composer check

check-schema: ## Validate Doctrine mapping and pending migrations (needs a database)
	@$(DOCKER_COMP) exec -T php composer check:schema

## —— Npm 🎵 ———————————————————————————————————————————————————————————————
npm-install: ## Install node modules
	@ $(NPM) install

npm-build: ## Run npm build
	@ $(NPM) run build

npm-watch: ## Run dev --watch if doesn't work use export NODE_OPTIONS=--openssl-legacy-provider
	@ $(NPM) run watch

npm-dev: ## Run npm dev
	@ $(NPM) run dev

migrate:
	@$(SYMFONY) doctrine:migrations:migrate --no-interaction

migration:
	@$(SYMFONY) make:migration --no-interaction

media-init:
	@$(SYMFONY) app:media:storage

media-check:
	@$(SYMFONY) app:media:storage --check
