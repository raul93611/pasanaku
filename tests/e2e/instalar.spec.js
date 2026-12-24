// Instalar app — install card in Perfil, manifest and icons.
// Uses no database fixtures. Chrome's install offer is simulated.
const { test, expect, devices } = require('@playwright/test');

const ANDROID = {
  userAgent: devices['Pixel 7'].userAgent,
  viewport: { width: 375, height: 812 },
};
const DESKTOP = { viewport: { width: 1280, height: 860 } };
const TOAST = 'Pasanaku se instaló en tu teléfono';

// Fires a fake beforeinstallprompt. The dialog stays open until answer() is called.
const offerInstall = page => page.evaluate(() => {
  const ev = new Event('beforeinstallprompt', { cancelable: true });
  ev.userChoice = new Promise(resolve => { window.__answer = outcome => resolve({ outcome }); });
  ev.prompt = () => { window.__prompts = (window.__prompts || 0) + 1; return ev.userChoice; };
  window.dispatchEvent(ev);
  return ev.defaultPrevented;
});
const answer = (page, outcome) => page.evaluate(o => window.__answer(o), outcome);
const prompts = page => page.evaluate(() => window.__prompts || 0);
const installed = page => page.evaluate(() => { window.dispatchEvent(new Event('appinstalled')); });

test.describe('Install card on Android', () => {
  test.use(ANDROID);

  test.beforeEach(async ({ page }) => { await page.goto('?page=perfil'); });

  test('is hidden by default', async ({ page }) => {
    await expect(page.getByTestId('install-card')).toHaveCount(1);
    await expect(page.getByTestId('install-card')).toBeHidden();
  });

  test('appears above "Cerrar sesión" when Chrome offers the install', async ({ page }) => {
    expect(await offerInstall(page), "Chrome's own banner is suppressed").toBe(true);
    const card = page.getByTestId('install-card');
    await expect(card).toBeVisible();
    await expect(card).toContainText('Instala Pasanaku en tu teléfono');
    const btn = await card.getByRole('button', { name: 'Instalar app' }).boundingBox();
    const logout = await page.locator('.form-shell > a[href="?page=logout"]').boundingBox();
    expect(btn.height).toBeGreaterThanOrEqual(44);
    expect(btn.y + btn.height).toBeLessThan(logout.y);
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(375);
  });

  test('accepting opens the dialog once, hides the card, and toasts only when installed', async ({ page }) => {
    await offerInstall(page);
    const card = page.getByTestId('install-card');
    const btn = card.getByRole('button', { name: 'Instalar app' });
    await btn.click();
    await btn.click(); // second tap while the dialog is open: the event is single-use
    expect(await prompts(page)).toBe(1);
    await answer(page, 'accepted');
    await expect(card).toBeHidden();
    await expect(page.getByTestId('toast')).toHaveCount(0);
    await installed(page);
    await expect(page.getByTestId('toast')).toContainText(TOAST);
  });

  test('cancelling hides the card without a message until Chrome offers again', async ({ page }) => {
    await offerInstall(page);
    const card = page.getByTestId('install-card');
    await card.getByRole('button', { name: 'Instalar app' }).click();
    await answer(page, 'dismissed');
    await expect(card).toBeHidden();
    await expect(page.getByTestId('toast')).toHaveCount(0);
    await offerInstall(page);
    await expect(card).toBeVisible();
  });

  test("installing from Chrome's own menu also hides the card", async ({ page }) => {
    await offerInstall(page);
    await expect(page.getByTestId('install-card')).toBeVisible();
    await installed(page);
    await expect(page.getByTestId('install-card')).toBeHidden();
    await expect(page.getByTestId('toast')).toContainText(TOAST);
  });
});

test.describe('Install card on desktop', () => {
  test.use(DESKTOP);

  test('stays hidden, and the browser keeps its own install UI', async ({ page }) => {
    await page.goto('?page=perfil');
    expect(await offerInstall(page)).toBe(false);
    await expect(page.getByTestId('install-card')).toHaveCount(1);
    await expect(page.getByTestId('install-card')).toBeHidden();
    await installed(page);
    await expect(page.getByTestId('toast')).toHaveCount(0);
  });
});

test.describe('Manifest and icons', () => {
  for (const [name, storageState] of [['login', { cookies: [], origins: [] }], ['app shell', 'tests/.auth/admin.json']]) {
    test.describe(name, () => {
      test.use({ storageState });
      test('links the manifest and favicon, and both load', async ({ page }) => {
        await page.goto('?page=perfil'); // without a session this lands on login
        for (const rel of ['manifest', 'icon']) {
          const href = await page.locator(`link[rel="${rel}"]`).evaluate(l => l.href);
          expect((await page.request.get(href)).status(), href).toBe(200);
        }
      });
    });
  }

  test('manifest describes the app and its icons have the declared type and size', async ({ page }) => {
    await page.goto('?page=perfil');
    const url = await page.locator('link[rel=manifest]').evaluate(l => l.href);
    const res = await page.request.get(url);
    expect(res.headers()['content-type']).toContain('json');
    const m = await res.json();
    expect(m).toMatchObject({ name: 'Pasanaku', short_name: 'Pasanaku', lang: 'es', display: 'standalone' });
    expect(m.theme_color).toBeTruthy();
    expect(m.background_color).toBeTruthy();
    expect(m.icons.map(i => `${i.sizes} ${i.purpose}`)).toEqual(
      expect.arrayContaining(['192x192 any', '512x512 any', '512x512 maskable']));
    for (const icon of m.icons) {
      const img = await page.request.get(new URL(icon.src, url).href);
      expect(img.status(), icon.src).toBe(200);
      expect(img.headers()['content-type']).toBe('image/png');
      const png = await img.body();
      expect(`${png.readUInt32BE(16)}x${png.readUInt32BE(20)}`).toBe(icon.sizes);
    }
  });

  test('manifest paths work in a subfolder and at a domain root', async ({ page }) => {
    await page.goto('?page=perfil');
    const url = await page.locator('link[rel=manifest]').evaluate(l => l.href);
    const m = await (await page.request.get(url)).json();
    for (const base of ['https://a.test/', 'https://a.test/pasanaku/']) {
      const at = p => new URL(p, base + 'manifest.json').href;
      expect(at(m.scope)).toBe(base);
      expect(at(m.start_url)).toBe(base + '?page=dashboard');
      for (const i of m.icons) expect(at(i.src).startsWith(base + 'assets/icons/')).toBe(true);
    }
    expect(new URL('.', url).href).toBe(new URL('.', page.url()).href);
  });

  test('start_url opens Inicio with a session and login without one', async ({ page, browser }) => {
    await page.goto('?page=dashboard');
    await expect(page.getByTestId('tabbar').locator('[aria-current="page"]')).toHaveText('Inicio');
    const ctx = await browser.newContext({ storageState: { cookies: [], origins: [] } });
    const anon = await ctx.newPage();
    await anon.goto(new URL('?page=dashboard', page.url()).href);
    await expect(anon.getByTestId('login-brand')).toBeVisible();
    await ctx.close();
  });
});
