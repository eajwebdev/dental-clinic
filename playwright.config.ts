import { defineConfig, devices } from '@playwright/test';

const php = process.env.PHP_BINARY ?? 'php';

// Runs against its own SQLite file, rebuilt every time. Set PHP_BINARY if "php" is an older version.
export default defineConfig({
    testDir: 'e2e',
    workers: 1,
    reporter: 'list',
    use: {
        baseURL: 'http://127.0.0.1:8199',
        trace: 'retain-on-failure',
        // A fake camera (a test pattern, no face) and auto-allowed access, for the time clock.
        permissions: ['camera'],
        launchOptions: { args: ['--use-fake-ui-for-media-stream', '--use-fake-device-for-media-stream'] },
    },
    projects: [
        { name: 'phone', use: { ...devices['Pixel 7'], viewport: { width: 360, height: 740 } } },
        { name: 'desktop', use: { ...devices['Desktop Chrome'] } },
    ],
    webServer: {
        command: `"${php}" e2e/prepare.php && "${php}" artisan serve --port=8199 --no-reload`,
        url: 'http://127.0.0.1:8199/up',
        timeout: 120_000,
        env: {
            APP_ENV: 'local',
            APP_URL: 'http://127.0.0.1:8199',
            DB_CONNECTION: 'sqlite',
            DB_DATABASE: 'database/e2e.sqlite',
            ADMIN_EMAIL: 'admin@example.com',
            ADMIN_PASSWORD: 'e2e-password',
            CACHE_STORE: 'file',
            MAIL_MAILER: 'array',
            QUEUE_CONNECTION: 'sync',
        },
    },
});
