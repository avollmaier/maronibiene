const { test, expect } = require('@playwright/test');
const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
function fixture(...args) {
    return execFileSync('docker', ['compose', 'run', '--rm', '-T', 'cli', 'eval-file', '/project/tools/pack-test-fixture.php', ...args], { encoding: 'utf8' }).trim();
}
test('Pack view: HPOS data, safe text, admin capability, nonce and no cache', async ({ page, browser }) => {
    test.setTimeout(90000); // Includes starting two guarded Docker CLI fixtures.
    const id = Number(fixture('create'));
    expect(id).toBeGreaterThan(0);
    try {
        const password = fs.readFileSync('.env', 'utf8').match(/^ADMIN_PASSWORD=(.+)$/m)[1].trim();
        await page.goto('/wp-login.php');
        await page.locator('#user_login').fill('kastaniengold-local');
        await page.locator('#user_pass').fill(password);
        await page.locator('#wp-submit').click();
        await page.goto('/wp-admin/admin.php?page=wc-orders&action=edit&id=' + id);
        const link = page.getByRole('link', { name: 'Packliste und Grußkarte öffnen' });
        await expect(link).toBeVisible();
        const url = await link.getAttribute('href');
        const response = await page.goto(url);
        expect(response.status()).toBe(200);
        expect(response.headers()['cache-control']).toContain('no-store');
        await expect(page.locator('body')).toContainText('2 × Geschenkbox');
        await expect(page.locator('.kg-order-gift')).toContainText('Danke <script>alert(1)</script> 🌰');
        await expect(page.locator('script')).toHaveCount(0);
        const denied = await page.goto(url.replace(/_wpnonce=[^&]+/, '_wpnonce=invalid'));
        expect(denied.status()).toBe(403);
        const context = await browser.newContext();
        const guest = await context.newPage();
        const unauthorized = await guest.goto(url);
        expect(unauthorized.status()).toBe(403);
        await expect(guest.locator('body')).not.toContainText('Sophie');
        await context.close();
    } finally { fixture('delete', String(id)); }
});
