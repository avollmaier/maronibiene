const { test, expect } = require('@playwright/test');
const AxeBuilder = require('@axe-core/playwright').default;
const fs = require('node:fs');
const path = require('node:path');
const routes = ['/', '/geschichte/', '/kastanien/', '/product/kastanienhonig/', '/product/bluetenhonig/', '/product/honigduo/', '/product/geschenkbox/', '/impressum/', '/datenschutz/', '/versand-zahlung/', '/widerruf/'];
for (const width of [320, 390, 768, 1440]) {
    for (const route of routes) {
        test(`${route} at ${width}px: layout, images and scripts`, async ({ page }) => {
            const errors = [];
            page.on('pageerror', e => errors.push(e.message));
            await page.setViewportSize({ width, height: 1000 });
            const response = await page.goto(route);
            expect(response.status()).toBe(200);
            await page.evaluate(() => document.fonts.ready);
            if (route.includes('/product/')) {
                await expect(page.locator('h1')).not.toContainText('Great things');
                const productBox = await page.locator('.kg-product-page').boundingBox();
                expect(productBox.x).toBe(width <= 360 ? 18 : width <= 760 ? 24 : width <= 1260 ? 40 : (width - 1200) / 2);
                await expect(page.locator('main')).toHaveCount(1);
            }
            // Visit each image and wait while it is actually in the viewport.
            // Racing past lazy images in two frames can skip browser loading.
            for (const picture of await page.locator('img').all()) {
                if (!await picture.evaluate(image => Boolean(image.getClientRects().length))) continue;
                await picture.scrollIntoViewIfNeeded();
                await expect.poll(() => picture.evaluate(image => image.complete && image.naturalWidth > 0), { timeout: 15000 }).toBe(true);
            }
            await page.locator('img').evaluateAll(images => Promise.all(images.filter(i => i.getClientRects().length).map(i => i.decode().catch(() => {}))));
            expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
            await expect(page.locator('h1')).toHaveCount(1);
            expect(errors).toEqual([]);
            await page.evaluate(() => scrollTo(0, 0));
            await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
            await expect(page.locator('.kg-header')).toBeInViewport();
            await page.screenshot({ path: `.local/screens/${route === '/' ? 'honig' : route.replaceAll('/', '-')}-${width}.png`, fullPage: true });
        });
    }
}
test('Filters preserve focus, reload, back/forward and work without JavaScript', async ({ page, browser, baseURL }) => {
    await page.goto('/');
    const singles = page.getByRole('link', { name: 'Einzelgläser', exact: true });
    await singles.focus();
    await page.keyboard.press('Enter');
    await expect(singles).toBeFocused();
    await expect(page.locator('.kg-product-card:visible')).toHaveCount(2);
    await page.getByRole('link', { name: 'Duos & Geschenke', exact: true }).click();
    await expect(page.locator('.kg-product-card:visible h3')).toHaveText(['Honigduo', 'Geschenkbox']);
    await page.goBack();
    await expect(page.locator('.kg-product-card:visible h3')).toHaveText(['Kastanienhonig', 'Blütenhonig']);
    await page.goForward();
    await page.reload();
    await expect(page.locator('.kg-product-card:visible h3')).toHaveText(['Honigduo', 'Geschenkbox']);
    const context = await browser.newContext({ javaScriptEnabled: false });
    const plain = await context.newPage();
    await plain.goto(baseURL + '/?honig=einzelglaeser#produkte');
    await expect(plain.locator('.kg-product-card:visible')).toHaveCount(2);
    await context.close();
});
test('Mobile menu closes after anchor selection and supports Escape', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/');
    await expect(page.locator('.kg-mobile-tabs')).toHaveCount(0);
    const open = page.locator('.wp-block-navigation__responsive-container-open');
    await open.click();
    await expect(page.locator('.is-menu-open')).toBeVisible();
    await page.locator('.is-menu-open').getByRole('link', { name: 'Honig', exact: true }).click();
    await expect(page.locator('.is-menu-open')).toHaveCount(0);
    await open.click();
    await page.keyboard.press('Escape');
    await expect(page.locator('.is-menu-open')).toHaveCount(0);
    await expect(open).toBeFocused();
});
test('Chestnut and honey pages highlight their own offers and the 404 links home', async ({ page, baseURL }) => {
    await page.goto('/kastanien/');
    await expect(page.locator('body')).toHaveClass(/kg-chestnut/);
    await expect(page.locator('main')).not.toContainText('2026 ging dann alles schnell');
    await expect(page.locator('main .single_add_to_cart_button')).toHaveCount(0);
    await expect(page.locator('#erntetermine')).toBeVisible();
    await page.goto('/');
    await expect(page.locator('body')).toHaveClass(/kg-home/);
    await expect(page.locator('#produkte')).toBeVisible();
    await expect(page.locator('#maroni')).toBeVisible();
    const missing = await page.goto('/diese-seite-gibt-es-nicht/');
    expect(missing.status()).toBe(404);
    await expect(page.getByRole('heading', { level: 1 })).toContainText('noch nicht gelandet');
    await page.locator('main').getByRole('link', { name: /Startseite/ }).click();
    await expect(page).toHaveURL(baseURL + '/');
});
for (const route of ['/', '/geschichte/', '/kastanien/']) {
    test(`Automated WCAG checks ${route}`, async ({ page }) => {
        await page.goto(route);
        const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa']).analyze();
        expect(results.violations.map(v => ({ id: v.id, nodes: v.nodes.map(n => n.target) }))).toEqual([]);
    });
}
test('Native content remains valid and editable in WordPress', async ({ page }) => {
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    const env = fs.readFileSync(path.resolve('.env'), 'utf8');
    const password = env.match(/^ADMIN_PASSWORD=(.+)$/m)[1].trim();
    await page.goto('/wp-login.php');
    await page.locator('#user_login').fill('maronibiene-local');
    await page.locator('#user_pass').fill(password);
    await page.locator('#wp-submit').click();
    await page.goto('/wp-admin/edit.php?post_type=page');
    await page.getByRole('link', { name: 'Honig', exact: true }).first().click();
    await page.waitForFunction(() => window.wp?.blocks?.getBlockType('core/paragraph'));
    await page.waitForFunction(() => window.wp.data.select('core/block-editor').getBlocks().length > 0);
    const result = await page.evaluate(async () => {
        const pages = await wp.apiFetch({ path: '/wp/v2/pages?context=edit&slug=honig,geschichte,kastanien,cart,checkout,impressum' });
        const collect = list => list.flatMap(b => [...(b.isValid === false ? [b.name] : []), ...collect(b.innerBlocks || [])]);
        return { count: pages.length, invalid: pages.flatMap(p => collect(wp.blocks.parse(p.content.raw))) };
    });
    expect(result.count).toBe(6);
    expect(result.invalid).toEqual([]);
    await expect(page.frameLocator('iframe[name="editor-canvas"]').locator('.kg-catalogue')).toBeVisible();
    expect(errors).toEqual([]);
});

test('Legal navigation, electronic withdrawal and harvest booking states', async ({ page }) => {
    await page.goto('/');
    await expect(page.getByRole('link', { name: 'Impressum', exact: true })).toHaveAttribute('href', /impressum/);
    await expect(page.getByRole('link', { name: 'Datenschutz', exact: true })).toHaveAttribute('href', /datenschutz/);
    await expect(page.getByRole('link', { name: 'Widerruf', exact: true })).toHaveAttribute('href', /widerruf/);
    await expect(page.getByRole('link', { name: 'Vertrag widerrufen', exact: true })).toHaveAttribute('href', /widerruf/);
    await page.goto('/widerruf/');
    await expect(page.getByRole('button', { name: 'Widerruf bestätigen' })).toBeVisible();
    await expect(page.getByLabel('Bestellnummer')).toBeVisible();
    const legalAxe = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa']).analyze();
    expect(legalAxe.violations.map(v => v.id)).toEqual([]);
    await expect(page.locator('.kg-withdrawal-model')).toContainText('Muster-Widerrufsformular');
    await page.emulateMedia({ media: 'print' });
    await expect(page.locator('.kg-withdrawal-model')).toBeVisible();
    await expect(page.getByRole('button', { name: 'Widerruf bestätigen' })).toBeHidden();
    await page.emulateMedia({ media: 'screen' });
    await page.goto('/kastanien/#erntetermine');
    if (await page.locator('.kg-harvest-select').count()) {
        await expect(page.getByLabel('Sammeltag', { exact: true })).toBeVisible();
    } else {
        await expect(page.locator('.kg-booking-empty')).toContainText('keine buchbaren Sammeltage');
    }
});
