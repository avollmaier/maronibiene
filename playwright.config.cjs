const { defineConfig } = require('@playwright/test');
module.exports = defineConfig({
    testDir: './tests/browser',
    outputDir: './.local/browser-results',
    reporter: 'list',
    workers: 2,
    use: {
        baseURL: 'http://localhost:8080',
        browserName: 'chromium',
        launchOptions: process.env.KG_BROWSER_PATH ? { executablePath: process.env.KG_BROWSER_PATH } : (process.platform === 'win32' ? { executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe' } : {}),
        screenshot: 'only-on-failure',
        trace: 'off'
    }
});
