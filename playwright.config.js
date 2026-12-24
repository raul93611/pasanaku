// Dev-only E2E tests against the local docker-compose-lamp stack.
// PK_BASE_URL overrides the app URL; PK_MYSQL overrides the mysql command (see tests/e2e/db.js).
const { defineConfig } = require('@playwright/test');

module.exports = defineConfig({
  testDir: './tests/e2e',
  fullyParallel: false,
  workers: 1,
  timeout: 30_000,
  globalSetup: require.resolve('./tests/e2e/global-setup.js'),
  use: {
    baseURL: process.env.PK_BASE_URL || 'http://localhost/pasanaku/',
    storageState: 'tests/.auth/admin.json',
    viewport: { width: 375, height: 812 },
    hasTouch: false,
  },
  reporter: [['list']],
});
