# Coffee Shop theme

The theme source lives in `themes/coffee-shop`.
It is a child theme of Twenty Twenty-Five and changes only the WooCommerce single product template and its styles.
Other pages look the same as with Twenty Twenty-Five.

The product page puts the title, short description, and a purchase panel before the product image, so on a phone the price and Add to cart show without scrolling past the image.
The panel holds the main price, the dispatch estimate, the weight selector for variable products, the quantity, and Add to cart.
The purchase controls are WooCommerce's own Product Price and Add to Cart Form blocks.

## Mount

`compose.yaml` mounts `./themes/coffee-shop` read-only at `wp-content/themes/coffee-shop` in the `wordpress` and `cli` services, the same way as the [plugins](plugins.md).
Run `make up` to start the store with the mount.

## Activate

1. Open **Appearance > Themes**.
2. Find **Coffee Shop** and select **Activate**.

Twenty Twenty-Five must stay installed, because the child theme loads its templates and styles.
To return to the previous look, activate **Twenty Twenty-Five** again.
Customizations made in the Site Editor belong to the active theme, so changes saved for Twenty Twenty-Five do not carry over to Coffee Shop.
