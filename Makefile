.PHONY: up down logs composer-install migrate seed test-bootstrap test-backend frontend-install frontend-build frontend-dev e2e-install e2e release-check api-doc-check bootstrap

up:
	docker compose up -d --build

down:
	docker compose down

logs:
	docker compose logs -f

composer-install:
	docker compose exec php composer install

migrate:
	docker compose exec php php bin/console doctrine:migrations:migrate --no-interaction

seed:
	docker compose exec php php bin/console doctrine:fixtures:load --no-interaction

test-bootstrap:
	docker compose exec php php vendor/bin/phpunit tests/BootstrapTest.php

test-backend:
	docker compose exec php php vendor/bin/phpunit

frontend-install:
	docker compose exec frontend npm install

frontend-build: frontend-install
	docker compose exec frontend npm run build

frontend-dev:
	docker compose exec frontend npm run dev

e2e-install: frontend-install
	docker compose exec frontend npx playwright install chromium

e2e: frontend-install e2e-install
	docker compose exec frontend npm run e2e

release-check: composer-install migrate seed test-backend frontend-install frontend-build e2e-install e2e

api-doc-check:
	docker compose exec php sh -lc "php bin/console debug:router | grep -E 'api_doc|swagger'"

bootstrap: up composer-install migrate seed frontend-install test-bootstrap
