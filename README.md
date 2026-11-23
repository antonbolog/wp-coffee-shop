# WooCommerce Coffee Shop

A local practice store for WooCommerce storefront and admin workflows.
The [WordPress practice plan](https://abolog.atlassian.net/wiki/x/C4AB) tracks the wider exercise.

The baseline store sells three coffees, ships within Ukraine for a flat rate, offers free pickup in Kyiv, and accepts cash on delivery.
Free shipping thresholds, dispatch estimates, and delivery time slots are separate tasks.

## First run

You need Docker with Docker Compose and `make`.
From the repository root of a fresh clone, run:

```sh
make setup
```

This starts WordPress and MariaDB, installs WordPress, and installs and activates WooCommerce 11.2.2 with WP-CLI.
Running it again on an installed store changes nothing.

Open the [WordPress admin](http://localhost:8097/wp-admin/) and sign in as `coffee-admin` with password `coffee-local-admin`.
Then complete [Configure the store in the admin](#configure-the-store-in-the-admin) once.

The web server listens on `127.0.0.1:8097`, and the database has no published port.
The demo credentials and addresses are for local use only.

## Daily work

| Command | Effect |
| --- | --- |
| `make up` | Starts the store, or resumes it after `make stop`, and waits until it is healthy. |
| `make stop` | Stops the containers. |

WordPress files (core, plugins, uploads) live in `./wordpress`, which Git ignores.
The MariaDB data lives in a named Docker volume.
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

### Delivery in Ukraine

1. Open **WooCommerce > Settings > Shipping** and select **Add zone**.
2. Set **Zone name** to `Ukraine`.
3. In **Zone regions**, remove **Everywhere**, type `Ukraine`, and select the **Ukraine** checkbox.
4. Select **Add shipping method**, choose **Flat rate**, and select **Continue**.
5. Keep **Name** as `Flat rate`, set **Tax status** to **None** and **Cost** to `80`, and select **Save zone and method**.

### Pickup in Kyiv

1. Open **WooCommerce > Settings > Shipping > Local pickup**.
2. Select **Enable local pickup** and set **Title** to `Local pickup`.
3. Leave **Add a price for customers who choose local pickup** cleared, so pickup is free.
4. Select **Add pickup location** and enter:
   - **Location name:** `Coffee Shop Kyiv`
   - **Address:** `1 Coffee Street`
   - **City:** `Kyiv`
   - **Postcode / ZIP:** `01001`
   - **Country / State:** **Kyiv** under Ukraine
   - **Pickup details:** `Pick up during opening hours.`
5. Select **Done**, then **Save changes**.

### Cash on delivery

1. Open **WooCommerce > Settings > Payments**, find **Cash on delivery** under **Take offline payments**, and open its settings.
2. Select **Enable cash on delivery payments**.
3. Set **Description** to `Pay in cash when your order is delivered or collected.` and **Instructions** to `Pay in cash when you receive your order.`
4. Leave **Enable for shipping methods** empty, so cash on delivery is available for both flat rate and pickup.
5. Select **Save changes**.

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

## Repeat the test orders

Place each order as a guest in a new private browser window.
Use the demo name **Test Shopper**, email **shopper@example.test**, phone **+380501234567**, and address **1 Coffee Street, Kyiv, 01001, Ukraine**.
Select **Kyiv** in the **State / County** field.

### Order 1: 1 kg with delivery

1. Open the [shop](http://localhost:8097/shop/), select **House Espresso Blend**, choose **1 kg**, and select **Add to cart**.
2. Open the [checkout](http://localhost:8097/checkout/).
3. Under **Delivery**, keep **Ship** selected and fill in the demo contact and address.
4. Check that **Flat rate** costs **80 ₴**, **Cash on delivery** is selected, and the total is **1 130 ₴**.
5. Select **Place Order** and save the order number.

### Order 2: 250 g with pickup

1. In a new private window, add **House Espresso Blend** with **250 g** to the cart and open the checkout.
2. Under **Delivery**, select **Local pickup**, and check that **Coffee Shop Kyiv** is selected and marked **FREE**.
3. Fill in the demo contact and billing address.
4. Check that **Cash on delivery** is selected and the total is **320 ₴**.
5. Select **Place Order** and save the order number.

### Verify the orders in the admin

Open the [WooCommerce order list](http://localhost:8097/wp-admin/admin.php?page=wc-orders) and open each order.

| Check | Order 1 | Order 2 |
| --- | --- | --- |
| Item | House Espresso Blend - 1 kg | House Espresso Blend - 250 g |
| Variation meta | Weight: 1 kg, SKU `house-espresso-1000` | Weight: 250 g, SKU `house-espresso-250` |
| Shipping line | Flat rate, 80 ₴ | Local pickup (Coffee Shop Kyiv), 0 ₴ |
| Payment | Payment via Cash on delivery | Payment via Cash on delivery |
| Order total | 1 130 ₴ | 320 ₴ |
| Customer | Guest | Guest |

The shipping weight of each variation, 1 kg or 0.25 kg, is set on the **Variations** tab of House Espresso Blend.
