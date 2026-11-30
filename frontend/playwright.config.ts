import { defineConfig } from '@playwright/test';

const baseURL = process.env.E2E_WEB_URL ?? 'http://localhost:5173';

export default defineConfig({
    testDir: './e2e',
    timeout: 90_000,
    workers: 1,
    reporter: [['list'], ['html', { open: 'never' }]],
    use: {
        baseURL,
        trace: 'retain-on-failure',
        launchOptions: { executablePath: process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE },
    },
    webServer: process.env.E2E_WEB_URL ? undefined : {
        command: 'npm run dev -- --host localhost --port 5173 --strictPort --bypass-lock',
        url: baseURL,
        reuseExistingServer: !process.env.CI,
    },
});
