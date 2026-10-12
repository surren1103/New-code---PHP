// Local E2E configuration. Safety: the PHP server is started here with a DISPOSABLE database (name must end in _test);
// nothing here can reach production. No credentials: the tests use a session file made by helpers/make_session.php.
const path = require('path');
const { execFileSync } = require('child_process');
const { defineConfig } = require('@playwright/test');

const PORT = process.env.E2E_PORT || '8099';
const DB_NAME = process.env.DB_NAME || 'cisapp_notif_test';
if (!/_test$/.test(DB_NAME)) throw new Error('refusing to run E2E tests against database ' + DB_NAME);
const PHP = process.env.PHP_BIN || 'C:\\xampp\\php\\php.exe';
const DOCROOT = process.env.E2E_DOCROOT || path.resolve(__dirname, '..', '..');
const SESS_DIR = path.resolve(__dirname, '.sessions');
const SID = 'e2eadmin0000000000000001';

execFileSync(PHP, [path.join(__dirname, 'helpers', 'make_session.php'), SESS_DIR, SID, process.env.E2E_ADMIN || 'ritsupport'], { stdio: 'inherit' });
process.env.E2E_SID = SID;
process.env.E2E_BASE = 'http://127.0.0.1:' + PORT;

module.exports = defineConfig({
  testDir: __dirname,
  testMatch: /.*\.spec\.js/,
  timeout: process.env.E2E_FULL ? 1200000 : 120000,
  retries: 0,
  workers: 1,
  reporter: [['list']],
  use: {
    baseURL: 'http://127.0.0.1:' + PORT,
    launchOptions: process.env.PW_CHROMIUM ? { executablePath: process.env.PW_CHROMIUM } : {},
  },
  webServer: {
    command: `"${PHP}" -d session.save_path="${SESS_DIR}" -S 127.0.0.1:${PORT} -t "${DOCROOT}"`,
    url: 'http://127.0.0.1:' + PORT + '/mobile_api/csrf.php',
    // the csrf endpoint answers 401 without a session; any HTTP answer means the server is up
    ignoreHTTPSErrors: true,
    reuseExistingServer: !!process.env.E2E_REUSE_SERVER,
    timeout: 60000,
    env: { DB_HOST: process.env.DB_HOST || '127.0.0.1', DB_NAME, DB_USER: process.env.DB_USER || 'root', DB_PASSWORD: process.env.DB_PASSWORD || '', DB_PORT: process.env.DB_PORT || '3306', PHP_CLI_SERVER_WORKERS: '4' },
  },
});
