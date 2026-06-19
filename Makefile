.PHONY: up down build logs migrate test test-front

up:
	docker compose up -d --build

down:
	docker compose down

build:
	docker compose build

logs:
	docker compose logs -f

migrate:
	docker compose exec backend php yii migrate --interactive=0

test:
	cd backend && composer install -q && php vendor/bin/phpunit --colors=always

test-front:
	cd frontend && npm run type-check
