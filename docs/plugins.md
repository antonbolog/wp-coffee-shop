# Plugins

The store runs three custom plugins from this repository.
`compose.yaml` mounts each plugin directory read-only into `wp-content/plugins/` in the `wordpress` and `cli` services, so the storefront and WP-CLI use the files from Git.
Run `make up` to start the store with the mounts.
Edits to a plugin file take effect on the next page load, without reinstalling the plugin.

Activate each plugin once in the admin:

1. Open **Plugins > Installed Plugins**.
2. Find the plugin and select **Activate**.

The activation is stored in the database, so it survives `make stop` and `make up`.
Because the mounts are read-only, WordPress cannot update or delete the plugins from the admin.

## Dispatch estimate plugin

The plugin source lives in `plugins/dispatch-estimate`.
It adds an optional **Dispatch estimate** field to **Product data > General** and shows the text directly below the main price on the product page.
Product grids, related products, and other product collections do not show it.

After activating **Dispatch Estimate**, set the estimates:

1. Open each product in **Products**, select the **General** tab in **Product data**, fill in **Dispatch estimate**, and select **Update**.

   | Product | Dispatch estimate |
   | --- | --- |
   | Colombia Huila | `Ships in 1–2 business days` |
   | House Espresso Blend | `Ships in 3–5 business days` |

2. Leave Ethiopia Sidamo empty.

House Espresso Blend stores one estimate on the parent product, so both weights show it.
Clearing the field removes the estimate, and the product page then shows no message.
HTML tags in the field are stripped on save.

## Preferred delivery time plugin

The plugin source lives in `plugins/preferred-delivery-time`.
It registers an optional **Preferred delivery time** select in the Checkout block with the WooCommerce Additional Checkout Fields API.
The options are **10:00–14:00** and **14:00–18:00**.
The field shows when **Ship** is selected, for both Flat rate and Free shipping, and hides when **Local pickup** is selected.

Activate **Preferred Delivery Time**.
The field needs no settings.
WooCommerce stores the chosen window on the order and shows it as **Preferred delivery time** in the **Shipping** column of the order in **WooCommerce > Orders**.
An order placed without a window shows nothing there.

WooCommerce 11.2.2 hides the field in the browser for Local pickup but still saves a window chosen before the switch.
The plugin removes the window from pickup orders when the order is placed, so a pickup order never stores a delivery preference.

## Warehouse export plugin

The plugin source lives in `plugins/warehouse-export`.
It queues an export when an order enters **Processing** and sends the order reference, SKUs, quantities, and fulfilment method to the warehouse API in the background.
The order screen shows the export status and the warehouse order ID.
[Warehouse export](warehouse-export.md) describes the retries, the mock API, and the checks.

`compose.yaml` also mounts this plugin in the `scheduler` service and runs two services for the export:

- `warehouse`, the mock API from `warehouse-mock/index.php`, at `http://warehouse:8080` inside Docker and `http://127.0.0.1:8098` on the host.
- `scheduler`, which runs due export jobs every 15 seconds, because WP-Cron cannot reach the site from inside the container.

Activate **Warehouse Export**.
The plugin needs no settings.
Orders that were already in Processing before activation are not exported.
