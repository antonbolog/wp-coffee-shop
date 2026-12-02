import { test as base, expect, type Locator, type Page } from '@playwright/test';

export type CartItem = { slug: string; weight?: string; quantity: number };
export type Cart = {
  items: CartItem[];
  subtotal: number;
  delivery: 'Flat rate' | 'Free shipping';
  deliveryCost: number;
  deliveryTotal: number;
  pickupTotal: number;
  gift: boolean;
};

export const carts = {
  A: {
    items: [
      { slug: 'house-espresso-blend', weight: '250 g', quantity: 2 },
      { slug: 'colombia-huila', quantity: 1 },
    ],
    subtotal: 980,
    delivery: 'Flat rate',
    deliveryCost: 80,
    deliveryTotal: 1060,
    pickupTotal: 980,
    gift: true,
  },
  B: {
    items: [
      { slug: 'house-espresso-blend', weight: '250 g', quantity: 1 },
      { slug: 'colombia-huila', quantity: 2 },
    ],
    subtotal: 1000,
    delivery: 'Free shipping',
    deliveryCost: 0,
    deliveryTotal: 1000,
    pickupTotal: 1000,
    gift: true,
  },
  C: {
    items: [{ slug: 'house-espresso-blend', weight: '1 kg', quantity: 1 }],
    subtotal: 1050,
    delivery: 'Free shipping',
    deliveryCost: 0,
    deliveryTotal: 1050,
    pickupTotal: 1050,
    gift: false,
  },
} satisfies Record<string, Cart>;

export const shopper = {
  email: 'shopper@example.test',
  firstName: 'Test',
  lastName: 'Shopper',
  street: '1 Coffee Street',
  city: 'Kyiv',
  state: 'Kyiv',
  postcode: '01001',
  phone: '+380501234567',
};

export function price(amount: number): RegExp {
  const digits = String(amount).replace(/\B(?=(\d{3})+(?!\d))/g, '\\s');
  return new RegExp(`^\\s*${digits}\\s₴\\s*$`);
}

export function summaryValue(page: Page, label: string) {
  return page
    .locator('.wc-block-components-totals-item')
    .filter({ has: page.locator('.wc-block-components-totals-item__label').getByText(label, { exact: true }) })
    .locator('.wc-block-components-totals-item__value');
}

export const promotionEnabled = process.env.E2E_GIFT_PROMOTION !== '0';
export const brewingGuideEnabled = process.env.E2E_BREWING_GUIDE !== '0';

// Cart block rows and Checkout block summary items, without the loading placeholders.
function lineItems(page: Page) {
  return page
    .locator('.wc-block-cart-items__row, .wc-block-components-order-summary-item')
    .filter({ has: page.locator('.wc-block-components-product-name') });
}

const giftDetail = '.wc-block-components-product-details__gift';

export function paidLine(page: Page, name: string) {
  return lineItems(page)
    .filter({ hasNot: page.locator(giftDetail) })
    .filter({ has: page.locator('.wc-block-components-product-name').getByText(name, { exact: true }) });
}

export function lineTotal(line: Locator) {
  return line.locator('.wc-block-cart-item__total-price-and-sale-badge-wrapper .wc-block-components-product-price__value');
}

export async function expectGift(page: Page, expected: boolean): Promise<void> {
  await expect(lineItems(page).first()).toBeVisible();
  const gifts = lineItems(page).filter({ has: page.locator(giftDetail) });
  if (!expected) {
    await expect(gifts).toHaveCount(0);
    return;
  }

  await expect(gifts).toHaveCount(1);
  await expect(gifts.locator('.wc-block-components-product-name')).toHaveText('Ethiopia Sidamo');
  await expect(lineTotal(gifts)).toHaveText(price(0));
  const quantity = gifts.locator('.wc-block-components-quantity-selector__input, .wc-block-components-order-summary-item__quantity > [aria-hidden]');
  await expect.poll(() => quantity.evaluate((e) => (e instanceof HTMLInputElement ? e.value : e.textContent))).toBe('1');
}

// The Cart block shows no Subtotal row, so this reads the merchandise subtotal that free shipping uses.
export async function expectSubtotal(page: Page, amount: number): Promise<void> {
  await expect
    .poll(async () => {
      const response = await page.request.get('/wp-json/wc/store/v1/cart');
      const { totals } = await response.json();
      return Number(totals.total_items) / 10 ** totals.currency_minor_unit;
    })
    .toBe(amount);
}

export async function setCartQuantity(page: Page, name: string, quantity: number): Promise<void> {
  const input = paidLine(page, name).locator('.wc-block-components-quantity-selector__input');
  const updated = page.waitForResponse((r) => r.url().includes('/cart/update-item') && r.ok());
  await input.fill(String(quantity));
  await input.blur();
  await updated;
}

export async function addItems(page: Page, items: CartItem[]): Promise<void> {
  await page.goto('/cart/');
  await expect(page.getByRole('heading', { name: /cart is (currently )?empty/i })).toBeVisible();

  for (const item of items) {
    await page.goto(`/product/${item.slug}/`);
    const form = page.locator('form.cart');
    if (item.weight) await form.getByLabel('Weight').selectOption(item.weight);
    await form.getByLabel('Product quantity').fill(String(item.quantity));
    await form.getByRole('button', { name: 'Add to cart' }).click();
    await expect(page.getByText(/added to your cart/)).toBeVisible();
  }
}

const orderOrigins = new Set(
  ['http://localhost:8097', 'http://127.0.0.1:8097', ...(process.env.E2E_ORDER_ORIGINS ?? '').split(',')]
    .map((origin) => origin.trim())
    .filter(Boolean)
    .map((origin) => new URL(origin).origin),
);

export const ordersEnabled = process.env.E2E_PLACE_ORDER === '1';

export function isOrderOrigin(url: string): boolean {
  return orderOrigins.has(new URL(url).origin);
}

// Called right before any order submission or admin sign-in, so a redirect to another store stops the run.
export function assertOrderStore(url: string): void {
  if (!ordersEnabled) throw new Error('Order placement is disabled. Set E2E_PLACE_ORDER=1 for a local test store.');
  if (test.info().retry > 0) throw new Error('A test that submits an order must not be retried.');
  if (!isOrderOrigin(url)) throw new Error(`Refusing to place orders or sign in at ${new URL(url).origin}.`);
}

// Route handlers never see redirect hops, so guarded requests are sent here without following redirects.
export async function guardOrderRequests(page: Page): Promise<{ blocked: Promise<never> }> {
  let reportBlocked!: (error: Error) => void;
  const blocked = new Promise<never>((_, reject) => (reportBlocked = reject));
  blocked.catch(() => {});

  await page.route('**/*', async (route) => {
    const request = route.request();
    if (request.method() === 'GET' || request.method() === 'HEAD') return route.continue();

    const refuse = (reason: string) => {
      reportBlocked(new Error(`Blocked ${request.method()} ${request.url()}: ${reason}.`));
      return route.abort('blockedbyclient');
    };
    if (!isOrderOrigin(request.url())) return refuse('unapproved origin');
    const response = await route.fetch({ maxRedirects: 0 });
    if (response.status() >= 300 && response.status() < 400) {
      return refuse(`redirect to ${response.headers()['location'] ?? 'an unknown location'}`);
    }
    return route.fulfill({ response });
  });

  return { blocked };
}

type Fixtures = {
  checkoutWith: (cart: Cart) => Promise<void>;
  adminPage: Page;
};

export const test = base.extend<Fixtures>({
  checkoutWith: async ({ page }, use) => {
    await use(async (cart) => {
      await addItems(page, cart.items);

      await page.goto('/checkout/');
      await page.getByLabel('Email address').fill(shopper.email);
      const address = page.getByRole('group', { name: 'Shipping address' });
      await address.getByLabel('First name').fill(shopper.firstName);
      await address.getByLabel('Last name').fill(shopper.lastName);
      await address.getByLabel('Street address').fill(shopper.street);
      await address.getByLabel('Town / City').fill(shopper.city);
      await address.getByLabel('State / County').selectOption({ label: shopper.state });
      await address.getByLabel('Postcode / ZIP').fill(shopper.postcode);
      await address.getByLabel('Phone (optional)').fill(shopper.phone);
    });
  },

  adminPage: async ({ browser, baseURL }, use) => {
    const user = process.env.WP_ADMIN_USER;
    const password = process.env.WP_ADMIN_PASSWORD;
    if (!user || !password) throw new Error('Set WP_ADMIN_USER and WP_ADMIN_PASSWORD to verify orders in the admin.');

    const context = await browser.newContext({ baseURL });
    const page = await context.newPage();
    await page.goto('/wp-login.php');
    assertOrderStore(page.url());

    // Signing in through the request API keeps the password out of Playwright step titles.
    const loginUrl = new URL('/wp-login.php', page.url()).href;
    const response = await context.request.post(loginUrl, {
      form: { log: user, pwd: password, testcookie: '1', redirect_to: new URL('/wp-admin/', loginUrl).href },
      maxRedirects: 0,
    });
    expect(response.status(), 'admin sign-in should redirect').toBe(302);

    await page.goto('/wp-admin/');
    assertOrderStore(page.url());
    await expect(page.locator('#wpadminbar')).toBeVisible();

    await use(page);
    await context.close();
  },
});

export { expect };
