# Configuration
NPMFILE := package.json
COMPOSERFILE := composer.json
VITEFILE := vite.config.mjs
DEPLOY := Envoy.blade.php
DOTENV := .env

# Tasks
all: install
install: npm composerinstall generatekey storagelink githooks
update: npmupdate composerupdate
status: npmcheck
build: vitedev
buildproduction: viteprod
deploy: install buildproduction runtests envoy
deployproduction: install buildproduction runtests envoyproduction

# Commands
npm: $(NPMFILE)
	npm install

generatekey: $(DOTENV)
	php artisan key:generate

storagelink: $(COMPOSERFILE)
	php artisan storage:link

githooks:
	git config core.hooksPath hooks

composerinstall: $(COMPOSERFILE)
	composer update --lock --prefer-dist --no-interaction

composerinstalldev: $(COMPOSERFILE)
	composer install --prefer-dist --optimize-autoloader --no-interaction

composerinstallproduction: $(COMPOSERFILE)
	composer install --prefer-dist --no-dev --optimize-autoloader --classmap-authoritative --no-interaction

vitedev: $(VITEFILE)
	npm run development

viteprod: $(VITEFILE)
	npm run production

watch: $(VITEFILE)
	npm run watch

npmupdate: $(NPMFILE)
	npm update

composerupdate: $(COMPOSERFILE)
	composer update

npmcheck: $(NPMFILE)
	npm outdated

runtests: $(COMPOSERFILE)
	php artisan view:clear
	php artisan config:clear
	php artisan test

phplint: $(COMPOSERFILE)
	./vendor/bin/pint

phplintdry: $(COMPOSERFILE)
	./vendor/bin/pint --test -v

phpstan: $(COMPOSERFILE)
	./vendor/bin/phpstan clear-result-cache
	./vendor/bin/phpstan analyse --memory-limit=512M

phpstandry: $(COMPOSERFILE)
	./vendor/bin/phpstan clear-result-cache
	./vendor/bin/phpstan analyse --memory-limit=512M --no-progress

stylelint:
	stylelint ./resources/scss/**/*.scss

stylelintfix:
	stylelint ./resources/scss/**/*.scss --fix

eslint:
	npm run lint

eslintfix:
	npm run lint:fix

coverage: $(COMPOSERFILE)
	php -d error_reporting="E_ALL & ~E_DEPRECATED" /usr/bin/phpbrew ext enable xdebug && XDEBUG_MODE=coverage php vendor/bin/phpunit --coverage-html coverages && php -d error_reporting="E_ALL & ~E_DEPRECATED" /usr/bin/phpbrew ext disable xdebug

envoy: $(DEPLOY)
	envoy run deploy

envoyproduction: $(DEPLOY)
	envoy run deploy --on="production"

clean:
	rm -rf node_modules vendor

# Initialize files if they don't exist
$(NPMFILE):
	npm init

$(COMPOSERFILE):
	composer init

$(VITEFILE):
	touch $(VITEFILE)

$(DOTENV):
	cp .env.example .env
