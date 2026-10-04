const { test, expect } = require('@playwright/test');
const AxeBuilder = require('@axe-core/playwright').default;

for (const width of [320, 390, 768, 1440]) {
    test(`Cart and Checkout with gift at ${width}px`, async ({ page }) => {
        test.setTimeout(60000);
        await page.setViewportSize({ width, height: 1000 });
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.goto('/product/geschenkbox/');
        await page.getByRole('button', { name: 'In den Warenkorb', exact: true }).click();
        for (const route of ['/cart/', '/checkout/']) {
            await page.goto(route);
            await expect(page.locator('main')).toHaveCount(1);
            await expect(page.locator('main')).toContainText('Geschenkbox');
            const gift = route === '/cart/' ? page.locator('[data-kg-gift="cart"]') : page.locator('.kg-checkout-card');
            await expect(gift).toBeVisible();
            await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
            await expect(page.locator('main img')).not.toHaveCount(0);
            const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa']).analyze();
            const violations = results.violations.map(v => ({ id: v.id, nodes: v.nodes.map(n => n.target) }));
            // WC 11.1.2 itself renders this invalid autocomplete token. Keep this
            // exact upstream defect visible, not a blanket rule exclusion.
            expect(violations).toEqual(route === '/checkout/' ? [{ id: 'autocomplete-valid', nodes: [['#email']] }] : []);
            if (route === '/checkout/') await expect(page.locator('#email')).toHaveAttribute('autocomplete', 'section-contact contact email');
            await page.screenshot({ path: `.local/screens/${route.includes('checkout') ? 'checkout' : 'cart'}-${width}.png`, fullPage: true });
        }
        expect(errors).toEqual([]);
    });
}
