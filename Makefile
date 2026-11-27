.PHONY: up setup stop

up:
	docker compose up -d --wait

setup: up
	docker compose run --rm cli wp core install --url=http://localhost:8097 --title="Coffee Shop" \
		--admin_user=coffee-admin --admin_password=coffee-local-admin \
		--admin_email=admin@example.test --skip-email
	docker compose run --rm cli wp plugin install woocommerce --version=11.3.1 --activate

stop:
	docker compose stop
