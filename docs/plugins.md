# Plugins

The store runs four custom plugins from this repository.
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

## Featured Coffee plugin

The plugin source lives in `plugins/featured-coffee`.
It registers the **Featured Coffee** block, `coffee-shop/featured-coffee`, in the **Widgets** category of the block inserter.
Each block stores its heading, the IDs of the selected products, and its **Show price** setting in its own block attributes, so every instance keeps its own selection.
The block saves no HTML.
`render.php` loads the selected products from WooCommerce on every page load and shows each name with a link to the product, the current price, and the stock status.
A change to a price or stock status in **Products** therefore shows on the next page load, without editing the block.
Hidden, trashed, and deleted products are skipped, and a block with no visible products shows nothing.

Activate **Featured Coffee**.
The plugin needs no settings.

In the editor, the block shows only its heading.
To see the products, preview the page or open the storefront.
To configure a block, select it and open **Settings > Block**:

- **Show price** shows or hides the prices in that block only.
- **Products** lists the published, visible products from the WooCommerce Store API, up to 100.
  Check the coffees to feature.
  They show in the order they were checked.

The block also works on other pages and posts.
Insert it in the page editor and configure it the same way.

### Add Featured Coffee to the homepage

Activate the [Coffee Shop theme](theme.md) first, because it provides the **Front Page** template.

1. Open **Appearance > Editor > Templates** and select **Front Page**.
2. Open the block inserter, search for `Featured Coffee`, and insert the block below **The coffees** section.
3. Select the block's heading and type `Featured on the homepage`.
4. With the block selected, open **Settings > Block**, leave **Show price** on, and check **Ethiopia Sidamo** under **Products**.
5. Select **Save**.

The homepage then shows Ethiopia Sidamo with its current price and **In stock** below **The coffees**.

Saving stores a customized copy of the **Front Page** template in the local WordPress database, and that copy replaces `themes/coffee-shop/templates/front-page.html`.
The block and its settings are not in Git, so a fresh clone or another store shows the homepage without the block until you repeat these steps.
While the copy exists, later changes to `front-page.html` do not show on the homepage.
**Reset** in the Site Editor deletes the copy and returns to the theme file, which removes the block and any other Front Page changes, such as the hero photo from [Photos](theme.md#photos).
