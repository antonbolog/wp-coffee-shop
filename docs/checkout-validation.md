# Checkout validation

These guest checkout checks confirm the Ukraine shipping rule.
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
7. Under **Delivery**, select **Local pickup**, and check that **Coffee Shop Kyiv** is selectable and marked **FREE**.
8. Check that **Cash on delivery** is available and that the total matches **Total with pickup**.

Place an order only for cart B.

## Place the 1 000 ₴ order

1. In a new private window, open the [cart](http://localhost:8097/cart/) and confirm that it is empty.
2. Add the cart B items and open the [checkout](http://localhost:8097/checkout/).
3. Check that **Subtotal** in **Order summary** is **1 000 ₴**.
4. Under **Delivery**, keep **Ship** selected and fill in the demo contact and address.
5. Check that **Free shipping** is selected, **Cash on delivery** is selected, and the total is **1 000 ₴**.
6. Select **Place Order** and save the order number.

## Verify the order in the admin

Open the [WooCommerce order list](http://localhost:8097/wp-admin/admin.php?page=wc-orders) and open the order.

| Check | Expected |
| --- | --- |
| Items | House Espresso Blend - 250 g × 1 (SKU `house-espresso-250`), Colombia Huila × 2 (SKU `colombia-huila-250`) |
| Shipping line | Free shipping, 0 ₴ |
| Payment | Payment via Cash on delivery |
| Order total | 1 000 ₴ |
| Customer | Guest |

Record the order number and the actual shipping line, payment method, and total in the Jira ticket.
