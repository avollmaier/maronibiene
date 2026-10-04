const { test, expect } = require('@playwright/test');

// Text-only enlargement is intentionally separate from viewport/reflow tests.
// Snapshot computed sizes first, so inherited sizes are not doubled repeatedly.
for (const width of [320, 390, 1440]) {
    test(`Text enlarged to 200% remains readable at ${width}px`, async ({ page }) => {
        await page.setViewportSize({ width, height: 1000 });
        for (const route of ['/', '/geschichte/', '/kastanien/', '/product/geschenkbox/']) {
            await page.goto(route);
            await page.evaluate(() => document.fonts.ready);
            await page.evaluate(() => {
                const sizes = [...document.querySelectorAll('body *')].map(element => [element, getComputedStyle(element).fontSize]);
                for (const [element, size] of sizes) element.style.setProperty('font-size', `${parseFloat(size) * 2}px`, 'important');
            });
            expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), route).toBe(true);
            await expect(page.locator('h1')).toBeVisible();
            const clipped = await page.locator('main h1, main h2, main h3, main button, main summary').evaluateAll(elements => elements.filter(element => {
                const style = getComputedStyle(element);
                return element.getClientRects().length && style.overflowX !== 'visible' && element.scrollWidth > element.clientWidth + 2;
            }).map(element => element.textContent.trim()));
            expect(clipped, route).toEqual([]);
        }
    });
}

for (const width of [320, 390, 1440]) {
    test(`Cart and Checkout text enlarged to 200% at ${width}px`, async ({ page }) => {
        await page.setViewportSize({ width, height: 1000 });
        await page.goto('/product/geschenkbox/');
        await page.getByRole('button', { name: 'In den Warenkorb', exact: true }).click();
        for (const route of ['/cart/', '/checkout/']) {
            await page.goto(route);
            await expect(page.locator('main')).toContainText('Geschenkbox');
            await page.evaluate(() => document.fonts.ready);
            await page.evaluate(() => {
                const sizes = [...document.querySelectorAll('body *')].map(element => [element, getComputedStyle(element).fontSize]);
                for (const [element, size] of sizes) element.style.setProperty('font-size', `${parseFloat(size) * 2}px`, 'important');
            });
            expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), route).toBe(true);
            const clipped = await page.locator('main h1, main h2, main h3, main button, main summary').evaluateAll(elements => elements.filter(element => {
                const style = getComputedStyle(element);
                return element.getClientRects().length && style.overflowX !== 'visible' && element.scrollWidth > element.clientWidth + 2;
            }).map(element => element.textContent.trim()));
            expect(clipped, route).toEqual([]);
            if (route === '/checkout/') {
                const overlaps = await page.locator('.wc-blocks-components-select__container').evaluateAll(elements => elements.filter(element => {
                    const label = element.querySelector('label');
                    const select = element.querySelector('select');
                    return label && select && label.getBoundingClientRect().bottom > select.getBoundingClientRect().top;
                }).map(element => element.querySelector('label').textContent));
                expect(overlaps, 'Select labels must not overlap their selected values').toEqual([]);
                const misplacedArrows = await page.locator('.wc-blocks-components-select__container').evaluateAll(elements => elements.filter(element => {
                    const select = element.querySelector('select')?.getBoundingClientRect();
                    const arrow = element.querySelector('svg')?.getBoundingClientRect();
                    return select && arrow && Math.abs((select.top + select.bottom - arrow.top - arrow.bottom) / 2) > 2;
                }).map(element => element.querySelector('label').textContent));
                expect(misplacedArrows, 'Dropdown arrows remain centered in the controls').toEqual([]);
                const tightLines = await page.locator('.wc-block-components-checkbox__label').evaluateAll(elements => elements.filter(element => {
                    const style = getComputedStyle(element);
                    return parseFloat(style.lineHeight) < parseFloat(style.fontSize);
                }).map(element => element.textContent));
                expect(tightLines, 'Enlarged checkbox text must have non-overlapping lines').toEqual([]);
            }
            await page.screenshot({ path: `.local/screens/${route.includes('checkout') ? 'checkout' : 'cart'}-text-200-${width}.png`, fullPage: true });
        }
    });
}

test('Keyboard skip link reaches main content with a visible focus indicator', async ({ page }) => {
    await page.goto('/');
    await page.keyboard.press('Tab');
    const skip = page.getByRole('link', { name: 'Zum Inhalt springen' });
    await expect(skip).toBeFocused();
    await expect(skip).toBeInViewport();
    expect(await skip.evaluate(element => parseFloat(getComputedStyle(element).outlineWidth))).toBeGreaterThanOrEqual(2);
    await page.keyboard.press('Enter');
    await expect(page).toHaveURL(/#main$/);
    // Native fragment navigation moves the sequential focus starting point;
    // the non-interactive main element need not become document.activeElement.
    await page.keyboard.press('Tab');
    await expect(page.getByRole('link', { name: 'Honig auswählen' })).toBeFocused();
});

test('Mobile navigation opens, traps Tab and returns focus using only the keyboard', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/');
    const open = page.locator('.wp-block-navigation__responsive-container-open');
    // Reach the menu using actual Tab presses, not programmatic focus.
    for (let step = 0; step < 12 && !await open.evaluate(element => element === document.activeElement); step++) {
        await page.keyboard.press('Tab');
    }
    await expect(open).toBeFocused();
    await page.keyboard.press('Enter');
    const dialog = page.locator('.is-menu-open');
    await expect(dialog).toBeVisible();
    for (let step = 0; step < 12; step++) {
        await page.keyboard.press('Tab');
        expect(await dialog.evaluate(element => element.contains(document.activeElement))).toBe(true);
        const focused = page.locator(':focus');
        await expect(focused).toBeInViewport();
        expect(await focused.evaluate(element => parseFloat(getComputedStyle(element).outlineWidth))).toBeGreaterThanOrEqual(2);
    }
    await page.keyboard.press('Escape');
    await expect(dialog).toHaveCount(0);
    await expect(open).toBeFocused();
});
