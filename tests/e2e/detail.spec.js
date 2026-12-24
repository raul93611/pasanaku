// Modern UI refresh — pasanaku detail page interactions.
const { test, expect } = require('@playwright/test');
const { seed, cleanup, sql } = require('./db');

const PHONE = { width: 375, height: 812 };
const DESK = { width: 1280, height: 860 };

test.afterAll(() => cleanup());

const detailUrl = (id, extra = '') => `?page=pasanaku&action=detail&id=${id}${extra}`;

test.describe('Phone: one panel at a time via the segmented control', () => {
  let fx;
  test.beforeEach(() => { fx = seed(); });

  test('shows Pagos by default and switches panels', async ({ page }) => {
    await page.goto(detailUrl(fx.pkId));
    const seg = page.getByTestId('seg');
    await expect(seg).toBeVisible();
    await expect(page.getByTestId('panel-pagos')).toBeVisible();
    await expect(page.getByTestId('panel-participantes')).toBeHidden();
    await expect(page.getByTestId('panel-entrega')).toBeHidden();

    await seg.locator('[data-panel=participantes]').click();
    await expect(seg.locator('[data-panel=participantes]')).toHaveAttribute('aria-pressed', 'true');
    await expect(page.getByTestId('panel-participantes')).toBeVisible();
    await expect(page.getByTestId('panel-pagos')).toBeHidden();
  });

  test('switching round chips keeps working and keeps the chosen panel', async ({ page }) => {
    await page.goto(detailUrl(fx.pkId));
    await page.getByTestId('seg').locator('[data-panel=entrega]').click();
    await Promise.all([page.waitForURL(/ronda=2/), page.getByTestId('rchip-2').click()]);
    await expect(page.getByTestId('rchip-2')).toHaveAttribute('aria-current', 'true');
    await expect(page.getByTestId('panel-entrega')).toBeVisible();
    await expect(page.getByTestId('panel-entrega')).toContainText('E2E Beto');
  });

  test('summary header shows round, pozo, progress and actions', async ({ page }) => {
    await page.goto(detailUrl(fx.pkId));
    const head = page.getByTestId('detail-head');
    await expect(head).toContainText('E2E Refresh');
    await expect(head).toContainText('Bs 300'); // pozo = 3 × 100
    await expect(head.locator('[role=progressbar]')).toHaveCount(1);
    await expect(head.getByRole('link', { name: /Editar/ })).toBeVisible();
    await expect(head.getByTestId('btn-cerrar')).toBeVisible();
  });

  test('empty state when the pasanaku has no participants', async ({ page }) => {
    await page.goto(detailUrl(fx.emptyId));
    await page.getByTestId('seg').locator('[data-panel=participantes]').click();
    await expect(page.getByTestId('empty-participantes')).toBeVisible();
    await expect(page.getByTestId('empty-participantes').getByRole('button', { name: /Agregar/ })).toBeVisible();
  });
});

test.describe('Desktop: all three columns visible', () => {
  let fx;
  test.beforeEach(() => { fx = seed(); });
  test.use({ viewport: DESK });

  test('three panels side by side, segmented control hidden', async ({ page }) => {
    await page.goto(detailUrl(fx.pkId));
    await expect(page.getByTestId('seg')).toBeHidden();
    for (const p of ['participantes', 'pagos', 'entrega']) await expect(page.getByTestId(`panel-${p}`)).toBeVisible();
    const a = await page.getByTestId('panel-participantes').boundingBox();
    const b = await page.getByTestId('panel-pagos').boundingBox();
    expect(b.x).toBeGreaterThan(a.x + a.width - 1);
  });

  test('drag reorder works through the handle and persists', async ({ page }) => {
    await page.goto(detailUrl(fx.pkId));
    const rows = page.locator('#sortable-participants [data-part-id]');
    await expect(rows).toHaveCount(3);
    const handle = rows.nth(2).locator('.handle');
    const box = await handle.boundingBox();
    expect(box.height).toBeGreaterThanOrEqual(44);
    const target = await rows.nth(1).boundingBox();
    const resp = page.waitForResponse(r => r.url().includes('action=reordenar'));
    await page.mouse.move(box.x + box.width / 2, box.y + box.height / 2);
    await page.mouse.down();
    await page.mouse.move(box.x + box.width / 2, target.y + 5, { steps: 12 });
    await page.mouse.move(box.x + box.width / 2, target.y + 2, { steps: 4 });
    await page.mouse.up();
    expect((await resp).ok()).toBeTruthy();
    const order = sql(`SELECT pe.nombre FROM pasanaku_participantes pp JOIN personas pe ON pe.id = pp.persona_id WHERE pp.pasanaku_id = ${fx.pkId} ORDER BY pp.orden`).map(r => r[0]);
    expect(order).toEqual(['E2E Ana', 'E2E Caro', 'E2E Beto']);
  });

  test('dragging a row by its body (not the handle) does not reorder', async ({ page }) => {
    await page.goto(detailUrl(fx.pkId));
    let reordered = false;
    page.on('request', r => { if (r.url().includes('action=reordenar')) reordered = true; });
    const rows = page.locator('#sortable-participants [data-part-id]');
    const src = await rows.nth(2).locator('.p-name').boundingBox();
    const dst = await rows.nth(0).boundingBox();
    await page.mouse.move(src.x + 5, src.y + 5);
    await page.mouse.down();
    await page.mouse.move(src.x + 5, dst.y + 2, { steps: 12 });
    await page.mouse.up();
    await page.waitForTimeout(500);
    expect(reordered).toBe(false);
  });
});

test.describe('AJAX payment toggle keeps every dependent element in sync', () => {
  let fx;
  test.beforeEach(() => { fx = seed(); });

  test('marking paid updates row, counts, totals, progress and entrega button', async ({ page }) => {
    await page.goto(detailUrl(fx.pkId));
    const [a, b, c] = fx.parts;
    const toggle = id => page.getByTestId(`pay-row-${id}`).locator('.pay-toggle');

    await expect(toggle(a)).toHaveAttribute('aria-checked', 'false');
    const box = await toggle(a).boundingBox();
    expect(box.height).toBeGreaterThanOrEqual(44);

    // Slow the response down so the in-flight state is observable.
    await page.route('**/*action=togglePago*', async route => {
      await new Promise(r => setTimeout(r, 600));
      await route.continue();
    });

    await toggle(a).click();
    await expect(page.locator('#modal-fecha-pago .sheet')).toBeVisible();
    await page.getByTestId('confirm-pago').click();
    await expect(toggle(a)).toBeDisabled();
    await expect(toggle(a)).toHaveAttribute('aria-checked', 'true');
    await expect(toggle(a)).toBeEnabled();

    await expect(page.getByTestId('pagos-count')).toHaveText('1 de 3 pagaron');
    await expect(page.getByTestId('seg-count')).toHaveText('1/3');
    await expect(page.locator('#recaudado-amount')).toHaveText('Bs 100');
    const width = await page.locator('#pagos-pct').evaluate(el => el.style.width);
    expect(width).toBe('33%');
    await expect(page.locator('#btn-registrar-entrega')).toBeDisabled();
    await expect(page.getByTestId('entrega-faltan')).toHaveText('Faltan 2');

    for (const id of [b, c]) {
      await toggle(id).click();
      await page.getByTestId('confirm-pago').click();
      await expect(toggle(id)).toHaveAttribute('aria-checked', 'true');
    }
    await expect(page.getByTestId('pagos-count')).toHaveText('3 de 3 pagaron');
    await expect(page.locator('#btn-registrar-entrega')).toBeEnabled();
    await expect(page.getByTestId('entrega-faltan')).toHaveText('Completo');
  });

  test('marking unpaid reverts immediately without the date sheet', async ({ page }) => {
    fx = seed({ paidAll: true });
    await page.goto(detailUrl(fx.pkId));
    const toggle = page.getByTestId(`pay-row-${fx.parts[0]}`).locator('.pay-toggle');
    await expect(toggle).toHaveAttribute('aria-checked', 'true');
    await toggle.click();
    await expect(toggle).toHaveAttribute('aria-checked', 'false');
    await expect(page.locator('#modal-fecha-pago .sheet')).toBeHidden();
    await expect(page.getByTestId('pagos-count')).toHaveText('2 de 3 pagaron');
    await expect(page.locator('#btn-registrar-entrega')).toBeDisabled();
  });
});

test.describe('Entrega and cierre', () => {
  let fx;
  test.beforeEach(() => { fx = seed({ paidAll: true }); });

  test('registrar entrega with notes, confirmed in a bottom sheet', async ({ page }) => {
    await page.goto(detailUrl(fx.pkId));
    await page.getByTestId('seg').locator('[data-panel=entrega]').click();
    await page.fill('#entrega-notas', 'E2E nota: efectivo en la oficina');
    await page.locator('#btn-registrar-entrega').click();
    const sheet = page.locator('#modal-entrega .sheet');
    await expect(sheet).toBeVisible();
    await expect(sheet).toContainText('E2E Ana');
    await expect(sheet).toContainText('E2E nota: efectivo en la oficina');
    await page.waitForTimeout(300);
    const b = await sheet.boundingBox();
    expect(Math.abs(b.y + b.height - PHONE.height)).toBeLessThan(2);

    const confirm = page.getByTestId('confirm-entrega');
    await Promise.all([page.waitForLoadState('load'), confirm.click()]);
    await page.waitForURL(/ronda=1/);
    await page.getByTestId('seg').locator('[data-panel=entrega]').click();
    await expect(page.getByTestId('entrega-notas-ro')).toHaveText('E2E nota: efectivo en la oficina');
    await expect(page.getByTestId('rchip-1')).toHaveClass(/done/);
  });

  test('cerrar pasanaku moves it to historial', async ({ page }) => {
    await page.goto(detailUrl(fx.pkId));
    await page.getByTestId('btn-cerrar').click();
    const sheet = page.locator('#modal-cerrar .sheet');
    await expect(sheet).toBeVisible();
    await expect(sheet).toContainText('quedan 3 rondas');
    await Promise.all([page.waitForURL(/page=historial/), page.getByTestId('confirm-cerrar').click()]);
    const card = page.getByTestId(`h-card-${fx.pkId}`);
    await expect(card).toBeVisible();
    await card.click();
    await expect(page.getByTestId('detail-head')).toContainText('E2E Refresh');
    await expect(page.getByTestId('detail-head')).toContainText('Cerrado');
  });
});
