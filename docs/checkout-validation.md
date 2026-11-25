# Checkout validation

These guest checkout checks confirm the Ukraine shipping rule and the preferred delivery time.
Configure the store first with the [README admin steps](../README.md#configure-the-store-in-the-admin) and [Shipping and payment setup](shipping-setup.md).

## Demo customer

Use a new private browser window for each cart, so you check out as a guest.
Use the demo name **Test Shopper**, email **shopper@example.test**, phone **+380501234567**, and address **1 Coffee Street, Kyiv, 01001, Ukraine**.
Select **Kyiv** in the **State / County** field.

## Carts

| Cart | Items | Subtotal | Delivery option | Total with delivery | Total with pickup |
| --- | --- | ---: | --- | ---: | ---: |
| A | 2 × House Espresso Blend 250 g, 1 × Colombia Huila | 980 ₴ | Flat rate, 80 ₴ | 1 060 ₴ | 980 ₴ |
| B | 1 × House Espresso Blend 250 g, 2 × Colombia Huila | 1 000 ₴ | Free shipping only, 0 ₴ | 1 000 ₴ | 1 000 ₴ |
| C | 1 × House Espresso Blend 1 kg | 1 050 ₴ | Free shipping only, 0 ₴ | 1 050 ₴ | 1 050 ₴ |

## Check each cart

1. In a new private window, open the [cart](http://localhost:8097/cart/) and confirm that it is empty.
   If it holds items, remove them.
2. Open the [shop](http://localhost:8097/shop/) and add the cart items.
   For **House Espresso Blend**, choose the weight and quantity on the product page.
   For **Colombia Huila**, set the quantity on the product page.
3. Open the [checkout](http://localhost:8097/checkout/) and check that **Subtotal** in **Order summary** matches the table.
4. Under **Delivery**, keep **Ship** selected and fill in the demo contact and address.
5. Check the shipping options:
   - Cart A: **Flat rate** costs **80 ₴**, and **Free shipping** is not offered.
   - Carts B and C: **Free shipping** is the only option, and **Flat rate** is hidden.
6. Check that **Cash on delivery** is available and that the total matches **Total with delivery**.
7. Check that **Preferred delivery time (optional)** is shown with the options **10:00–14:00** and **14:00–18:00**.
8. Under **Delivery**, select **Local pickup**, and check that **Coffee Shop Kyiv** is selectable and marked **FREE**.
9. Check that **Preferred delivery time** is no longer shown.
10. Check that **Cash on delivery** is available and that the total matches **Total with pickup**.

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
| Shipping line | Free shipping, 0 ₴ | Flat rate, 80 ₴ | Local pickup (Coffee Shop Kyiv), 0 ₴ |
| Order total | 1 000 ₴ | 1 060 ₴ | 980 ₴ |
| Preferred delivery time in the **Shipping** column | Not shown | 14:00–18:00 | Not shown |
| **Warehouse export** | Exported, with a warehouse order ID | Exported, with a warehouse order ID | Exported, with a warehouse order ID |

The warehouse export runs in the background, so an order can show **Queued** for up to about 15 seconds after checkout.
Record the order numbers and the actual shipping line, payment method, total, preferred delivery time, and warehouse order ID in the Jira ticket.
