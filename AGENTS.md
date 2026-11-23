# Agent instructions

Local WooCommerce practice store for client-style change requests.

- Jira: project `WP`, baseline task [WP-1](https://abolog.atlassian.net/browse/WP-1).
- Confluence: [WordPress Practice Plan](https://abolog.atlassian.net/wiki/x/C4AB).
- `README.md` is the source for setup, admin configuration, and the checkout scenarios.

## Roles

- Codex: architecture, task refinement, and review.
- Claude Code: implementation and checks.
- Each client change gets one Jira ticket with the request, expected outcome, and acceptance checks.

## Rules

- Configure WooCommerce settings, products, shipping, and payments through the admin, and document the steps in `README.md`. WP-CLI only installs WordPress and the pinned WooCommerce version.
- Keep image and plugin versions pinned in `compose.yaml` and `Makefile`.
- Make targets must preserve store data. Never remove the Docker volumes or the `./wordpress` directory of the main store without the owner's confirmation.
- Port 8080 is taken on the owner's machine. The store uses `127.0.0.1:8097`.

## Store check

Use this check after any change to setup, catalog, shipping, payments, or checkout.

1. `make setup` succeeds. On a fresh install, use a separate Compose project, for example `COMPOSE_PROJECT_NAME=wp-coffee-shop-verify WORDPRESS_DIR=./wordpress-verify make setup`, with the main store stopped.
2. Follow the README admin steps, then place both README orders as a guest.
3. In WooCommerce Admin, each order must match:

   | Order | Variation | Shipping | Payment | Total |
   | --- | --- | --- | --- | ---: |
   | 1 | Weight: 1 kg, `house-espresso-1000` | Flat rate, 80 ₴ | Cash on delivery | 1 130 ₴ |
   | 2 | Weight: 250 g, `house-espresso-250` | Local pickup (Coffee Shop Kyiv), 0 ₴ | Cash on delivery | 320 ₴ |

4. Record the order numbers and actual totals in the Jira ticket.
