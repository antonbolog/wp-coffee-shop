.PHONY: up setup stop php-format php-check

up:
	docker compose up -d --wait

setup: up
	docker compose run --rm cli wp core install --url=http://localhost:8097 --title="Coffee Shop" \
		--admin_user=coffee-admin --admin_password=coffee-local-admin \
		--admin_email=admin@example.test --skip-email
	docker compose run --rm cli wp plugin install woocommerce --version=11.3.1 --activate
	docker compose run --rm cli wp plugin install advanced-custom-fields --version=6.8.12 --activate

stop:
	docker compose stop

php-format:
	docker compose run --rm php-cs-fixer fix

php-check:
	docker compose run --rm php-cs-fixer check --diff
