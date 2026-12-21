const { test, expect } = require('@playwright/test');
for (const width of [320, 390, 768, 900]) {
    test(`Mobile menu covers the viewport and keeps all links usable at ${width}px`, async ({ page }) => {
        await page.setViewportSize({ width, height: 480 });
        let referenceStyle;
        for (const route of ['/', '/kastanien/', '/geschichte/', '/product/geschenkbox/', '/cart/', '/checkout/', '/en/']) {
            await page.goto(route);
            const open = page.locator('.wp-block-navigation__responsive-container-open');
            expect(await open.evaluate(el => ({ background: getComputedStyle(el).backgroundColor, border: getComputedStyle(el).borderWidth, shadow: getComputedStyle(el).boxShadow }))).toEqual({ background: 'rgba(0, 0, 0, 0)', border: '0px', shadow: 'none' });
            await open.click();
            const menu = page.locator('.is-menu-open');
            await expect(menu).toBeVisible();
            await expect(menu.locator('.kg-menu-brand img')).toBeVisible();
            const style = await menu.evaluate(el => ({ background: getComputedStyle(el).backgroundColor, color: getComputedStyle(el).color, font: getComputedStyle(el.querySelector('a')).fontFamily }));
            referenceStyle ??= style;
            expect(style, route).toEqual(referenceStyle);
            const bounds = await menu.boundingBox();
            expect(bounds.x).toBe(0);
            expect(bounds.y).toBe(0);
            expect(bounds.width).toBe(width);
            expect(bounds.height).toBe(480);
            const links = menu.getByRole('link');
            await expect(links).toHaveCount(5);
            await expect(links.first()).toHaveText(route === '/en/' ? 'Home' : 'Startseite');
            const brandBox = await menu.locator('.kg-menu-brand').boundingBox();
            const firstLinkBox = await links.first().boundingBox();
            expect(firstLinkBox.y).toBeGreaterThan(brandBox.y + brandBox.height);
            for (const link of await links.all()) {
                await link.scrollIntoViewIfNeeded();
                await expect(link).toBeInViewport();
                const box = await link.boundingBox();
                expect(box.height).toBeGreaterThanOrEqual(48);
                expect(box.width).toBeGreaterThan(width / 2);
                // The link must receive the tap, rather than header utility links.
                expect(await link.evaluate(el => {
                    const box = el.getBoundingClientRect();
                    return el.contains(document.elementFromPoint(box.x + box.width / 2, box.y + box.height / 2));
                })).toBe(true);
            }
            await page.keyboard.press('Escape');
            await expect(open).toBeFocused();
            await expect(open).toHaveCSS('outline-style', 'solid');
            await expect(open).toHaveCSS('outline-width', '2px');
        }
    });
}
test('Mobile touch closes the menu without leaving a framed burger button', async ({ browser, baseURL }) => {
    const context = await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true });
    const page = await context.newPage();
    await page.goto(baseURL + '/');
    const open = page.locator('.wp-block-navigation__responsive-container-open');
    await open.tap();
    const close = page.locator('.is-menu-open .wp-block-navigation__responsive-container-close');
    await expect(close).toBeVisible();
    await close.tap();
    await expect(page.locator('.is-menu-open')).toHaveCount(0);
    expect(await open.evaluate(el => ({ background: getComputedStyle(el).backgroundColor, border: getComputedStyle(el).borderWidth, shadow: getComputedStyle(el).boxShadow, outline: getComputedStyle(el).outlineStyle }))).toEqual({ background: 'rgba(0, 0, 0, 0)', border: '0px', shadow: 'none', outline: 'none' });
    await context.close();
});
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
            await expect(logo.locator('img')).toHaveAttribute('alt', 'Die Maronibiene');
            await expect(logo.locator('img')).toHaveAttribute('src', /\.svg(?:\?|$)/);
            const geometry = await logo.boundingBox();
            const image = await logo.locator('img').getAttribute('src');
            const current = { width: geometry.width, height: geometry.height, image };
            reference ??= current;
            expect(current, route).toEqual(reference);
            const headerBox = await header.boundingBox();
            expect(headerBox.height).toBe(width <= 900 ? 76 : 94);
            const language = header.locator('.kg-language-switcher');
            await expect(language.getByRole('link', { name: 'Deutsch', exact: true })).toHaveText('DE');
            await expect(language.getByRole('link', { name: 'English', exact: true })).toHaveText('EN');
            const languageBox = await language.boundingBox();
            const headerCenter = headerBox.y + headerBox.height / 2;
            expect(Math.abs(languageBox.y + languageBox.height / 2 - headerCenter), route).toBeLessThanOrEqual(1);
            expect(languageBox.x, route).toBeGreaterThanOrEqual(geometry.x + geometry.width);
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
            ['/', 'home'], ['/kastanien/', 'chestnuts'], ['/geschichte/', 'story'],
            ['/product/geschenkbox/', 'gift'], ['/product/kastanienhonig/', 'honey'],
            ['/cart/', null], ['/kastanien/#selber-sammeln', 'chestnuts'], ['/', 'home']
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
            await expect(mobile).toHaveCount(0);
            await expect(page.locator('.kg-header .kg-mobile-tabs')).toHaveCount(0);
        }
        for (const [route, section] of routes) {
            await page.goto(route);
            await check(section);
        }
        await page.goBack();
        await check('chestnuts');
        await page.goForward();
        await check('home');
        await page.reload();
        await check('home');
    });
}
