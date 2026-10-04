const { test, expect } = require('@playwright/test');
const { execFileSync } = require('node:child_process');
const AxeBuilder = require('@axe-core/playwright').default;
function fixture(action, id = 0) {
    return JSON.parse(execFileSync('docker', ['compose', 'run', '--rm', '-T', 'cli', 'eval-file', '/project/tools/harvest-test-fixture.php', action, String(id)], { encoding: 'utf8' }).trim());
}
test('Future Sammeltag is visible, selectable and reserves places through real HTTP', async ({ page, request }) => {
    test.setTimeout(90000);
    const id = fixture('create');
    try {
        await page.setViewportSize({ width: 390, height: 844 });
        await page.goto('/kastanien/#erntetermine');
        const card = page.locator('.kg-harvest-date').filter({ hasText: 'HTTP-Test Sammeltag' });
        await expect(card).toContainText('2 Plätze frei');
        await card.getByRole('link', { name: 'Für diesen Termin anmelden' }).click();
        await expect(page.getByLabel('Sammeltag', { exact: true })).toHaveValue(String(id));
        await page.getByLabel('Vor- und Nachname').fill('Sammeltag HTTP-Prüfung');
        await page.getByLabel('Personen', { exact: true }).fill('2');
        await page.getByLabel('E-Mail-Adresse', { exact: true }).fill('harvest-http@example.invalid');
        await page.locator('input[name="consent"]').check();
        const axe = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa']).analyze();
        expect(axe.violations.map(v => v.id)).toEqual([]);
        await page.getByRole('button', { name: 'Platz verbindlich anfragen' }).click();
        await expect(page).toHaveURL(/anmeldung=erhalten/);
        await expect(page.locator('.kg-booking-success')).toContainText('Anmeldung ist bei uns eingelangt');
        expect(fixture('inspect', id)).toEqual([{ people: 2, status: 'private', mail: 'sent' }]);
        await expect(card).toContainText('Ausgebucht');
        await expect(card.locator('.kg-harvest-select')).toHaveCount(0);
        await expect(page.locator(`select[name="slot_id"] option[value="${id}"]`)).toHaveCount(0);
        const mail = await request.get('http://localhost:8025/api/v1/search', { params: { query: 'to:harvest-http@example.invalid' } });
        expect(mail.ok()).toBeTruthy();
        expect((await mail.json()).messages.length).toBeGreaterThanOrEqual(1);
    } finally { fixture('delete', id); }
});
test('Native favicon and plugin SEO metadata are served with local noindex', async ({ page, request }) => {
    for (const route of ['/', '/geschichte/', '/kastanien/']) {
        await page.goto(route);
        await expect(page.locator('head meta[name="description"]')).toHaveCount(1);
        const description = await page.locator('head meta[name="description"]').getAttribute('content');
        expect(description.length).toBeGreaterThan(60);
        await expect(page.locator('head link[rel="canonical"]')).toHaveCount(1);
        await expect(page.locator('head meta[property="og:image"]').first()).toHaveAttribute('content', /uploads/);
        await expect(page.locator('head meta[name="robots"]').first()).toHaveAttribute('content', /noindex/);
        const icon = await page.locator('link[rel="icon"][sizes="32x32"]').getAttribute('href');
        expect((await request.get(icon)).ok()).toBeTruthy();
        if (route === '/') {
            await expect(page.locator('.kg-header-logo img')).not.toHaveAttribute('src', /kastaniengold-site-icon/);
            await expect(page.locator('.kg-header-logo img')).toHaveAttribute('alt', /Kastaniengold/);
            expect(await page.locator('.kg-header-logo .custom-logo-link').evaluate(e => getComputedStyle(e).overflow)).toBe('hidden');
            await expect(page.locator('main')).not.toContainText('Gläser und Verpackungen sind Entwürfe.');
            await expect(page.locator('.kg-footer .custom-logo')).not.toHaveAttribute('src', /kastaniengold-site-icon/);
        }
    }
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto('/');
    expect(await page.locator('.kg-product-photo img').first().evaluate(e => getComputedStyle(e).transitionDuration)).toBe('0s');
    const sitemap = await request.get('/sitemap.xml');
    expect(sitemap.ok()).toBeTruthy();
    const xml = await sitemap.text();
    expect(xml).toContain('<urlset');
    expect(xml).toContain('/kastanien/');
    expect(xml).not.toMatch(/\/(?:sample-page|hello-world|cart|checkout|my-account)\//);
});
