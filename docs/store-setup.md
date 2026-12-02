# Store setup

This guide takes a fresh clone to a fully configured store.
Follow the sections in order.
Each step is done once, and the settings survive `make stop` and `make up`.

## Install WordPress and WooCommerce

You need Docker with Docker Compose and `make`.
From the repository root, run:

```sh
make setup
```

This starts WordPress, MariaDB, the warehouse mock, and the export scheduler, installs WordPress, and installs and activates WooCommerce 11.3.1 and Advanced Custom Fields 6.8.12 with WP-CLI.
Running it again on an installed store keeps the installed versions and only installs or activates a missing pinned plugin.
To move an installed store to new pinned versions, follow [Upgrade an existing store](upgrade.md).

Open the [WordPress admin](http://localhost:8097/wp-admin/) and sign in with the [local admin credentials](../README.md#local-store).

## Dismiss onboarding prompts

WooCommerce may show onboarding prompts and feature tours.
Dismiss them, or select **Got it**, and continue with the steps below.

## General settings

1. Open **WooCommerce > Settings > General**.
2. Set **Address line 1** to `1 Coffee Street`, **City** to `Kyiv`, **Country / State** to **Kyiv** under Ukraine, and **Postcode / ZIP** to `01001`.
3. Set **Selling location(s)** to **Sell to specific countries** and select **Ukraine**.
4. Leave **Shipping location(s)** as **Ship to all countries you sell to**.
5. Leave **Enable tax rates and calculations** cleared.
6. Set **Currency** to **Ukrainian hryvnia (₴)**, **Currency position** to **Right with space**, **Thousand separator** to a single space, and **Number of decimals** to `0`.
7. Select **Save changes**.
8. Open **WooCommerce > Settings > Site visibility**, select **Live**, and select **Save changes**.
9. Open **Settings > Permalinks**, select **Post name**, and select **Save Changes**.

WooCommerce creates the Cart and Checkout pages with the Cart and Checkout blocks, so they need no changes.

## Shipping, pickup, and payment

Follow [Shipping and payment setup](shipping-setup.md).

## Products

Create the three products in [Catalog](catalog.md).

## Plugins

Activate and configure the six plugins in [Plugins](plugins.md).
Set the dispatch estimates and the [Brewing Guide](brewing-guide.md) after the products exist.

## Theme

Activate the child theme in [Coffee Shop theme](theme.md).

## Check the store

- Run the guest checks in [Checkout validation](checkout-validation.md) after any change to shipping, payments, or checkout.
- [Playwright checkout tests](playwright-tests.md) automate the cart checks and the 1 000 ₴ order.
- After any change to the warehouse export, also run the checks in [Warehouse export](warehouse-export.md#check-the-export).
