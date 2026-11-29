# WooCommerce Coffee Shop

A local WooCommerce practice store for storefront and admin workflows.
The [WordPress practice plan](https://abolog.atlassian.net/wiki/x/C4AB) tracks the wider exercise.

The store sells three coffees and accepts cash on delivery.
Delivery within Ukraine costs 80 ₴ below a 1 000 ₴ subtotal and is free from 1 000 ₴, and pickup at Coffee Shop Kyiv is always free.
Custom plugins add dispatch estimates, a preferred delivery time, a warehouse export, a Featured Coffee block that lets an editor choose the coffees on the homepage, and a free Ethiopia Sidamo with three or more 250 g packs.
A child theme improves the mobile product page.

## Stack

- WordPress 7.1.5 on PHP 8.4 with Apache, and WooCommerce 11.3.1.
- MariaDB 11.4.9.
- WP-CLI 2.12.0 on PHP 8.4, for the install and the warehouse export scheduler.
- Coffee Shop, a Twenty Twenty-Five child theme, and five plugins in `plugins/`.
- A PHP and SQLite warehouse mock in `warehouse-mock/`.
- Playwright Test 1.65.1 for the checkout tests in `e2e/`.

## Prerequisites

- Docker with Docker Compose.
- `make`.
- Node.js 20 or later with npm, for the Playwright tests.

## Quick start

From the repository root of a fresh clone, run:

```sh
make setup
```

Then configure the store once with [Store setup](docs/store-setup.md), which covers the admin settings, shipping and payment, the catalog, the plugins, and the theme.

| Command | Effect |
| --- | --- |
| `make setup` | Starts the containers, installs WordPress, and installs and activates WooCommerce. Running it again on an installed store changes nothing, so an installed store is upgraded with [Upgrade an existing store](docs/upgrade.md). |
| `make up` | Starts the store, or resumes it after `make stop`, and waits until it is healthy. |
| `make stop` | Stops the containers. |

WordPress files live in `./wordpress`, which Git ignores, and the database and warehouse receipts live in named Docker volumes.
Every `make` target keeps them, so settings, products, and orders survive `make stop` and `make up`.

## Local store

- Storefront: [http://localhost:8097/](http://localhost:8097/), with the [shop](http://localhost:8097/shop/).
- Admin: [http://localhost:8097/wp-admin/](http://localhost:8097/wp-admin/), user `coffee-admin`, password `coffee-local-admin`.
- Warehouse mock: `http://127.0.0.1:8098`.

The ports listen on `127.0.0.1` only, and the demo credentials and addresses are for local use only.

## Playwright

Install the dependencies and the browser once, as described in [Playwright checkout tests](docs/playwright-tests.md#install).
Both commands below run against the local store with order placement disabled, so they never place an order.

```sh
E2E_PLACE_ORDER=0 npm run test:e2e -- --headed --workers=1
```

Runs the cart A, B, and C checkout checks and the gift promotion checks one at a time in a visible browser window, so you can watch each cart being built and checked.
The order test is skipped.

```sh
E2E_PLACE_ORDER=0 npm run test:e2e -- -g 'cart A' --debug
```

Runs only the cart A test and opens the Playwright Inspector paused at the first step, so you can step through the test and inspect locators.

The [Playwright guide](docs/playwright-tests.md) has the full local order test, smoke runs against other stores, and troubleshooting.

## Guides

- [Store setup](docs/store-setup.md): the complete fresh-clone setup.
- [Shipping and payment setup](docs/shipping-setup.md), [Catalog](docs/catalog.md), [Plugins](docs/plugins.md), and [Coffee Shop theme](docs/theme.md).
- [Checkout validation](docs/checkout-validation.md): the manual guest checkout checks.
- [Playwright checkout tests](docs/playwright-tests.md): the automated checks and the order test.
- [Warehouse export](docs/warehouse-export.md): the export flow, the mock API, and its checks.
- [Upgrade an existing store](docs/upgrade.md): the backup, the WordPress and WooCommerce updates, and the restore.
