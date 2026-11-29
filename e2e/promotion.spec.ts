import { addItems, expect, expectGift, expectSubtotal, lineTotal, paidLine, price, promotionEnabled, setCartQuantity, test } from './store';

test.skip(!promotionEnabled, 'Gift promotion checks are disabled with E2E_GIFT_PROMOTION=0.');

test('the gift follows the qualifying quantity across Cart and Checkout', async ({ page }) => {
  await addItems(page, [{ slug: 'colombia-huila', quantity: 2 }]);
  await page.goto('/cart/');
  await expectGift(page, false);

  await setCartQuantity(page, 'Colombia Huila', 3);
  await expectGift(page, true);
  await expectSubtotal(page, 1020);

  await setCartQuantity(page, 'Colombia Huila', 5);
  await expectGift(page, true);
  await expectSubtotal(page, 1700);

  await page.reload();
  await expectGift(page, true);
  await page.goto('/checkout/');
  await expectGift(page, true);
  await expectSubtotal(page, 1700);
  await page.reload();
  await expectGift(page, true);
  await page.goto('/cart/');
  await expectGift(page, true);

  await setCartQuantity(page, 'Colombia Huila', 2);
  await expectGift(page, false);
  await expectSubtotal(page, 680);
  await page.goto('/checkout/');
  await expectGift(page, false);
});

test('a paid Ethiopia Sidamo counts and stays a separate paid line', async ({ page }) => {
  await addItems(page, [
    { slug: 'ethiopia-sidamo', quantity: 1 },
    { slug: 'colombia-huila', quantity: 2 },
  ]);

  for (const path of ['/cart/', '/checkout/']) {
    await page.goto(path);
    await expectGift(page, true);
    await expect(lineTotal(paidLine(page, 'Ethiopia Sidamo'))).toHaveText(price(360));
    await expectSubtotal(page, 1040);
  }

  await page.goto('/cart/');
  await setCartQuantity(page, 'Ethiopia Sidamo', 2);
  await expectGift(page, true);
  await expect(lineTotal(paidLine(page, 'Ethiopia Sidamo'))).toHaveText(price(720));
  await expectSubtotal(page, 1400);
});

test('the 1 kg House Espresso Blend does not count toward the gift', async ({ page }) => {
  await addItems(page, [
    { slug: 'house-espresso-blend', weight: '1 kg', quantity: 1 },
    { slug: 'colombia-huila', quantity: 2 },
  ]);

  for (const path of ['/cart/', '/checkout/']) {
    await page.goto(path);
    await expectGift(page, false);
    await expectSubtotal(page, 1730);
  }
});
