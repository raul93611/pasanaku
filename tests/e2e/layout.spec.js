// Modern UI refresh — shell, layout and accessibility criteria.
const { test, expect } = require('@playwright/test');
const { seed, cleanup, sql } = require('./db');

const PHONE = { width: 375, height: 812 };
const DESK = { width: 1280, height: 860 };

let fx;
test.beforeAll(() => { fx = seed(); });
test.afterAll(() => cleanup());

function screens() {
  const histId = sql("SELECT id FROM pasanakus WHERE estado='finalizado' LIMIT 1")[0]?.[0];
  return {
    dashboard: '?page=dashboard',
    create: '?page=pasanaku&action=create',
    edit: `?page=pasanaku&action=edit&id=${fx.pkId}`,
    detail: `?page=pasanaku&action=detail&id=${fx.pkId}`,
    personas: '?page=personas',
    historial: '?page=historial',
    ...(histId ? { historialDetail: `?page=historial&action=detail&id=${histId}` } : {}),
    perfil: '?page=perfil',
  };
}

async function noHorizontalScroll(page) {
  const { sw, cw } = await page.evaluate(() => ({
    sw: document.documentElement.scrollWidth,
    cw: document.documentElement.clientWidth,
  }));
  expect(sw, 'page scrolls horizontally').toBeLessThanOrEqual(cw);
}

test.describe('All 9 screens at 375px: no horizontal scroll, thumb-sized targets', () => {
  test.use({ viewport: PHONE });

  test('login screen has no horizontal scroll at 375px', async ({ browser }) => {
    const ctx = await browser.newContext({ viewport: PHONE, storageState: { cookies: [], origins: [] } });
    const page = await ctx.newPage();
    await page.goto(test.info().project.use.baseURL + '?page=login');
    await expect(page.getByTestId('login-brand')).toBeVisible();
    await noHorizontalScroll(page);
    await ctx.close();
  });

  test('every logged-in screen: no horizontal scroll and targets >= 44px', async ({ page }) => {
    for (const [name, url] of Object.entries(screens())) {
      await page.goto(url);
      await test.step(name, async () => {
        await noHorizontalScroll(page);
        const small = await page.evaluate(() => {
          const els = [...document.querySelectorAll('button, a[href], input:not([type=hidden]):not([type=checkbox]):not([type=radio]), select, textarea')];
          return els.filter(el => {
            const r = el.getBoundingClientRect();
            if (r.width === 0 || r.height === 0) return false; // hidden
            if (el.closest('[data-touch-exempt]')) return false;
            return r.height < 44 - 0.5;
          }).map(el => `${el.tagName}.${el.className} "${el.textContent.trim().slice(0, 30)}" h=${el.getBoundingClientRect().height}`);
        });
        expect(small, `${name}: targets under 44px`).toEqual([]);
      });
    }
  });
});

test.describe('Navigation: bottom tab bar below 992px, sidebar at >= 992px', () => {
  const cases = [
    ['?page=dashboard', 'Inicio'],
    ['?page=personas', 'Personas'],
    ['?page=historial', 'Historial'],
    ['?page=perfil', 'Perfil'],
  ];

  test('phone shows the tab bar (not the sidebar) and marks the active item', async ({ page }) => {
    await page.setViewportSize(PHONE);
    for (const [url, label] of cases) {
      await page.goto(url);
      await expect(page.getByTestId('tabbar')).toBeVisible();
      await expect(page.getByTestId('sidebar')).toBeHidden();
      await expect(page.getByTestId('tabbar').locator('[aria-current="page"]')).toHaveText(label);
    }
    await page.goto(`?page=pasanaku&action=detail&id=${fx.pkId}`);
    await expect(page.getByTestId('tabbar').locator('[aria-current="page"]')).toHaveText('Inicio');
  });

  test('desktop shows the sidebar (not the tab bar) and marks the active item', async ({ page }) => {
    await page.setViewportSize(DESK);
    for (const [url, label] of cases) {
      await page.goto(url);
      await expect(page.getByTestId('sidebar')).toBeVisible();
      await expect(page.getByTestId('tabbar')).toBeHidden();
      await expect(page.getByTestId('sidebar').locator('.side-nav >> [aria-current="page"]').first()).toContainText(label);
    }
  });

  test('hamburger menu is gone', async ({ page }) => {
    await page.goto('?page=dashboard');
    await expect(page.locator('#sidebar-toggle')).toHaveCount(0);
  });

  test('phone dashboard shows the floating "Nuevo pasanaku" button; desktop shows the topbar action', async ({ page }) => {
    await page.setViewportSize(PHONE);
    await page.goto('?page=dashboard');
    await expect(page.getByTestId('fab')).toBeVisible();
    await expect(page.getByTestId('fab')).toHaveAttribute('href', /action=create/);
    await page.setViewportSize(DESK);
    await expect(page.getByTestId('fab')).toBeHidden();
    await expect(page.getByTestId('topbar-action')).toBeVisible();
  });
});

test.describe('Dashboard', () => {
  test('gradient summary cards and pasanaku cards with progress and status', async ({ page }) => {
    await page.goto('?page=dashboard');
    await expect(page.getByTestId('summary')).toBeVisible();
    const card = page.getByTestId(`pk-card-${fx.pkId}`);
    await expect(card).toContainText('E2E Refresh');
    await expect(card).toContainText('Bs 100');
    await expect(card.locator('[role=progressbar]')).toHaveCount(1);
    await expect(card.getByTestId('status-chip')).toContainText('3 pagos pendientes');
  });

  test('a pasanaku with no participants says so on its card', async ({ page }) => {
    await page.goto('?page=dashboard');
    await expect(page.getByTestId(`pk-card-${fx.emptyId}`).getByTestId('status-chip')).toHaveText(/Sin participantes/);
  });
});

test.describe('Login', () => {
  test('split layout: brand panel above the form on phone, beside it on desktop', async ({ browser }) => {
    const ctx = await browser.newContext({ storageState: { cookies: [], origins: [] } });
    const page = await ctx.newPage();
    const url = test.info().project.use.baseURL + '?page=login';
    await page.setViewportSize(PHONE);
    await page.goto(url);
    let brand = await page.getByTestId('login-brand').boundingBox();
    let form = await page.locator('form').boundingBox();
    expect(brand.y + brand.height).toBeLessThanOrEqual(form.y + 1);
    await page.setViewportSize(DESK);
    brand = await page.getByTestId('login-brand').boundingBox();
    form = await page.locator('form').boundingBox();
    expect(brand.x + brand.width).toBeLessThanOrEqual(form.x + 1);
    await ctx.close();
  });

  test('wrong password shows an error alert', async ({ browser }) => {
    const ctx = await browser.newContext({ storageState: { cookies: [], origins: [] } });
    const page = await ctx.newPage();
    await page.goto(test.info().project.use.baseURL + '?page=login');
    await page.fill('input[name=email]', 'admin@pasanaku.com');
    await page.fill('input[name=password]', 'wrong-password');
    await page.click('button[type=submit]');
    await expect(page.getByRole('alert')).toContainText('incorrectos');
    await ctx.close();
  });
});

test.describe('Modals: bottom sheets on phones, centred dialogs on desktop', () => {
  test('phone: sheet is anchored to the bottom and fits the screen', async ({ page }) => {
    await page.setViewportSize(PHONE);
    await page.goto('?page=personas');
    await page.getByTestId('topbar-phone-action').click();
    const sheet = page.locator('#modal-nueva-persona .sheet');
    await expect(sheet).toBeVisible();
    await page.waitForTimeout(350); // slide-in
    const b = await sheet.boundingBox();
    expect(Math.abs(b.y + b.height - PHONE.height)).toBeLessThan(2);
    expect(b.y).toBeGreaterThanOrEqual(0);
    expect(b.width).toBeCloseTo(PHONE.width, 0);
  });

  test('desktop: dialog is centred and fits the screen', async ({ page }) => {
    await page.setViewportSize(DESK);
    await page.goto('?page=personas');
    await page.getByTestId('topbar-action').click();
    const sheet = page.locator('#modal-nueva-persona .sheet');
    await expect(sheet).toBeVisible();
    await page.waitForTimeout(300);
    const b = await sheet.boundingBox();
    expect(Math.abs(b.x + b.width / 2 - DESK.width / 2)).toBeLessThan(2);
    expect(Math.abs(b.y + b.height / 2 - DESK.height / 2)).toBeLessThan(2);
  });

  test('Escape closes a sheet', async ({ page }) => {
    await page.goto('?page=personas');
    await page.getByTestId('topbar-phone-action').click();
    await expect(page.locator('#modal-nueva-persona .sheet')).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(page.locator('#modal-nueva-persona .sheet')).toBeHidden();
  });
});

test('focus states are visible for keyboard users', async ({ page }) => {
  await page.goto('?page=dashboard');
  await page.keyboard.press('Tab');
  const outline = await page.evaluate(() => {
    const s = getComputedStyle(document.activeElement);
    return { style: s.outlineStyle, width: parseFloat(s.outlineWidth), shadow: s.boxShadow };
  });
  expect(outline.style !== 'none' && outline.width >= 2 || outline.shadow !== 'none').toBeTruthy();
});

test('flash messages are shown as toasts', async ({ page }) => {
  await page.goto('?page=personas');
  await page.getByTestId('topbar-phone-action').click();
  await page.fill('#modal-nueva-persona input[name=nombre]', 'E2E Flash');
  await page.locator('#modal-nueva-persona button[type=submit]').click();
  await expect(page.getByTestId('toast').first()).toContainText('Persona agregada');
});
