# Coffee Shop theme

The theme source lives in `themes/coffee-shop`.
It is a child theme of Twenty Twenty-Five with the warm editorial storefront from the Coffee Shop Directions design, Direction A.
It brands the shared header and footer, the homepage, the catalogue, and the product page, and other pages keep Twenty Twenty-Five's templates with the new colors and fonts.

## Design tokens

`theme.json` holds the palette, typography, spacing, and layout widths.

- Colors: Cream `#F4ECE0` for the page, Parchment `#EADFCE` for cards and alternate sections, Espresso `#2B1D14` for text and dark buttons, Roast muted `#5A4535` for secondary text, Terracotta `#A8481F` for the main button, links, and eyebrows, and Rule `#D8C9B4` for borders.
- Fonts: Newsreader for headings and Source Sans 3 for body text, self-hosted as WOFF2 files in `assets/fonts/` with their OFL licenses.
  Source Sans 3 includes Cyrillic.
  Newsreader has no Cyrillic subset, so Cyrillic headings use Georgia.
- Font sizes keep Twenty Twenty-Five's slugs, from **Small** to **XX-Large**, so the parent's templates and patterns still resolve them.
- Spacing uses an 8 px base: 8, 16, 24, 32, 48, 64, and 96 px.
- Content width is 1152 px and wide width is 1280 px.

`style.css` holds the layout rules that blocks cannot express, such as the header bar, the card grid, and the photo fallback.

## Templates, parts, and patterns

| File | Use |
| --- | --- |
| `parts/header.html` | Shared header from the **Header with Shop and Cart** pattern. |
| `parts/footer.html` | Shared footer from the **Footer with Shop and Cart** pattern. |
| `templates/front-page.html` | Homepage: the **Home hero** and **Home coffees** patterns. |
| `templates/archive-product.html` | Shop and product category pages. |
| `templates/single-product.html` | Product page. |

The homepage template is used for the site's front page whether **Settings > Reading** shows the latest posts or a static page.

The header holds the site title, the navigation, a Shop link, and the WooCommerce Mini-Cart.
From 600 px, the navigation shows Home and Shop next to a Cart pill with the item count.
Below 600 px, the bar shows the menu button, the site title, Shop, and the cart icon with its count, and the menu lists Home, Shop, and Cart.
WooCommerce hides the Mini-Cart on the cart and checkout pages, so the bar shows a Cart link there instead.

The homepage lists the first three products by publish date with the WooCommerce Product Collection block.
The Shop uses the same block with the catalogue query, in three columns from 782 px and one column below.
Simple products show **Add to cart**, and variable products show **Select options**.

The product page puts the title, short description, and a purchase panel before the product image, so on a phone the price and Add to cart show without scrolling past the image.
The panel holds the main price, the dispatch estimate, the weight selector for variable products, the quantity, and Add to cart.
The purchase controls are WooCommerce's own Product Price and Add to Cart Form blocks.

## Photos

Products and the homepage hero work without photos.
Where a photo is missing, the layout shows a warm Parchment panel in its place.

To set the hero photo:

1. Open **Appearance > Editor > Templates** and select **Front Page**.
2. Select the empty panel next to the headline, which is a Cover block, and choose **Add media** in the block toolbar.
3. Upload or choose the photo, enter its alternative text, and select **Save**.

To set a product photo, open the product in **Products**, choose **Set product image** in the **Product image** box, enter the alternative text, and select **Update**.

The product cards show the product's short description when it has one.
Fill it in under **Product short description** on the product's edit screen.

## Mount

`compose.yaml` mounts `./themes/coffee-shop` read-only at `wp-content/themes/coffee-shop` in the `wordpress` and `cli` services, the same way as the [plugins](plugins.md).
Run `make up` to start the store with the mount.

WordPress caches the list of theme patterns until the theme version changes.
When you add or rename a file in `patterns/`, raise `Version` in `style.css`.

## Activate

1. Open **Appearance > Themes**.
2. Find **Coffee Shop** and select **Activate**.

Twenty Twenty-Five must stay installed, because the child theme loads its templates and styles.
To return to the previous look, activate **Twenty Twenty-Five** again.
Customizations made in the Site Editor belong to the active theme, so changes saved for Twenty Twenty-Five do not carry over to Coffee Shop.
Saving a template or part in the Site Editor stores a copy in the database that replaces the theme file, and **Reset** in the Site Editor returns to the file.
