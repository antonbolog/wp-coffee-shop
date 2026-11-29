import { assertOrderStore, carts, expect, expectGift, guardOrderRequests, ordersEnabled, price, promotionEnabled, summaryValue, test } from './store';

// A failed assertion after Place Order must never submit a second order.
test.describe.configure({ retries: 0 });
test.skip(!ordersEnabled, 'Order placement is disabled. Set E2E_PLACE_ORDER=1 for a local test store.');

test('guest order for cart B is placed and shown correctly in the admin', async ({ page, checkoutWith, adminPage }) => {
  const { blocked } = await guardOrderRequests(page);

  await checkoutWith(carts.B);
  await expect(summaryValue(page, 'Subtotal')).toHaveText(price(1000));
  const options = page.getByRole('group', { name: 'Shipping options' }).getByRole('radio');
  await expect(options).toHaveCount(1);
  await expect(options).toHaveAccessibleName(/^Free shipping/);
  await expect(options).toBeChecked();
  await expect(page.getByRole('radio', { name: 'Cash on delivery' })).toBeChecked();
  await expect(page.getByLabel('Preferred delivery time (optional)')).toHaveValue('');
  await expect(summaryValue(page, 'Total')).toHaveText(price(1000));
  if (promotionEnabled) await expectGift(page, true);

  assertOrderStore(page.url());
  await page.getByRole('button', { name: 'Place Order' }).click();
  await Promise.race([page.waitForURL(/\/order-received\/\d+\//), blocked]);

  const orderId = page.url().match(/\/order-received\/(\d+)\//)![1];
  const orderNumber = (
    await page
      .locator('.wc-block-order-confirmation-summary-list-item')
      .filter({ hasText: 'Order #' })
      .locator('.wc-block-order-confirmation-summary-list-item__value')
      .innerText()
  ).trim();
  console.log(`Placed order ${orderNumber} (ID ${orderId})`);

  await adminPage.goto(`/wp-admin/admin.php?page=wc-orders&action=edit&id=${orderId}`);
  assertOrderStore(adminPage.url());
  await expect(adminPage.locator('#order_data h2')).toHaveText(`Order #${orderNumber}`);
  await expect(adminPage.locator('.woocommerce-order-data__meta')).toContainText('Payment via Cash on delivery');
  await expect(adminPage.locator('#customer_user')).toHaveValue('');
  await expect(adminPage.locator('#select2-customer_user-container')).toHaveText('Guest');

  if (promotionEnabled) {
    const items = adminPage.locator('#order_line_items tr.item');
    await expect(items).toHaveCount(3);
    const gift = items.filter({ hasText: 'Free with 3 or more 250 g packs' });
    await expect(gift).toHaveCount(1);
    await expect(gift.locator('.wc-order-item-name')).toHaveText('Ethiopia Sidamo');
    await expect(gift.locator('.wc-order-item-sku')).toContainText('ethiopia-sidamo-250');
    await expect(gift.locator('td.quantity .view')).toContainText(/\b1\b/);
    await expect(gift.locator('td.line_cost .view')).toHaveText(price(0));
  }

  const shippingLines = adminPage.locator('#order_shipping_line_items tr.shipping');
  await expect(shippingLines).toHaveCount(1);
  await expect(shippingLines.locator('td.name .view').first()).toHaveText('Free shipping');
  await expect(shippingLines.locator('td.line_cost .view')).toHaveText(price(0));

  const totals = adminPage.locator('table.wc-order-totals').first();
  await expect(totals.locator('tr', { hasText: 'Shipping:' }).locator('td.total')).toHaveText(price(0));
  await expect(totals.locator('tr', { hasText: 'Order Total:' }).locator('td.total')).toHaveText(price(1000));
});
