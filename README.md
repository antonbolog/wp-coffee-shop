# WooCommerce Coffee Shop

A local practice store for WooCommerce storefront and admin workflows.
The [WordPress practice plan](https://abolog.atlassian.net/wiki/x/C4AB) tracks the wider exercise.

The store sells three coffees and accepts cash on delivery.
Delivery within Ukraine costs 80 ₴ when the merchandise subtotal is below 1 000 ₴ and is free at 1 000 ₴ and above.
Pickup at Coffee Shop Kyiv is free at every subtotal.
[Shipping and payment setup](docs/shipping-setup.md) has the admin steps, and [Checkout validation](docs/checkout-validation.md) has the guest checkout checks.
Product pages show a dispatch estimate below the price, from the [Dispatch Estimate plugin](#dispatch-estimate-plugin).
Checkout offers an optional preferred delivery time for shipped orders, from the [Preferred Delivery Time plugin](#preferred-delivery-time-plugin).
Product pages use the [Coffee Shop theme](#coffee-shop-theme), a Twenty Twenty-Five child theme.
Processing orders are sent to a local warehouse mock by the [Warehouse Export plugin](#warehouse-export-plugin).

## First run

You need Docker with Docker Compose and `make`.
From the repository root of a fresh clone, run:

```sh
make setup
```

This starts WordPress, MariaDB, the warehouse mock, and the export scheduler, installs WordPress, and installs and activates WooCommerce 11.2.2 with WP-CLI.
Running it again on an installed store changes nothing.

Open the [WordPress admin](http://localhost:8097/wp-admin/) and sign in as `coffee-admin` with password `coffee-local-admin`.
Then complete [Configure the store in the admin](#configure-the-store-in-the-admin) once.

The web server listens on `127.0.0.1:8097`, and the warehouse mock on `127.0.0.1:8098`.
The demo credentials and addresses are for local use only.

## Daily work

| Command | Effect |
| --- | --- |
| `make up` | Starts the store, or resumes it after `make stop`, and waits until it is healthy. |
| `make stop` | Stops the containers. |

WordPress files (core, plugins, uploads) live in `./wordpress`, which Git ignores.
The MariaDB data and the warehouse receipts live in named Docker volumes.
Every `make` target keeps both.
Settings, products, and orders survive `make stop` and `make up`.

## Configure the store in the admin

WooCommerce may show onboarding prompts and feature tours.
Dismiss them, or select **Got it**, and continue with the steps below.

### General settings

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

### Shipping, pickup, and payment

Follow [Shipping and payment setup](docs/shipping-setup.md).

### Products

Create each simple product in **Products > Add New Product**:

| Name | Description | Regular price | SKU (Inventory) | Weight, kg (Shipping) |
| --- | --- | ---: | --- | ---: |
| Ethiopia Sidamo | Floral, with notes of citrus. 250 g bag. | 360 | `ethiopia-sidamo-250` | 0.25 |
| Colombia Huila | Balanced, with notes of caramel and red fruit. 250 g bag. | 340 | `colombia-huila-250` | 0.25 |

Select **Publish** after filling in each product.

Create the variable product:

1. Open **Products > Add New Product**, set the name to `House Espresso Blend`, and the description to `A medium roast with notes of chocolate and hazelnut.`
2. In **Product data**, select **Variable product**.
3. On the **Inventory** tab, set **SKU** to `house-espresso`.
4. On the **Attributes** tab, set **Name** to `Weight` and **Value(s)** to `250 g | 1 kg`. Keep **Visible on the product page** and **Used for variations** selected, and select **Save attributes**.
5. On the **Variations** tab, select **Generate variations** and confirm.
6. Expand each variation and fill in:

   | Variation | SKU | Regular price | Weight, kg |
   | --- | --- | ---: | ---: |
   | 250 g | `house-espresso-250` | 320 | 0.25 |
   | 1 kg | `house-espresso-1000` | 1050 | 1 |

7. Select **Save changes** under the variations, then **Publish**.

The [shop](http://localhost:8097/shop/) now lists three products, with House Espresso Blend priced from 320 ₴ to 1 050 ₴.

### Dispatch estimate plugin

The plugin source lives in `plugins/dispatch-estimate`.
It adds an optional **Dispatch estimate** field to **Product data > General** and shows the text directly below the main price on the product page.
Product grids, related products, and other product collections do not show it.

`compose.yaml` mounts `./plugins/dispatch-estimate` read-only at `wp-content/plugins/dispatch-estimate` in the `wordpress` and `cli` services, so the storefront and WP-CLI use the files from Git.
Run `make up` to start the store with the mount.
Edits to the source file take effect on the next page load, without reinstalling the plugin.

Activate the plugin once in the admin:

1. Open **Plugins > Installed Plugins**.
2. Find **Dispatch Estimate** and select **Activate**.

The activation is stored in the database, so it survives `make stop` and `make up`.
Because the mount is read-only, WordPress cannot update or delete the plugin from the admin.

Set the estimates:

1. Open each product in **Products**, select the **General** tab in **Product data**, fill in **Dispatch estimate**, and select **Update**.

   | Product | Dispatch estimate |
   | --- | --- |
   | Colombia Huila | `Ships in 1–2 business days` |
   | House Espresso Blend | `Ships in 3–5 business days` |

2. Leave Ethiopia Sidamo empty.

House Espresso Blend stores one estimate on the parent product, so both weights show it.
Clearing the field removes the estimate, and the product page then shows no message.
HTML tags in the field are stripped on save.

### Preferred delivery time plugin

The plugin source lives in `plugins/preferred-delivery-time`.
It registers an optional **Preferred delivery time** select in the Checkout block with the WooCommerce Additional Checkout Fields API.
The options are **10:00–14:00** and **14:00–18:00**.
The field shows when **Ship** is selected, for both Flat rate and Free shipping, and hides when **Local pickup** is selected.

`compose.yaml` mounts `./plugins/preferred-delivery-time` read-only at `wp-content/plugins/preferred-delivery-time` in the `wordpress` and `cli` services, the same way as the dispatch estimate plugin.
Run `make up` to start the store with the mount.

Activate the plugin once in the admin:

1. Open **Plugins > Installed Plugins**.
2. Find **Preferred Delivery Time** and select **Activate**.

The field needs no settings.
WooCommerce stores the chosen window on the order and shows it as **Preferred delivery time** in the **Shipping** column of the order in **WooCommerce > Orders**.
An order placed without a window shows nothing there.

WooCommerce 11.2.2 hides the field in the browser for Local pickup but still saves a window chosen before the switch.
The plugin removes the window from pickup orders when the order is placed, so a pickup order never stores a delivery preference.

### Coffee Shop theme

The theme source lives in `themes/coffee-shop`.
It is a child theme of Twenty Twenty-Five and changes only the WooCommerce single product template and its styles.
Other pages look the same as with Twenty Twenty-Five.

The product page puts the title, short description, and a purchase panel before the product image, so on a phone the price and Add to cart show without scrolling past the image.
The panel holds the main price, the dispatch estimate, the weight selector for variable products, the quantity, and Add to cart.
The purchase controls are WooCommerce's own Product Price and Add to Cart Form blocks.

`compose.yaml` mounts `./themes/coffee-shop` read-only at `wp-content/themes/coffee-shop` in the `wordpress` and `cli` services, the same way as the plugins.
Run `make up` to start the store with the mount.

Activate the theme once in the admin:

1. Open **Appearance > Themes**.
2. Find **Coffee Shop** and select **Activate**.

Twenty Twenty-Five must stay installed, because the child theme loads its templates and styles.
To return to the previous look, activate **Twenty Twenty-Five** again.
Customizations made in the Site Editor belong to the active theme, so changes saved for Twenty Twenty-Five do not carry over to Coffee Shop.

### Warehouse export plugin

The plugin source lives in `plugins/warehouse-export`.
It queues an export when an order enters **Processing** and sends the order reference, SKUs, quantities, and fulfilment method to the warehouse API in the background.
The order screen shows the export status and the warehouse order ID.
[Warehouse export](docs/warehouse-export.md) describes the retries, the mock API, and the checks.

`compose.yaml` mounts `./plugins/warehouse-export` read-only at `wp-content/plugins/warehouse-export` in the `wordpress`, `scheduler`, and `cli` services, the same way as the other plugins.
It also runs two services for the export:

- `warehouse`, the mock API from `warehouse-mock/index.php`, at `http://warehouse:8080` inside Docker and `http://127.0.0.1:8098` on the host.
- `scheduler`, which runs due export jobs every 15 seconds, because WP-Cron cannot reach the site from inside the container.

Run `make up` to start the store with both services.

Activate the plugin once in the admin:

1. Open **Plugins > Installed Plugins**.
2. Find **Warehouse Export** and select **Activate**.

The plugin needs no settings.
Orders that were already in Processing before activation are not exported.

## Check the checkout

After any change to shipping, payments, or checkout, run the guest checks in [Checkout validation](docs/checkout-validation.md).
[Playwright checkout tests](docs/playwright-tests.md) automate the cart checks and the 1 000 ₴ order.
After any change to the warehouse export, also run the checks in [Warehouse export](docs/warehouse-export.md#check-the-export).
