# WooCommerce Coffee Shop

A local WooCommerce practice store for storefront and admin workflows.
The [WordPress practice plan](https://abolog.atlassian.net/wiki/x/C4AB) tracks the wider exercise.

The store sells three coffees and accepts cash on delivery.
Delivery within Ukraine costs 80 ₴ below a 1 000 ₴ subtotal and is free from 1 000 ₴, and pickup at Coffee Shop Kyiv is always free.
Custom plugins add dispatch estimates, a Brewing Guide on the product page, a preferred delivery time, a warehouse export, a Featured Coffee block that lets an editor choose the coffees on the homepage, and a free Ethiopia Sidamo with three or more 250 g packs.
A child theme improves the mobile product page.

## Stack

- WordPress 7.1.5 on PHP 8.4 with Apache, WooCommerce 11.3.1, and Advanced Custom Fields 6.8.12.
- MariaDB 11.4.9.
- WP-CLI 2.12.0 on PHP 8.4, for the install and the warehouse export scheduler.
- Coffee Shop, a Twenty Twenty-Five child theme, and six plugins in `plugins/`.
- A PHP and SQLite warehouse mock in `warehouse-mock/`.
- Playwright Test 1.65.1 for the checkout tests in `e2e/`.
- PHP CS Fixer 3.95.32 with the PER Coding Style 3.0 rules, run in Docker, for the PHP in `plugins/`, `themes/`, and `warehouse-mock/`.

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
| `make setup` | Starts the containers, installs WordPress, and installs and activates WooCommerce and Advanced Custom Fields. For an installed store, use the [upgrade guide](docs/upgrade.md) to back up, rehearse on a copy, and apply the pinned versions. |
| `make up` | Starts the store, or resumes it after `make stop`, and waits until it is healthy. |
| `make stop` | Stops the containers. |
| `make php-format` | Formats the PHP in `plugins/`, `themes/`, and `warehouse-mock/` in place. |
| `make php-check` | Reports PHP formatting violations as a diff without changing files, and fails if any file needs fixing. |

WordPress files live in `./wordpress`, which Git ignores, and the database and warehouse receipts live in named Docker volumes.
Every `make` target keeps them, so settings, products, and orders survive `make stop` and `make up`.

## PHP formatting

PHP CS Fixer runs from the pinned `php-cs-fixer` image in `compose.yaml`, so you need only Docker, not PHP or Composer on the host.
`.php-cs-fixer.dist.php` applies the `@PER-CS3.0` rule set without risky fixers to the handwritten PHP in `plugins/`, `themes/`, and `warehouse-mock/`.
`.editorconfig` sets four-space indentation for PHP and keeps tabs in `Makefile` recipes.

Run `make php-format` before committing PHP changes, then `make php-check`.
The **PHP check** workflow in `.github/workflows/php-check.yml` runs `make php-check` on every pull request, with the same configuration and image.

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
- [Brewing Guide](docs/brewing-guide.md): the ACF field group, the guide values, and the manual checks.
- [Checkout validation](docs/checkout-validation.md): the manual guest checkout checks.
- [Playwright checkout tests](docs/playwright-tests.md): the automated checks and the order test.
- [Warehouse export](docs/warehouse-export.md): the export flow, the mock API, and its checks.
- [Upgrade an existing local store](docs/upgrade.md): backup, rehearsal on a copy, in-place upgrade, checkout checks, and rollback.
