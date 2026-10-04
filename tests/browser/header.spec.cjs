const { test, expect } = require('@playwright/test');
for (const width of [320, 390, 768, 900, 1024, 1440]) {
    test(`Shared header logo and navigation alignment at ${width}px`, async ({ page }) => {
        await page.setViewportSize({ width, height: 900 });
        let reference;
        for (const route of ['/', '/kastanien/', '/geschichte/', '/product/geschenkbox/', '/cart/', '/checkout/']) {
            await page.goto(route);
            await page.evaluate(() => document.fonts.ready);
            const header = page.locator('.kg-nav-inner');
            const logo = header.locator('.kg-header-logo .custom-logo-link');
            await expect(logo).toBeVisible();
            await expect(logo.locator('img')).toHaveAttribute('alt', 'Kastaniengold');
            const geometry = await logo.boundingBox();
            const image = await logo.locator('img').getAttribute('src');
            const current = { width: geometry.width, height: geometry.height, image };
            reference ??= current;
            expect(current, route).toEqual(reference);
            const headerBox = await header.boundingBox();
            expect(headerBox.height).toBe(width <= 900 ? 88 : 112);
            await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
            const open = header.locator('.wp-block-navigation__responsive-container-open');
            if (width <= 900) {
                await expect(open).toBeVisible();
                await open.click();
                await expect(page.locator('.is-menu-open')).toBeVisible();
                await page.keyboard.press('Escape');
                await expect(open).toBeFocused();
            } else {
                await expect(open).toBeHidden();
                const centers = await header.locator('.kg-navigation a:visible,.kg-cart-link a:visible').evaluateAll(links => links.map(link => { const rect = link.getBoundingClientRect(); return rect.y + rect.height / 2; }));
                expect(Math.max(...centers) - Math.min(...centers), route).toBeLessThanOrEqual(1);
            }
        }
    });
}

for (const width of [390, 1440]) {
    test(`Navigation has one consistent current-section marker at ${width}px`, async ({ page }) => {
        await page.setViewportSize({ width, height: 900 });
        const routes = [
            ['/', 'honey'], ['/kastanien/', 'chestnuts'], ['/geschichte/', 'story'],
            ['/product/geschenkbox/', 'gift'], ['/product/kastanienhonig/', 'honey'],
            ['/cart/', null], ['/kastanien/#selber-sammeln', 'chestnuts'], ['/', 'honey']
        ];
        async function check(section) {
            const current = page.locator('.kg-navigation a[aria-current="page"]');
            await expect(current).toHaveCount(section ? 1 : 0);
            if (section) {
                await expect(page.locator(`.kg-nav-${section} > a`)).toHaveAttribute('aria-current', 'page');
                expect(await current.evaluate(e => getComputedStyle(e, '::after').backgroundColor)).not.toBe('rgba(0, 0, 0, 0)');
            }
            const inactiveLines = await page.locator('.kg-navigation a:not([aria-current="page"])').evaluateAll(es => es.filter(e => getComputedStyle(e, '::after').backgroundColor !== 'rgba(0, 0, 0, 0)').map(e => e.textContent));
            expect(inactiveLines).toEqual([]);
            if (width === 1440) {
                const inactive = page.locator('.kg-navigation a:not([aria-current="page"]):visible').first();
                await inactive.hover();
                expect(await inactive.evaluate(e => getComputedStyle(e).textDecorationLine)).toBe('none');
                expect(await inactive.evaluate(e => getComputedStyle(e, '::after').backgroundColor)).toBe('rgba(0, 0, 0, 0)');
            }
            const mobile = page.locator('.kg-mobile-tabs a[aria-current="page"]');
            await expect(mobile).toHaveCount(['honey', 'chestnuts'].includes(section) ? 1 : 0);
        }
        for (const [route, section] of routes) {
            await page.goto(route);
            await check(section);
        }
        await page.goBack();
        await check('chestnuts');
        await page.goForward();
        await check('honey');
        await page.reload();
        await check('honey');
    });
}
