# Playwright checkout tests

The Playwright suite in `e2e/` automates the guest checks and the gift promotion checks in [Checkout validation](checkout-validation.md), the admin check of the 1 000 ₴ order, and the Brewing Guide on the product pages.
It runs against an already configured store and does not change its settings, products, or plugins.

## Prerequisites

- Node.js 20 or later and npm.
- A store set up with `make setup` and configured with [Store setup](store-setup.md), including [Shipping and payment setup](shipping-setup.md).
- The products from [Catalog](catalog.md): **Ethiopia Sidamo** at 360 ₴, **Colombia Huila** at 340 ₴, and **House Espresso Blend** with the **250 g** (320 ₴) and **1 kg** (1 050 ₴) weights, at `/product/ethiopia-sidamo/`, `/product/colombia-huila/`, and `/product/house-espresso-blend/`.
- **Post name** permalinks, the Cart and Checkout blocks, **Cash on delivery** as the only payment method, and the **Coffee Shop Kyiv** pickup location.
- The [Preferred Delivery Time plugin](plugins.md#preferred-delivery-time-plugin) active, because the order test checks that the time is left blank.
- The [Gift Promotion plugin](plugins.md#gift-promotion-plugin) active. For a store without it, set `E2E_GIFT_PROMOTION=0`, as in [Smoke run against another store](#smoke-run-against-another-store).
- The [Brewing Guide](brewing-guide.md) field group, the active **Brewing Guide** plugin, and the guide values from [Enter the guides](brewing-guide.md#enter-the-guides), and the dispatch estimate `Ships in 1–2 business days` on Colombia Huila. For a store without the guide, set `E2E_BREWING_GUIDE=0`.
- HPOS order storage, which is the WooCommerce default, because the admin check opens the order at `admin.php?page=wc-orders`.

## Install

Install the test runner and its browser once:

```sh
npm ci
npx playwright install chromium
```

## List the tests

```sh
npm run test:e2e -- --list
```

This prints the ten tests without running them or opening a browser.

## Run the full local order test

Start the store with `make up`.
Enter the admin password from [Local store](../README.md#local-store) at the hidden prompt, then run the suite:

```sh
read -rs WP_ADMIN_PASSWORD && export WP_ADMIN_PASSWORD
E2E_PLACE_ORDER=1 WP_ADMIN_USER=coffee-admin npm run test:e2e
```

The suite runs ten tests:

- Carts A, B, and C each use a new guest browser context and check the subtotal, the single delivery rate, Cash on delivery, the total with delivery, the free **Coffee Shop Kyiv** pickup, and the total with pickup.
  Each test also opens the Cart block and returns to the Checkout block, checking the gift line, the merchandise subtotal, the shipping option, and the estimated total on the way.
- Three promotion tests check that the gift follows the Colombia Huila quantity from 2 to 3, 5, and back to 2 across reloads and Cart and Checkout navigation, that a paid Ethiopia Sidamo stays a separate paid line, and that the 1 kg House Espresso Blend does not count.
  The Cart block shows no Subtotal row, so the cart and promotion tests read the merchandise subtotal from the Store API cart in the same browser context.
- Three Brewing Guide tests check that Colombia Huila shows its pour-over guide and keeps its dispatch estimate below the price, that House Espresso Blend shows one espresso guide for both weights, and that Ethiopia Sidamo shows no guide.
  They only read the product pages.
- The order test builds cart B in a new guest context, places the order with Free shipping and Cash on delivery, and prints `Placed order <number> (ID <id>)`.
  It then signs in to the admin in a separate browser context and checks that the same order shows Guest, Cash on delivery, the Ethiopia Sidamo gift line at 0 ₴, one Free shipping line at 0 ₴, and a 1 000 ₴ total.

Every run of the order test places one real order.
Record the printed order number in the Jira ticket.

## Order safety

The order test runs only when `E2E_PLACE_ORDER=1` is set, and only against `http://localhost:8097` or `http://127.0.0.1:8097`.
To use another isolated test store, add its origin to `E2E_ORDER_ORIGINS`, for example `E2E_ORDER_ORIGINS=http://localhost:8199`.
The suite checks the current page origin after any redirects before it signs in to the admin and again before it selects **Place Order**.
During the order test, every request from the guest page other than `GET` and `HEAD` is sent without following redirects.
A request to an unapproved origin or a redirect response is aborted and fails the test, so a redirected checkout never resends the order to another store.
The order test is never retried, even with `--retries`, so a failed check after submission cannot place a second order.

The admin user name and password come only from the `WP_ADMIN_USER` and `WP_ADMIN_PASSWORD` environment variables.
The suite signs in through an HTTP request rather than by typing into the login form, so the password does not appear in test step titles, and traces are turned off.

## Smoke run against another store

Set `STORE_URL` and disable order placement explicitly.
If the store does not run the [Gift Promotion plugin](plugins.md#gift-promotion-plugin), also set `E2E_GIFT_PROMOTION=0` to skip the promotion tests and the gift checks.
If it has no [Brewing Guide](brewing-guide.md), also set `E2E_BREWING_GUIDE=0` to skip the Brewing Guide tests:

```sh
E2E_PLACE_ORDER=0 E2E_GIFT_PROMOTION=0 E2E_BREWING_GUIDE=0 STORE_URL=https://store.example npm run test:e2e
```

The cart tests run, adding items to guest carts and filling in the demo address, and the order test is skipped, so the run stops before **Place Order**.

[Quick start](../README.md#playwright) has commands for a headed run and for debugging one test.

## Troubleshooting

When a test fails, Playwright prints the failed assertion and writes an `error-context.md` file with the page structure under `test-results/`, which Git ignores.
To watch a failing test, add `--headed --workers=1`, or step through it with `--debug` and `-g '<title>'`.

| Message | Cause and fix |
| --- | --- |
| `Executable doesn't exist` | The Chromium build for the pinned Playwright version is missing. Run `npx playwright install chromium`. |
| `net::ERR_CONNECTION_REFUSED` | The store is not running. Run `make up`. |
| Timeout on the `cart is (currently )?empty` heading | The Cart page does not use the Cart block, or the store is not set up. Follow [Store setup](store-setup.md). |
| Timeout on `Weight`, `Product quantity`, or `added to your cart` | A product page is missing or differs from [Catalog](catalog.md), or permalinks are not **Post name**. |
| Gift line missing, or `toHaveCount` fails on the gift | The Gift Promotion plugin is inactive, or the SKUs differ from [Catalog](catalog.md). Activate it, or set `E2E_GIFT_PROMOTION=0` for a store without the promotion. |
| `.brewing-guide` count is 0, or a guide row differs | The Brewing Guide plugin is inactive, a field name differs from [Create the field group](brewing-guide.md#create-the-field-group), or a guide value differs from [Enter the guides](brewing-guide.md#enter-the-guides). Set `E2E_BREWING_GUIDE=0` for a store without the guide. |
| Wrong subtotal, total, or shipping rate | The prices, the currency format, or the shipping rules differ from [Catalog](catalog.md), [General settings](store-setup.md#general-settings), or [Shipping and payment setup](shipping-setup.md). |
| `Set WP_ADMIN_USER and WP_ADMIN_PASSWORD to verify orders in the admin.` | The order test is enabled but a credential variable is empty. Export both before the run. |
| `Refusing to place orders or sign in at <origin>.` | `STORE_URL`, or a redirect, leads to an origin outside the allowlist. Use the local store, or add an isolated test store to `E2E_ORDER_ORIGINS`. |
| `A test that submits an order must not be retried.` | The order test was started as a retry. Run it again without retries. |
| `Blocked <METHOD> <url>: redirect to ...` or `: unapproved origin.` | A non-GET request from the checkout was redirected or sent to another origin. Check the site URL settings and any redirect plugins before running the order test again. |
| Admin checks fail after `Placed order` | The order was placed. Record its number, fix the cause, and remember that the next run places another order. |
