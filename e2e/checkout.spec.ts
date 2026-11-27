import { carts, expect, price, summaryValue, test } from './store';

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

    await page.getByRole('radio', { name: 'Local pickup' }).check();
    const pickup = page.getByRole('radio', { name: /^Coffee Shop Kyiv/ });
    await expect(pickup).toBeChecked();
    await expect(pickup).toHaveAccessibleName(/^Coffee Shop Kyiv free\b/i);
    await expect(page.getByRole('radio', { name: 'Cash on delivery' })).toBeChecked();
    await expect(summaryValue(page, 'Total')).toHaveText(price(cart.pickupTotal));
  });
}
