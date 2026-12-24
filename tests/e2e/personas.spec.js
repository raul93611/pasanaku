// Modern UI refresh — personas: card list on phone, table on desktop, CRUD in sheets.
const { test, expect } = require('@playwright/test');
const { seed, cleanup, sql } = require('./db');

let fx;
test.beforeEach(() => { fx = seed(); });
test.afterAll(() => cleanup());

test('phone shows cards, desktop shows the table', async ({ page }) => {
  await page.goto('?page=personas');
  await expect(page.getByTestId(`persona-card-${fx.loneId}`)).toBeVisible();
  await expect(page.getByTestId(`persona-row-${fx.loneId}`)).toBeHidden();
  await page.setViewportSize({ width: 1280, height: 860 });
  await expect(page.getByTestId(`persona-card-${fx.loneId}`)).toBeHidden();
  await expect(page.getByTestId(`persona-row-${fx.loneId}`)).toBeVisible();
});

test('live search filters cards and shows a no-results state', async ({ page }) => {
  await page.goto('?page=personas');
  await page.fill('#persona-search', 'E2E Solo');
  await expect(page.getByTestId(`persona-card-${fx.loneId}`)).toBeVisible();
  await expect(page.getByTestId(`persona-card-${fx.personas[0]}`)).toBeHidden();
  await page.fill('#persona-search', 'zzz-no-existe');
  await expect(page.getByTestId('personas-no-results')).toBeVisible();
});

test('create, edit and delete a persona through sheets', async ({ page }) => {
  await page.goto('?page=personas');
  await page.getByTestId('topbar-phone-action').click();
  await page.fill('#modal-nueva-persona input[name=nombre]', 'E2E Nueva');
  await page.fill('#modal-nueva-persona input[name=telefono]', '71112233');
  await page.locator('#modal-nueva-persona button[type=submit]').click();
  await expect(page.getByTestId('toast').first()).toContainText('Persona agregada');
  const id = sql("SELECT id FROM personas WHERE nombre = 'E2E Nueva'")[0][0];
  const card = page.getByTestId(`persona-card-${id}`);
  await expect(card).toContainText('71112233');

  await card.getByRole('button', { name: /Editar/ }).click();
  await expect(page.locator('#modal-edit-persona input[name=nombre]')).toHaveValue('E2E Nueva');
  await page.fill('#modal-edit-persona input[name=nombre]', 'E2E Editada');
  await page.locator('#modal-edit-persona button[type=submit]').click();
  await expect(page.getByTestId(`persona-card-${id}`)).toContainText('E2E Editada');

  await page.getByTestId(`persona-card-${id}`).getByRole('button', { name: /Eliminar/ }).click();
  await page.locator('#modal-delete-persona button[type=submit]').click();
  await expect(page.getByTestId('toast').first()).toContainText('Persona eliminada');
  await expect(page.getByTestId(`persona-card-${id}`)).toHaveCount(0);
});

test('deleting a persona in an active pasanaku explains why it cannot be deleted', async ({ page }) => {
  await page.goto('?page=personas');
  await page.getByTestId(`persona-card-${fx.personas[0]}`).getByRole('button', { name: /Eliminar/ }).click();
  const sheet = page.locator('#modal-delete-persona');
  await expect(sheet.getByTestId('delete-blocked')).toBeVisible();
  await expect(sheet.locator('button[type=submit]')).toBeHidden();
});
