import { expect, test, type Page } from '@playwright/test';
import { brewingGuideEnabled } from './store';

test.skip(!brewingGuideEnabled, 'Brewing Guide checks are disabled with E2E_BREWING_GUIDE=0.');

async function openProduct(page: Page, slug: string) {
  await page.goto(`/product/${slug}/`);
  await expect(page.locator('form.cart').getByRole('button', { name: 'Add to cart' })).toBeVisible();
  return page.locator('.brewing-guide');
}

async function expectGuide(page: Page, rows: [string, string][]): Promise<void> {
  const guide = page.locator('.brewing-guide');
  await expect(guide).toHaveCount(1);
  await expect(guide.getByRole('heading', { name: 'Brewing Guide' })).toBeVisible();
  await expect(guide.locator('dt')).toHaveText(rows.map(([term]) => term));
  await expect(guide.locator('dd')).toHaveText(rows.map(([, value]) => value));
}

test('Colombia Huila shows its pour-over guide and keeps its dispatch estimate', async ({ page }) => {
  await openProduct(page, 'colombia-huila');
  await expectGuide(page, [
    ['Brewing method', 'Pour-over'],
    ['Coffee dose', '15 g'],
    ['Water volume', '250 ml'],
    ['Brew time', '3 min 30 s'],
  ]);
  await expect(page.locator('.wp-block-woocommerce-product-price + .dispatch-estimate')).toHaveText('Ships in 1–2 business days');
});

test('House Espresso Blend keeps one espresso guide across both weights', async ({ page }) => {
  await openProduct(page, 'house-espresso-blend');
  const rows: [string, string][] = [
    ['Brewing method', 'Espresso'],
    ['Coffee dose', '18 g'],
    ['Water volume', '36 ml'],
    ['Brew time', '28 s'],
  ];
  await expectGuide(page, rows);

  const weight = page.locator('form.cart').getByLabel('Weight');
  for (const option of ['250 g', '1 kg']) {
    await weight.selectOption(option);
    await expect(page.locator('form.cart').getByRole('button', { name: 'Add to cart' })).toBeEnabled();
    await expectGuide(page, rows);
  }
});

test('Ethiopia Sidamo without a guide shows no Brewing Guide section', async ({ page }) => {
  const guide = await openProduct(page, 'ethiopia-sidamo');
  await expect(guide).toHaveCount(0);
  await expect(page.getByRole('heading', { name: 'Brewing Guide' })).toHaveCount(0);
});
