const { test, expect } = require('@playwright/test');

for (const width of [320, 390, 768, 1440]) {
    test(`Catalogue title leads directly to filters without a floating paragraph at ${width}px`, async ({ page }) => {
        await page.setViewportSize({ width, height: 1000 });
        await page.goto('/');
        const heading = page.locator('.kg-section-heading');
        const title = await heading.locator('h2').boundingBox();
        const copy = heading.locator(':scope > p');
        await expect(copy).toHaveCount(0);
        const filters = await page.locator('.kg-filters').boundingBox();
        expect(Math.abs(title.x - filters.x)).toBeLessThan(1);
        expect(filters.y).toBeGreaterThan(title.y + title.height);
        expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
        await heading.screenshot({ path: `.local/screens/catalogue-heading-${width}.png` });
    });
}

test('General origin uses districts; exact places remain for locations and active collecting', async ({ page }) => {
    await page.goto('/');
    await expect(page.locator('.kg-hero')).toContainText('Bezirken Leibnitz und Deutschlandsberg');
    await expect(page.locator('.kg-hero')).not.toContainText('Hörmsdorf');
    await expect(page.locator('.kg-footer-honey')).toHaveCount(0);
    await expect(page.locator('.kg-footer')).not.toContainText('Bezirke Leibnitz und Deutschlandsberg');
    await expect(page.locator('meta[name="description"]')).toHaveAttribute('content', /Bezirken Leibnitz und Deutschlandsberg/);
    await page.goto('/geschichte/');
    await expect(page.locator('.kg-about-intro')).toContainText('Bezirken Leibnitz und Deutschlandsberg');
    await expect(page.locator('.kg-story-copy')).not.toContainText('Hörmsdorf');
    await expect(page.locator('main')).not.toContainText('Hörmsdorf');
    await page.goto('/kastanien/');
    await expect(page.locator('.kg-hero')).toContainText('Wir bieten Sammeltage');
    await expect(page.locator('main')).toContainText('Altenbach');
    await expect(page.locator('main')).not.toContainText('Wir planen');
    await expect(page.locator('main')).not.toContainText('folgen vor der Ernte');
    await expect(page.locator('main')).not.toContainText('Sobald die Ernte');
    await expect(page.locator('main')).not.toContainText('Bedingungen veröffentlichen wir');
});

for (const width of [320, 390, 900, 1440]) {
    test(`Header count follows native cart changes without counting set components at ${width}px`, async ({ page }) => {
        await page.setViewportSize({ width, height: 1000 });
        await page.goto('/product/geschenkbox/');
        const badge = page.locator('.kg-cart-count');
        await expect(badge).toBeHidden();
        await page.locator('.quantity input').fill('2');
        await page.getByRole('button', { name: 'In den Warenkorb', exact: true }).click();
        await expect(badge).toHaveText('2');
        await expect(badge).toBeVisible();
        await page.goto('/cart/');
        const row = page.locator('.wc-block-cart-items__row:visible');
        await expect(row).toHaveCount(1);
        await row.locator('input').fill('3');
        await row.locator('input').blur();
        await expect(badge).toHaveText('3');
        await expect(page.locator('.kg-cart-count-status')).toHaveText('3 Artikel');
        await row.locator('.wc-block-components-quantity-selector__button--plus').click();
        await expect(badge).toHaveText('4');
        await expect(row.locator('input')).toHaveValue('4');
        await row.locator('.wc-block-components-quantity-selector__button--minus').click();
        await expect(badge).toHaveText('3');
        const spacing = await badge.evaluate(e => {
            const icon = e.closest('.kg-cart-icon').getBoundingClientRect(), number = e.getBoundingClientRect();
            const label = e.closest('a').querySelector('.kg-cart-label').getBoundingClientRect();
            return { touchesIcon: number.left < icon.right && number.right > icon.left && number.bottom > icon.top,
                coversLabel: number.right > label.left, inViewport: number.left >= 0 && number.right <= innerWidth,
                overflow: document.documentElement.scrollWidth > innerWidth };
        });
        expect(spacing.touchesIcon).toBe(true);
        expect(spacing.coversLabel).toBe(false);
        expect(spacing.inViewport).toBe(true);
        expect(spacing.overflow).toBe(false);
        await page.reload();
        await expect(badge).toHaveText('3');
        await page.goto('/geschichte/');
        await expect(badge).toHaveText('3');
        await page.locator('.kg-nav-inner').screenshot({ path: `.local/screens/cart-count-${width}.png` });
        await page.goto('/cart/');
        await row.locator('.wc-block-cart-item__remove-link').click();
        await expect(badge).toBeHidden();
        await expect(page.locator('.kg-cart-count-status')).toHaveText('leer');
    });
}

test('A new guest checkout does not prefill the local administrator email', async ({ page }) => {
    await page.goto('/product/kastanienhonig/');
    await page.getByRole('button', { name: 'In den Warenkorb', exact: true }).click();
    await page.goto('/checkout/');
    await expect(page.locator('#email')).toBeVisible();
    await page.waitForFunction(() => wp.data.select(wc.wcBlocksData.cartStore).hasFinishedResolution('getCartData', []));
    await expect(page.locator('#email')).toHaveValue('');
});

for (const width of [390, 1440]) {
    test(`Main navigation stays identical on honey and chestnut pages at ${width}px`, async ({ page }) => {
        await page.setViewportSize({ width, height: 1000 });
        for (const path of ['/', '/kastanien/', '/geschichte/', '/product/geschenkbox/']) {
            await page.goto(path);
            await expect(page.locator('.kg-cart-link')).toBeVisible();
            if (width === 390) await page.locator('.wp-block-navigation__responsive-container-open').click();
            await expect(page.locator('.kg-navigation a:visible')).toHaveText(['Honig', 'Kastanien', 'Geschenke', 'Über uns']);
            await expect(page.locator('.kg-nav-collect')).toHaveCount(0);
            if (width === 390) await page.locator('.wp-block-navigation__responsive-container-close').click();
        }
    });
}
