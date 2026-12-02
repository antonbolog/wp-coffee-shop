# Brewing Guide

A store manager can add an optional Brewing Guide to a coffee product: the brewing method, the coffee dose, the water volume, and the brew time.
The product page shows the saved values in a **Brewing Guide** section and shows no section when the product has no guide.

The fields come from a field group that you create by hand in [Advanced Custom Fields](https://wordpress.org/plugins/advanced-custom-fields/) (ACF).
The section on the product page comes from the [Brewing Guide plugin](plugins.md#brewing-guide-plugin) in `plugins/brewing-guide`.
The field group and the guide values live in the store database, not in Git, so repeat these steps on every new store.

## Install Advanced Custom Fields

`make setup` installs and activates Advanced Custom Fields 6.8.12 from WordPress.org after WooCommerce.
Like the WooCommerce install, it never replaces an installed plugin, because WP-CLI runs `wp plugin install` without `--force`.

| State before `make setup` | Result | Output |
| --- | --- | --- |
| Not installed | Installs 6.8.12 and activates it. | `Installing Advanced Custom Fields (ACF®) (6.8.12)`, `Plugin 'advanced-custom-fields' activated.`, `Success: Installed 1 of 1 plugins.` |
| Installed at 6.8.12, active | Nothing changes. | `Warning: advanced-custom-fields: Plugin already installed.`, `Warning: Plugin 'advanced-custom-fields' is already active.`, `Success: Plugin already installed.` |
| Installed at 6.8.12, inactive | Activates it. | `Warning: advanced-custom-fields: Plugin already installed.`, `Plugin 'advanced-custom-fields' activated.`, `Success: Plugin already installed.` |
| Installed at another version | Keeps that version and activates it. | The same warnings as the active row, with no version change. |

These results were recorded on a fresh verify store on 2026-12-02 with WP-CLI 2.12.0.
The last row was checked by installing ACF 6.8.11 on that throwaway store first.

To compare the installed version with the pin, run the read-only check from [Upgrade an existing local store](upgrade.md):

```sh
docker compose run --rm cli wp plugin get advanced-custom-fields --field=version
```

It prints `6.8.12` on a store that matches the `Makefile` pin.

## Create the field group

Sign in to the [WordPress admin](http://localhost:8097/wp-admin/) with the [local admin credentials](../README.md#local-store).

1. Open **ACF > Field Groups** and select **Add New**.
2. Set the title to `Brewing Guide`.
3. Add the four fields below in this order.
   For each one, select **Add Field**, choose the **Field Type**, type the **Field Label**, and replace the generated **Field Name** with the name in the table.
   The plugin reads the values by these names, so copy them exactly.

   | Field Label | Field Name | Field Type | Settings |
   | --- | --- | --- | --- |
   | `Brewing method` | `brewing_method` | Select | **Choices**, one per line: `Espresso`, `Pour-over`, `French press`, `AeroPress`, `Moka pot`. In **Validation**, turn on **Allow Null**. |
   | `Coffee dose` | `brewing_dose_g` | Number | In **Validation**, set **Minimum Value** to `1`. In **Presentation**, set **Step Size** to `0.1` and **Append** to `g`. |
   | `Water volume` | `brewing_water_ml` | Number | In **Validation**, set **Minimum Value** to `1`. In **Presentation**, set **Step Size** to `1` and **Append** to `ml`. |
   | `Brew time` | `brewing_time_s` | Number | In **Validation**, set **Minimum Value** to `1`. In **Presentation**, set **Step Size** to `1`, **Instructions** to `In seconds`, and **Append** to `s`. |

   A choice typed without a colon uses the same text as its value and its label.
   Leave **Required** off for every field, so that clearing all four removes the guide.
4. Under **Settings > Location Rules**, set **Show this field group if** to **Post Type** **is equal to** **Product**.
5. Select **Save Changes**.

## Activate the plugin

Open **Plugins > Installed Plugins** and select **Activate** next to **Brewing Guide**.
The plugin needs WooCommerce and Advanced Custom Fields to be active first, and it has no settings.

## Enter the guides

Open each product in **Products**, fill in the **Brewing Guide** box below **Product data**, and select **Update**.

| Product | Brewing method | Coffee dose | Water volume | Brew time |
| --- | --- | ---: | ---: | ---: |
| Colombia Huila | Pour-over | `15` | `250` | `210` |
| House Espresso Blend | Espresso | `18` | `36` | `28` |
| Ethiopia Sidamo | empty | empty | empty | empty |

House Espresso Blend keeps one guide on the parent product.
ACF shows the box on the product edit screen, not in the variation panels, so both weights show the same guide.

## What the product page shows

The section lists the filled fields in a fixed order, with units:

| Field | Saved value | Shown as |
| --- | --- | --- |
| Brewing method | `Pour-over` | `Pour-over` |
| Coffee dose | `15` | `15 g` |
| Water volume | `250` | `250 ml` |
| Brew time under 60 seconds | `28` | `28 s` |
| Brew time of 60 seconds or more | `210`, `240` | `3 min 30 s`, `4 min` |

An empty field has no row, and a product with all four fields empty has no section.
Switching between the House Espresso Blend weights leaves the section unchanged.
Related products, product grids, and other product collections never show the guide.
Values are escaped, so HTML typed into a field shows as text.

The section belongs to the **Product Details** block (`woocommerce/product-details`) and shows above the description tabs.
The Coffee Shop theme's Single Product template in `themes/coffee-shop/templates/single-product.html` has this block below the purchase panel, so the price, the dispatch estimate, and **Add to cart** stay above the guide.
A Single Product template without **Product Details** shows no guide, for example WooCommerce's classic template or a copy edited in the Site Editor that removes the block.

The plugin reads the stored values directly and calls no ACF function.
If ACF is deactivated, the field group disappears from the edit screen, but the saved guides still show on the product pages.

## Check the guide

Run the automated checks in [Playwright checkout tests](playwright-tests.md), which include `e2e/brewing-guide.spec.ts`.
The suite never changes products, so check the admin edits by hand.
Restore every value at the end of each check.

1. **Edit one recipe.**
   On House Espresso Blend, change **Brew time** to `30` and select **Update**.
   The House Espresso Blend page shows `30 s`, and the Colombia Huila page still shows `3 min 30 s`.
   Set **Brew time** back to `28` and select **Update**.
2. **Clear a guide.**
   On Colombia Huila, set **Brewing method** to the empty choice, clear the three numbers, and select **Update**.
   The product page shows no **Brewing Guide** section, while the price, `Ships in 1–2 business days`, the quantity, and **Add to cart** still work.
   Add one Colombia Huila to the cart to check the purchase, then empty the cart.
   Enter the Colombia Huila guide again from [Enter the guides](#enter-the-guides).
3. **Partial guide.**
   On House Espresso Blend, clear **Water volume** and select **Update**.
   The section shows the method, dose, and brew time rows and no water row.
   Set **Water volume** back to `36` and select **Update**.

Finally, run `e2e/brewing-guide.spec.ts` again to confirm that the restored values match the table.
