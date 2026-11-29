# Checkout validation

These guest checkout checks confirm the Ukraine shipping rule, the gift promotion, and the preferred delivery time.
Configure the store first with the [Store setup](store-setup.md) and [Shipping and payment setup](shipping-setup.md).

## Demo customer

Use a new private browser window for each cart, so you check out as a guest.
Use the demo name **Test Shopper**, email **shopper@example.test**, phone **+380501234567**, and address **1 Coffee Street, Kyiv, 01001, Ukraine**.
Select **Kyiv** in the **State / County** field.

## Carts

| Cart | Items | Gift | Subtotal | Delivery option | Total with delivery | Total with pickup |
| --- | --- | --- | ---: | --- | ---: | ---: |
| A | 2 × House Espresso Blend 250 g, 1 × Colombia Huila | 1 × Ethiopia Sidamo, 0 ₴ | 980 ₴ | Flat rate, 80 ₴ | 1 060 ₴ | 980 ₴ |
| B | 1 × House Espresso Blend 250 g, 2 × Colombia Huila | 1 × Ethiopia Sidamo, 0 ₴ | 1 000 ₴ | Free shipping only, 0 ₴ | 1 000 ₴ | 1 000 ₴ |
| C | 1 × House Espresso Blend 1 kg | None | 1 050 ₴ | Free shipping only, 0 ₴ | 1 050 ₴ | 1 050 ₴ |

Carts A and B hold three paid 250 g packs, so the [gift promotion](plugins.md#gift-promotion-plugin) adds one free Ethiopia Sidamo.
The gift does not change the subtotal, so cart A stays below the 1 000 ₴ free shipping threshold and cart B stays at it.

## Check each cart

1. In a new private window, open the [cart](http://localhost:8097/cart/) and confirm that it is empty.
   If it holds items, remove them.
2. Open the [shop](http://localhost:8097/shop/) and add the cart items.
   For **House Espresso Blend**, choose the weight and quantity on the product page.
   For **Colombia Huila**, set the quantity on the product page.
3. Open the [cart](http://localhost:8097/cart/) and check the **Gift** column: carts A and B show one **Ethiopia Sidamo** line at **0 ₴** with **Gift: Free with 3 or more 250 g packs**, and cart C shows none.
4. Open the [checkout](http://localhost:8097/checkout/) and check that **Order summary** shows the same gift and that **Subtotal** matches the table.
5. Under **Delivery**, keep **Ship** selected and fill in the demo contact and address.
6. Check the shipping options:
   - Cart A: **Flat rate** costs **80 ₴**, and **Free shipping** is not offered.
   - Carts B and C: **Free shipping** is the only option, and **Flat rate** is hidden.
7. Check that **Cash on delivery** is available and that the total matches **Total with delivery**.
8. Open the [cart](http://localhost:8097/cart/) and check that **Shipping** shows the same option and **Estimated total** matches **Total with delivery**.
   Return to the [checkout](http://localhost:8097/checkout/) and check that the gift still appears once and the totals are unchanged.
9. Check that **Preferred delivery time (optional)** is shown with the options **10:00–14:00** and **14:00–18:00**.
10. Under **Delivery**, select **Local pickup**, and check that **Coffee Shop Kyiv** is selectable and marked **FREE**.
11. Check that **Preferred delivery time** is no longer shown.
12. Check that **Cash on delivery** is available and that the total matches **Total with pickup**.

## Check the gift promotion

Use a new private window for each check, and start with an empty cart.

1. Add 2 × **Colombia Huila** and open the cart. There is no gift.
2. Set the quantity to 3. One **Ethiopia Sidamo** gift appears at **0 ₴**, and the gift quantity cannot be changed.
3. Set the quantity to 5. There is still exactly one gift.
4. Reload the cart, open the checkout, reload it, and return to the cart. The gift appears once on every page.
5. Set the quantity back to 2. The gift disappears from the cart and the checkout.
6. In a new window, add 1 × **Ethiopia Sidamo** and 2 × **Colombia Huila**. The cart shows a paid **Ethiopia Sidamo** line at **360 ₴** and a separate gift line at **0 ₴**, and the checkout **Subtotal** is **1 040 ₴**.
7. In a new window, add 1 × **House Espresso Blend 1 kg** and 2 × **Colombia Huila**. There is no gift, because the 1 kg bag does not count.

Place the three orders below: cart B, then cart A twice.

## Place the 1 000 ₴ order

1. In a new private window, open the [cart](http://localhost:8097/cart/) and confirm that it is empty.
2. Add the cart B items and open the [checkout](http://localhost:8097/checkout/).
3. Check that **Subtotal** in **Order summary** is **1 000 ₴**.
4. Under **Delivery**, keep **Ship** selected and fill in the demo contact and address.
5. Check that **Free shipping** is selected, **Cash on delivery** is selected, and the total is **1 000 ₴**.
6. Leave **Preferred delivery time** blank.
7. Select **Place Order** and save the order number.

## Place a delivery order with a preferred time

1. In a new private window, add the cart A items and open the [checkout](http://localhost:8097/checkout/).
2. Under **Delivery**, keep **Ship** selected and fill in the demo contact and address.
3. Check that **Flat rate** is selected at **80 ₴**, **Cash on delivery** is selected, and the total is **1 060 ₴**.
4. Set **Preferred delivery time** to **14:00–18:00**.
5. Select **Place Order** and save the order number.
   The confirmation page lists **Preferred delivery time** as **14:00–18:00**.

## Place a pickup order after choosing a time

1. In a new private window, add the cart A items and open the [checkout](http://localhost:8097/checkout/).
2. Under **Delivery**, keep **Ship** selected, fill in the demo contact and address, and set **Preferred delivery time** to **10:00–14:00**.
3. Select **Local pickup** and check that **Preferred delivery time** is no longer shown.
4. Check that **Coffee Shop Kyiv** is selected, **Cash on delivery** is selected, and the total is **980 ₴**.
5. Select **Place Order** and save the order number.

## Verify the order in the admin

Open the [WooCommerce order list](http://localhost:8097/wp-admin/admin.php?page=wc-orders) and open each order.
Every order has **Payment via Cash on delivery** and the customer **Guest**.

| Check | Cart B, blank time | Cart A, 14:00–18:00 | Cart A, pickup |
| --- | --- | --- | --- |
| Items | House Espresso Blend - 250 g × 1, Colombia Huila × 2 | House Espresso Blend - 250 g × 2, Colombia Huila × 1 | House Espresso Blend - 250 g × 2, Colombia Huila × 1 |
| Gift line | Ethiopia Sidamo × 1, 0 ₴, **Gift: Free with 3 or more 250 g packs** | Ethiopia Sidamo × 1, 0 ₴, **Gift: Free with 3 or more 250 g packs** | Ethiopia Sidamo × 1, 0 ₴, **Gift: Free with 3 or more 250 g packs** |
| Shipping line | Free shipping, 0 ₴ | Flat rate, 80 ₴ | Local pickup (Coffee Shop Kyiv), 0 ₴ |
| Order total | 1 000 ₴ | 1 060 ₴ | 980 ₴ |
| Preferred delivery time in the **Shipping** column | Not shown | 14:00–18:00 | Not shown |
| **Warehouse export** | Exported, with a warehouse order ID | Exported, with a warehouse order ID | Exported, with a warehouse order ID |

The warehouse export runs in the background, so an order can show **Queued** for up to about 15 seconds after checkout.
Check in [Warehouse export](warehouse-export.md#check-the-export) that each receipt lists `ethiopia-sidamo-250` with quantity 1 next to the paid SKUs.
Record the order numbers and the actual gift line, shipping line, payment method, total, preferred delivery time, warehouse order ID, and receipt items in the Jira ticket.
