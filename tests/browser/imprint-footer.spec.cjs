const { test, expect } = require('@playwright/test');

for (const width of [320, 390, 768, 1440]) {
    test(`Imprint and shared footer stay coherent in both languages at ${width}px`, async ({ page }) => {
        await page.setViewportSize({ width, height: 1000 });
        for (const prefix of ['', '/en']) {
            await page.goto(`${prefix}/impressum/`);
            const imprint = page.locator('main .kg-imprint');
            await expect(imprint).toBeVisible();
            await expect(imprint.locator('h1')).toHaveCount(1);
            await expect(imprint.locator('.kg-imprint-section')).toHaveCount(4);
            await expect(imprint).toContainText('Kohlberg 29');
            await expect(imprint.getByRole('link', { name: 'alois.vollm@gmail.com', exact: true })).toHaveAttribute('href', 'mailto:alois.vollm@gmail.com');
            const sections = await imprint.locator('.kg-imprint-section').evaluateAll(es => es.map(e => ({ top: e.getBoundingClientRect().top, left: e.getBoundingClientRect().left, width: e.getBoundingClientRect().width })));
            if (width > 760) {
                expect(Math.abs(sections[0].top - sections[1].top)).toBeLessThan(2);
                expect(sections[1].left).toBeGreaterThan(sections[0].left + sections[0].width);
            } else {
                expect(sections[1].top).toBeGreaterThan(sections[0].top);
            }
            expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
            await page.screenshot({ path: `.local/screens/imprint-${prefix ? 'en' : 'de'}-${width}.png`, fullPage: true });
        }
        for (const route of ['/', '/kastanien/', '/geschichte/', '/impressum/']) {
            await page.goto(route);
            const footer = page.locator('.kg-footer');
            await expect(footer.locator('.kg-footer-honey, .kg-footer-chestnuts')).toHaveCount(0);
            await expect(footer).not.toContainText('Honig von Alois');
            await expect(footer).not.toContainText('Bezirke Leibnitz');
            await expect(footer.getByRole('link', { name: 'Impressum', exact: true })).toBeVisible();
            await expect(footer.locator('.kg-language-switcher')).toBeVisible();
        }
    });
}
