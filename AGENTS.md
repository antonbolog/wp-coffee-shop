# Agent instructions

Local WooCommerce practice store for client-style change requests.

- Jira: project `WP`, baseline task [WP-1](https://abolog.atlassian.net/browse/WP-1).
- Confluence: [WordPress Practice Plan](https://abolog.atlassian.net/wiki/x/C4AB).
- `README.md` is the quick start. `docs/store-setup.md` is the source for setup and admin configuration and links `docs/shipping-setup.md`, `docs/catalog.md`, `docs/plugins.md`, and `docs/theme.md`. `docs/checkout-validation.md` has the checkout scenarios and `docs/playwright-tests.md` the automated checks.

## Roles

- Codex: architecture, task refinement, and review.
- Claude Code: implementation and checks.
- Each client change gets one Jira ticket with the request, expected outcome, and acceptance checks.

## Rules

- Configure WooCommerce settings, products, shipping, and payments through the admin, and document the steps in the guides in `docs/`. WP-CLI only installs WordPress and the pinned WooCommerce and Advanced Custom Fields versions.
- Keep image and plugin versions pinned in `compose.yaml` and `Makefile`.
- Make targets must preserve store data. Never remove the Docker volumes or the `./wordpress` directory of the main store without the owner's confirmation.
- Port 8080 is taken on the owner's machine. The store uses `127.0.0.1:8097`.

## Store check

Use this check after any change to setup, catalog, shipping, payments, or checkout.

1. `make setup` succeeds. On a fresh install, use a separate Compose project, for example `COMPOSE_PROJECT_NAME=wp-coffee-shop-verify WORDPRESS_DIR=./wordpress-verify make setup`, with the main store stopped.
2. Follow [Store setup](docs/store-setup.md), including [Shipping and payment setup](docs/shipping-setup.md).
3. Run the guest checks and place the order in [Checkout validation](docs/checkout-validation.md). The expected results live there.
4. Record the order numbers and actual results in the Jira ticket.
