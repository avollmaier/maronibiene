const { test, expect } = require('@playwright/test');

for (const width of [320, 390, 768, 1440]) {
    test(`English content and compact language controls work without footer overlays at ${width}px`, async ({ page }) => {
        await page.setViewportSize({ width, height: 900 });
        for (const [path, title] of [['/', /Honey\s*&\s*Chestnuts/i], ['/geschichte/', 'Bees, honey'], ['/kastanien/', 'Chestnuts'], ['/product/geschenkbox/', 'Gift box'], ['/widerruf/', 'Withdrawal and cancellation']]) {
            await page.goto('/en' + path);
            await expect(page.locator('html')).toHaveAttribute('lang', 'en-US');
            await expect(page.locator('h1')).toContainText(title);
            const english = page.locator('header .kg-language-switcher').getByRole('link', { name: 'English', exact: true });
            await expect(english).toHaveText('EN');
            await expect(english).toHaveAttribute('aria-current', 'true');
            await expect(page.locator('.trp-floating-switcher')).toHaveCount(0);
            expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), path).toBe(true);
            expect((await page.locator('.kg-nav-inner').boundingBox()).height).toBe(width > 900 ? 94 : 76);
            await page.locator('footer .kg-language-switcher').scrollIntoViewIfNeeded();
            const footer = await page.locator('.kg-footer-bottom').boundingBox(), language = await page.locator('footer .kg-language-switcher').boundingBox();
            expect(language.x).toBeGreaterThanOrEqual(footer.x);
            expect(language.y + language.height).toBeLessThanOrEqual(footer.y + footer.height + 1);
        }
        await page.locator('header .kg-language-switcher').getByRole('link', { name: 'Deutsch', exact: true }).click();
        await expect(page).toHaveURL(/\/widerruf\/$/);
        await expect(page.locator('html')).toHaveAttribute('lang', 'de-AT');
        await page.goto('/en/geschichte/');
        await expect(page.locator('.kg-about-intro')).toContainText('the districts of Leibnitz and Deutschlandsberg');
        await expect(page.locator('.kg-story-copy')).toContainText('sweet chestnut');
        await expect(page.locator('.kg-about-chestnuts')).toHaveCount(0);
        await expect(page.locator('main')).not.toContainText('OUR APIARIES');
        await page.locator('main').screenshot({ path: `.local/screens/about-short-en-${width}.png` });
        await page.locator('footer').screenshot({ path: `.local/screens/footer-en-${width}.png` });
    });
}

test('Switching language preserves the native cart and gift message; native English checkout and live +/- work', async ({ page }) => {
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    page.on('console', message => {
        if (message.type() !== 'error') return;
        const source = message.location().url;
        const url = source ? new URL(source) : null;
        errors.push(message.text() + (url ? ` [${url.host}${url.pathname}]` : ''));
    });
    await page.goto('/en/product/geschenkbox/');
    await page.getByLabel('Add a greeting card · free').check();
    await page.getByLabel('Your message (optional)').fill('Honig 🌰 — Für Nina');
    await page.getByLabel('From (optional)').fill('Alex');
    await page.getByRole('button', { name: 'Add to cart', exact: true }).click();
    await page.goto('/en/cart/');
    const row = page.locator('.wc-block-cart-items__row:visible');
    await expect(row).toHaveCount(1);
    await expect(row).toContainText('Gift box');
    await row.locator('.wc-block-components-quantity-selector__button--plus').click();
    await expect(page.locator('.kg-cart-count')).toHaveText('2');
    await expect(page.locator('.kg-cart-count-status')).toHaveText('2 items');
    await page.locator('header .kg-language-switcher').getByRole('link', { name: 'Deutsch' }).click();
    await expect(page.locator('.kg-cart-count')).toHaveText('2');
    await expect(page.getByLabel('Deine Nachricht (optional)')).toHaveValue('Honig 🌰 — Für Nina');
    await page.goto('/en/checkout/');
    await expect(page.locator('h1')).toHaveText('Address, payment and review');
    await expect(page.locator('#email')).toHaveValue('');
    await expect(page.locator('#kg-checkout-message')).toHaveValue('Honig 🌰 — Für Nina');
    await expect(page.locator('#kg-checkout-count')).toHaveText('18 / 240 characters');
    await expect(page.locator('.kg-checkout-card')).toContainText('Your greeting card');
    expect(errors).toEqual([]);
});

for (const width of [390, 1440]) {
    test(`Header scroll transition stays smooth and respects focus and reduced motion at ${width}px`, async ({ page }) => {
        await page.setViewportSize({ width, height: 900 });
        await page.goto('/');
        const header = page.locator('header.wp-block-template-part');
        expect(await header.evaluate(e => getComputedStyle(e).transitionDuration)).toBe('0.32s');
        await page.evaluate(() => scrollTo({ top: 700, behavior: 'instant' }));
        await expect(header).toHaveClass(/kg-header-away/);
        await expect.poll(() => header.evaluate(e => e.getBoundingClientRect().bottom)).toBeLessThanOrEqual(1);
        await page.evaluate(() => scrollTo({ top: 650, behavior: 'instant' }));
        await expect(header).not.toHaveClass(/kg-header-away/);
        await expect.poll(() => header.evaluate(e => e.getBoundingClientRect().top)).toBe(0);
        await page.locator('header .kg-cart-link a').focus();
        await page.evaluate(() => scrollTo({ top: 1000, behavior: 'instant' }));
        await expect(header).not.toHaveClass(/kg-header-away/);
        await page.emulateMedia({ reducedMotion: 'reduce' });
        await page.locator('header .kg-cart-link a').evaluate(e => e.blur());
        await page.evaluate(() => scrollTo({ top: 1600, behavior: 'instant' }));
        await expect(header).not.toHaveClass(/kg-header-away/);
        expect(await header.evaluate(e => getComputedStyle(e).transitionDuration)).toBe('0s');
    });
}
