PORT ?= 8000

setup: install

install:
	composer install
	npm ci
	npm run build

build: install

start:
	PHP_CLI_SERVER_WORKERS=5 php -S 0.0.0.0:$(PORT) -t public

lint:
	composer exec --verbose phpcs -- --standard=PSR12 public src

watch:
	npm run dev