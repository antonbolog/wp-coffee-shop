# Plugins

The store runs six custom plugins from this repository.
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

## Brewing Guide plugin

The plugin source lives in `plugins/brewing-guide`.
It shows a product's Brewing Guide, the brewing method, coffee dose, water volume, and brew time, in a **Brewing Guide** section of the product page.
The fields come from an Advanced Custom Fields field group that you create in the admin.

[Brewing Guide](brewing-guide.md) has the field group settings, the activation, the guide values for each product, the display rules, and the manual checks.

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

## Gift promotion plugin

The plugin source lives in `plugins/gift-promotion`.
It adds one free Ethiopia Sidamo 250 g to the cart when the cart holds three or more paid 250 g packs, and removes it when the count drops below three.
The rules are constants at the top of `gift-promotion.php`, so changing them needs a code change:

| Constant | Value |
| --- | --- |
| `GIFT_PROMOTION_QUALIFYING_SKUS` | `house-espresso-250`, `colombia-huila-250`, `ethiopia-sidamo-250` |
| `GIFT_PROMOTION_GIFT_SKU` | `ethiopia-sidamo-250` |
| `GIFT_PROMOTION_THRESHOLD` | `3` |

The plugin finds the products by these SKUs, so they must match [Catalog](catalog.md).
Paid units of every qualifying SKU count toward the threshold, including a paid Ethiopia Sidamo.
The House Espresso Blend 1 kg variation (`house-espresso-1000`) and the gift itself do not count.

Activate **Gift Promotion**.
The plugin needs no settings.

The gift is a separate cart line at 0 ₴ with the detail **Gift: Free with 3 or more 250 g packs**, and its quantity cannot be changed.
A paid Ethiopia Sidamo stays on its own line at its regular price.
A cart holds at most one gift, however many packs it has.
If a shopper removes the gift while the cart still qualifies, it comes back right away.
The gift adds nothing to the subtotal, so it does not change the free shipping threshold from [Shipping and payment setup](shipping-setup.md).
The order keeps the gift as an Ethiopia Sidamo line at 0 ₴ with the same detail, and the [warehouse export](#warehouse-export-plugin) sends it as one unit of `ethiopia-sidamo-250`.

Every time the cart loads or its totals change, the plugin checks that the gift still has a unit of stock.
With stock management on for Ethiopia Sidamo, the gift needs one unit beyond the paid Ethiopia Sidamo in the cart and the stock that other shoppers' open checkouts have reserved.
The shopper's own checkout reservation does not count against them.
If no unit is left, also after the gift was already in the cart, the cart shows no gift and no error, and the paid items still check out.
A paid Ethiopia Sidamo always takes priority: adding one from the product page or through the Store API, such as an **Add to cart** button in a product block, removes the gift first, so the paid unit is not refused because of it.

If you deactivate **Gift Promotion**, a gift already saved in a shopper's cart is removed on the next page load with WooCommerce's notice that the product **has been removed from your cart because it has since been modified**.
The shopper's paid items, including a paid Ethiopia Sidamo, stay in the cart at their regular prices.
Reactivating the plugin adds the gift again to carts that qualify.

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
