const { test, expect } = require('@playwright/test');

test('Story keeps the shared bee perspective and product FAQ answers origin without repeated names', async ({ page }) => {
    await page.goto('/geschichte/');
    const story = page.locator('.kg-story-copy');
    await expect(page.locator('.kg-about-intro')).toContainText('Um beides kümmern wir uns gemeinsam');
    await expect(page.locator('.kg-about-chestnuts')).toHaveCount(0);
    await expect(page.locator('main')).not.toContainText('UNSERE BIENENSTÄNDE');
    await expect(story).toContainText('rund ein Hektar große Edelkastanienfläche');
    await expect(story).toContainText('Wesensgemäße Haltung heißt für uns, das Bienenvolk als Ganzes zu betrachten');
    await expect(story).toContainText('Wenn du Honig verschenkst, kannst du eine Grußkarte dazulegen');
    await expect(story).not.toContainText('Auf dieser Website');
    await expect(story).not.toContainText('Alois');
    await page.goto('/product/kastanienhonig/');
    const faq = page.locator('.kg-product-faq details').filter({ has: page.getByText('Woher kommt der Honig?', { exact: true }) });
    await faq.locator('summary').click();
    await expect(faq).toContainText('Bezirken Leibnitz und Deutschlandsberg in der Südsteiermark');
    await expect(faq).not.toContainText('Alois');
    await expect(faq).not.toContainText('Nina');
});

test('Public shop copy and metadata have no deferred 2027 sale or generic placeholder promises', async ({ page }) => {
    const routes = ['/', '/geschichte/', '/kastanien/', '/product/kastanienhonig/', '/product/bluetenhonig/', '/product/honigduo/', '/product/geschenkbox/', '/cart/', '/shop/', '/my-account/', '/impressum/', '/datenschutz/', '/versand-zahlung/', '/widerruf/'];
    for (const route of routes) {
        const response = await page.goto(route);
        expect(response.status(), route).toBe(200);
        const text = (await page.locator('body').innerText()) + ' ' + await page.title() + ' ' + (await page.locator('meta[name="description"], meta[property^="og:"], meta[name^="twitter:"]').evaluateAll(elements => elements.map(e => e.content).join(' ')));
        expect(text, route).not.toMatch(/\b2027\b|Tradition trifft Innovation|mit Leidenschaft|einzigartiger Genuss|höchste Qualität|Entdecke die Magie|Your cart is currently empty|New in store|You may be interested/i);
    }
    await page.goto('/');
    expect(await page.locator('.kg-hero').innerText()).not.toMatch(/Alois|Nina|aufgewachsen/);
    await expect(page.locator('#ueber-uns')).toContainText('wesensgemäß');
    await page.goto('/geschichte/');
    expect(await page.locator('.kg-story-copy').innerText()).not.toMatch(/Alois|Nina|aufgewachsen/);
});

test('Empty cart speaks German and does not calculate shipping; untouched installation examples are private', async ({ page, request }) => {
    await page.goto('/cart/');
    await expect(page.locator('.wp-block-woocommerce-empty-cart-block')).toContainText('Dein Warenkorb ist noch leer.');
    const shop = page.locator('main').getByRole('link', { name: /^Honig auswählen/ });
    await expect(shop).toBeVisible();
    await expect(shop).toHaveAttribute('href', 'http://localhost:8080/#produkte');
    await expect(page.locator('.wc-block-grid__product')).toHaveCount(0);
    for (const width of [320, 390, 768, 1440]) {
        await page.setViewportSize({ width, height: 900 });
        expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
        expect((await shop.boundingBox()).height).toBeGreaterThanOrEqual(48);
    }
    const cart = await request.get('/wp-json/wc/store/v1/cart');
    expect(cart.ok()).toBe(true);
    const data = await cart.json();
    expect(data.items).toEqual([]);
    expect(Number(data.totals.total_shipping || 0)).toBe(0);
    for (const route of ['/sample-page/', '/hello-world/']) {
        const response = await page.goto(route);
        expect(response.status(), route).toBe(404);
        await expect(page.locator('main')).not.toContainText('XYZ Doohickey');
        await expect(page.locator('main')).not.toContainText('Welcome to WordPress');
    }
});

test('Checkout is keyboard-reachable, exposes email errors and allows a separate foreign billing address', async ({ page }) => {
    await page.goto('/product/geschenkbox/');
    await page.getByRole('button', { name: 'In den Warenkorb', exact: true }).click();
    await page.goto('/checkout/');
    async function tabTo(locator) {
        for (let step = 0; step < 100; step++) {
            if (await locator.evaluate(e => e === document.activeElement)) break;
            await page.keyboard.press('Tab');
        }
        await expect(locator).toBeFocused();
        expect(await locator.evaluate(e => parseFloat(getComputedStyle(e).outlineWidth))).toBeGreaterThanOrEqual(2);
    }
    const email = page.locator('#email');
    await tabTo(email);
    await page.keyboard.insertText('keine-email');
    await page.keyboard.press('Tab');
    await expect(email).toHaveAttribute('aria-invalid', 'true');
    const error = await email.getAttribute('aria-errormessage');
    expect(error).toBeTruthy();
    await expect(page.locator(`[id="${error}"]`)).toBeVisible();
    await tabTo(email);
    await page.keyboard.press('ControlOrMeta+A');
    await page.keyboard.insertText('keyboard-check@example.invalid');
    await page.keyboard.press('Tab');
    await expect(email).not.toHaveAttribute('aria-invalid', 'true');
    const same = page.getByRole('checkbox', { name: 'Gleiche Adresse als Rechnungsadresse verwenden', exact: true });
    await tabTo(same);
    await page.keyboard.press('Space');
    await expect(same).not.toBeChecked();
    const country = page.locator('#billing-country');
    await tabTo(country);
    // Native select keyboard type-ahead; no DOM or private-store manipulation.
    await page.keyboard.press('d');
    await page.keyboard.press('e');
    await page.keyboard.press('u');
    await page.keyboard.press('Enter');
    await expect(country).toHaveValue('DE');
    await expect(page.locator('#shipping-country')).toHaveValue('AT');
    await expect(email).toHaveValue('keyboard-check@example.invalid');
});
