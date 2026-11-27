import { test as base, expect, type Page } from '@playwright/test';

export type CartItem = { slug: string; weight?: string; quantity: number };
export type Cart = {
  items: CartItem[];
  subtotal: number;
  delivery: 'Flat rate' | 'Free shipping';
  deliveryCost: number;
  deliveryTotal: number;
  pickupTotal: number;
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
  },
  C: {
    items: [{ slug: 'house-espresso-blend', weight: '1 kg', quantity: 1 }],
    subtotal: 1050,
    delivery: 'Free shipping',
    deliveryCost: 0,
    deliveryTotal: 1050,
    pickupTotal: 1050,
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
      await page.goto('/cart/');
      await expect(page.getByRole('heading', { name: /cart is (currently )?empty/i })).toBeVisible();

      for (const item of cart.items) {
        await page.goto(`/product/${item.slug}/`);
        const form = page.locator('form.cart');
        if (item.weight) await form.getByLabel('Weight').selectOption(item.weight);
        await form.getByLabel('Product quantity').fill(String(item.quantity));
        await form.getByRole('button', { name: 'Add to cart' }).click();
        await expect(page.getByText(/added to your cart/)).toBeVisible();
      }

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
