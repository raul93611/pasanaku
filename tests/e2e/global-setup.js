const { chromium } = require('@playwright/test');

module.exports = async (config) => {
  const baseURL = config.projects[0].use.baseURL;
  const browser = await chromium.launch();
  const page = await browser.newPage();
  await page.goto(baseURL + '?page=login');
  await page.fill('input[name=email]', process.env.PK_EMAIL || 'admin@pasanaku.com');
  await page.fill('input[name=password]', process.env.PK_PASS || 'admin123');
  await Promise.all([page.waitForURL(/page=dashboard/), page.click('button[type=submit]')]);
  await page.context().storageState({ path: 'tests/.auth/admin.json' });
  await browser.close();
};
