import { carts, expect, expectGift, expectSubtotal, price, promotionEnabled, summaryValue, test } from './store';

for (const [name, cart] of Object.entries(carts)) {
  test(`cart ${name} offers the expected delivery, pickup, and payment`, async ({ page, checkoutWith }) => {
    await checkoutWith(cart);
    await expect(summaryValue(page, 'Subtotal')).toHaveText(price(cart.subtotal));

    const options = page.getByRole('group', { name: 'Shipping options' }).getByRole('radio');
    await expect(options).toHaveCount(1);
    await expect(options).toBeChecked();
    if (cart.delivery === 'Flat rate') {
      await expect(options).toHaveAccessibleName(new RegExp(`^Flat rate ${cart.deliveryCost}\\s₴$`));
    } else {
      await expect(options).toHaveAccessibleName(/^Free shipping/);
    }
    await expect(page.getByRole('radio', { name: 'Cash on delivery' })).toBeChecked();
    await expect(summaryValue(page, 'Total')).toHaveText(price(cart.deliveryTotal));
    if (promotionEnabled) await expectGift(page, cart.gift);

    await page.goto('/cart/');
    if (promotionEnabled) await expectGift(page, cart.gift);
    await expectSubtotal(page, cart.subtotal);
    const shipping = page.locator('.wc-block-components-totals-shipping');
    await expect(shipping).toContainText(cart.delivery);
    await expect(shipping).not.toContainText(cart.delivery === 'Flat rate' ? 'Free shipping' : 'Flat rate');
    await expect(summaryValue(page, 'Estimated total')).toHaveText(price(cart.deliveryTotal));

    await page.goto('/checkout/');
    if (promotionEnabled) await expectGift(page, cart.gift);
    await expect(summaryValue(page, 'Subtotal')).toHaveText(price(cart.subtotal));
    await expect(summaryValue(page, 'Total')).toHaveText(price(cart.deliveryTotal));

    await page.getByRole('radio', { name: 'Local pickup' }).check();
    const pickup = page.getByRole('radio', { name: /^Coffee Shop Kyiv/ });
    await expect(pickup).toBeChecked();
    await expect(pickup).toHaveAccessibleName(/^Coffee Shop Kyiv free\b/i);
    await expect(page.getByRole('radio', { name: 'Cash on delivery' })).toBeChecked();
    await expect(summaryValue(page, 'Total')).toHaveText(price(cart.pickupTotal));
  });
}
