SHELL := /bin/sh

.PHONY: up down build logs ps config smoke

up:
	docker compose up -d --build

down:
	docker compose down

build:
	docker compose build --no-cache

logs:
	docker compose logs -f --tail=100

ps:
	docker compose ps

config:
	docker compose config --quiet

smoke:
	bash scripts/smoke-test.sh
