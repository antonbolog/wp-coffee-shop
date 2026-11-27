# Catalog

The store sells three coffees: two simple products and one variable product with two weights.
Complete [General settings](store-setup.md#general-settings) first, so prices show in hryvnia.

## Simple products

Create each simple product in **Products > Add New Product**:

| Name | Description | Regular price | SKU (Inventory) | Weight, kg (Shipping) |
| --- | --- | ---: | --- | ---: |
| Ethiopia Sidamo | Floral, with notes of citrus. 250 g bag. | 360 | `ethiopia-sidamo-250` | 0.25 |
| Colombia Huila | Balanced, with notes of caramel and red fruit. 250 g bag. | 340 | `colombia-huila-250` | 0.25 |

Select **Publish** after filling in each product.

## Variable product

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

## Result

The [shop](http://localhost:8097/shop/) now lists three products, with House Espresso Blend priced from 320 ₴ to 1 050 ₴.
With **Post name** permalinks, the product pages are `/product/ethiopia-sidamo/`, `/product/colombia-huila/`, and `/product/house-espresso-blend/`.
