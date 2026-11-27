# Shipping and payment setup

These WooCommerce Admin steps configure delivery, pickup, and payment.
Complete [General settings](store-setup.md#general-settings) first, so the store sells to Ukraine in hryvnia.

| Option | Cost | Available |
| --- | ---: | --- |
| Flat rate | 80 ₴ | Ukrainian address, merchandise subtotal below 1 000 ₴ |
| Free shipping | 0 ₴ | Ukrainian address, merchandise subtotal of 1 000 ₴ or more, in place of Flat rate |
| Local pickup at Coffee Shop Kyiv | 0 ₴ | Every subtotal |

Cash on delivery is available for every option.

## Delivery in Ukraine

On a store set up before this guide, the Ukraine zone already exists.
Open **WooCommerce > Settings > Shipping**, select **Edit** on the **Ukraine** zone, check that **Flat rate** costs `80`, and continue from step 6.

1. Open **WooCommerce > Settings > Shipping** and select **Add zone**.
2. Set **Zone name** to `Ukraine`.
3. In **Zone regions**, remove **Everywhere**, type `Ukraine`, and select the **Ukraine** checkbox.
4. Select **Add shipping method**, choose **Flat rate**, and select **Continue**.
5. Keep **Name** as `Flat rate`, set **Tax status** to **None** and **Cost** to `80`, and select **Save zone and method**.
6. In the **Ukraine** zone, select **Add shipping method**, choose **Free shipping**, and select **Continue**.
7. Keep **Name** as `Free shipping`, set **Free shipping requires** to **A minimum order amount**, and set **Minimum order amount** to `1000`.
8. Leave **Apply minimum order rule before coupon discount** cleared, and save the method.

The **Ukraine** zone now lists **Flat rate** and **Free shipping**.

## Hide Flat rate when free shipping applies

1. Open **WooCommerce > Settings > Shipping > Shipping settings**.
2. Select **Hide shipping rates when free shipping is available**.
3. Select **Save changes**.

A cart of 1 000 ₴ or more then offers only **Free shipping** for delivery.
Local pickup stays available.

## Pickup in Kyiv

1. Open **WooCommerce > Settings > Shipping > Local pickup**.
2. Select **Enable local pickup** and set **Title** to `Local pickup`.
3. Leave **Add a price for customers who choose local pickup** cleared, so pickup is free.
4. Select **Add pickup location** and enter:
   - **Location name:** `Coffee Shop Kyiv`
   - **Address:** `1 Coffee Street`
   - **City:** `Kyiv`
   - **Postcode / ZIP:** `01001`
   - **Country / State:** **Kyiv** under Ukraine
   - **Pickup details:** `Pick up during opening hours.`
5. Select **Done**, then **Save changes**.

## Cash on delivery

1. Open **WooCommerce > Settings > Payments**, find **Cash on delivery** under **Take offline payments**, and open its settings.
2. Select **Enable cash on delivery payments**.
3. Set **Description** to `Pay in cash when your order is delivered or collected.` and **Instructions** to `Pay in cash when you receive your order.`
4. Leave **Enable for shipping methods** empty, so cash on delivery is available for Flat rate, Free shipping, and Local pickup.
5. Select **Save changes**.

Check the result with [Checkout validation](checkout-validation.md).
