# Playwright checkout tests

The Playwright suite in `e2e/` automates the guest checks in [Checkout validation](checkout-validation.md) and the admin check of the 1 000 ₴ order.
It runs against an already configured store and does not change its settings, products, or plugins.

## Prerequisites

- Node.js 20 or later and npm.
- A store set up with `make setup` and configured with the [README admin steps](../README.md#configure-the-store-in-the-admin) and [Shipping and payment setup](shipping-setup.md).
- The catalogue from the README: **Colombia Huila** at 340 ₴ and **House Espresso Blend** with the **250 g** (320 ₴) and **1 kg** (1 050 ₴) weights, at `/product/colombia-huila/` and `/product/house-espresso-blend/`.
- **Post name** permalinks, the Cart and Checkout blocks, **Cash on delivery** as the only payment method, and the **Coffee Shop Kyiv** pickup location.
- The Preferred Delivery Time plugin active, because the order test checks that the time is left blank.
- HPOS order storage, which is the WooCommerce default, because the admin check opens the order at `admin.php?page=wc-orders`.

Install the test runner and its browser once:

```sh
npm ci
npx playwright install chromium
```

## Run against the local store

Start the store with `make up`.
Enter the admin password from [First run](../README.md#first-run) at the hidden prompt, then run the suite:

```sh
read -rs WP_ADMIN_PASSWORD && export WP_ADMIN_PASSWORD
E2E_PLACE_ORDER=1 WP_ADMIN_USER=coffee-admin npm run test:e2e
```

The suite runs four tests:

- Carts A, B, and C each use a new guest browser context and check the subtotal, the single delivery rate, Cash on delivery, the total with delivery, the free **Coffee Shop Kyiv** pickup, and the total with pickup.
- The order test builds cart B in a new guest context, places the order with Free shipping and Cash on delivery, and prints `Placed order <number> (ID <id>)`.
  It then signs in to the admin in a separate browser context and checks that the same order shows Guest, Cash on delivery, one Free shipping line at 0 ₴, and a 1 000 ₴ total.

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

Set `STORE_URL` and disable order placement explicitly:

```sh
E2E_PLACE_ORDER=0 STORE_URL=https://store.example npm run test:e2e
```

The cart tests run, adding items to guest carts and filling in the demo address, and the order test is skipped, so the run stops before **Place Order**.
