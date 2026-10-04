const { test, expect } = require('@playwright/test');

for (const width of [320, 390, 768, 1440]) {
    test(`Native add-to-cart notice aligns its text, icon and action at ${width}px`, async ({ page }) => {
        await page.setViewportSize({ width, height: 1000 });
        await page.goto('/product/kastanienhonig/');
        await page.getByRole('button', { name: 'In den Warenkorb', exact: true }).click();
        const notice = page.locator('.wc-block-components-notice-banner.is-success');
        await expect(notice).toContainText('wurde deinem Warenkorb hinzugefügt');
        await expect(notice).toHaveCSS('background-color', 'rgb(255, 252, 245)');
        await expect(notice).toHaveCSS('border-left-width', '3px');
        const action = notice.getByRole('link', { name: 'Warenkorb anzeigen', exact: true });
        await expect(action).toBeVisible();
        const geometry = await notice.evaluate(e => {
            const content = e.querySelector('.wc-block-components-notice-banner__content');
            const text = [...content.childNodes].find(n => n.nodeType === Node.TEXT_NODE && n.textContent.includes('hinzugefügt'));
            const range = document.createRange();
            range.selectNodeContents(text);
            const box = r => ({ left: r.left, right: r.right, top: r.top, bottom: r.bottom, height: r.height, center: (r.top + r.bottom) / 2 });
            return { notice: box(e.getBoundingClientRect()), text: box(range.getBoundingClientRect()), firstLine: box([...range.getClientRects()].find(r => r.height > 0)), icon: box(e.querySelector('svg').getBoundingClientRect()), action: box(content.querySelector('a').getBoundingClientRect()), overflow: document.documentElement.scrollWidth > innerWidth };
        });
        expect(geometry.overflow).toBe(false);
        expect(geometry.action.height).toBeGreaterThanOrEqual(48);
        for (const part of [geometry.text, geometry.icon, geometry.action]) {
            expect(part.left).toBeGreaterThanOrEqual(geometry.notice.left);
            expect(part.right).toBeLessThanOrEqual(geometry.notice.right);
            expect(part.bottom).toBeLessThanOrEqual(geometry.notice.bottom);
        }
        if (width >= 768) {
            expect(Math.abs(geometry.text.center - geometry.action.center)).toBeLessThan(3);
            expect(Math.abs(geometry.icon.center - geometry.action.center)).toBeLessThan(3);
            expect(geometry.text.right).toBeLessThan(geometry.action.left);
        } else {
            expect(geometry.action.top).toBeGreaterThanOrEqual(geometry.text.bottom);
            expect(Math.abs(geometry.icon.center - geometry.firstLine.center)).toBeLessThan(5);
        }
        await expect(page.locator('.woocommerce-product-gallery')).toHaveCSS('opacity', '1');
        await page.screenshot({ path: `.local/screens/notice-${width}.png`, fullPage: true });
        await action.click();
        await expect(page).toHaveURL(/\/cart\//);
        await expect(page.locator('.wc-block-cart-items__row:visible').filter({ hasText: 'Kastanienhonig' })).toHaveCount(1);
    });
}
