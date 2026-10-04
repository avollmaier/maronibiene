const { test, expect } = require('@playwright/test');
const fs = require('node:fs');

for (const firstUse of [false, true]) {
test(`Animation settings are available on the selected native image in the real editor${firstUse ? ' with first-use guide' : ''}`, async ({ page }) => {
    const password = fs.readFileSync('.env', 'utf8').match(/^ADMIN_PASSWORD=(.+)$/m)[1].trim();
    await page.goto('/wp-login.php');
    await page.locator('#user_login').fill('kastaniengold-local');
    await page.locator('#user_pass').fill(password);
    await page.locator('#wp-submit').click();
    await page.goto('/wp-admin/edit.php?post_type=page');
    await page.getByRole('link', { name: 'Honig', exact: true }).first().click();
    await page.waitForFunction(() => window.wp?.data?.select('core/block-editor').getBlocks().length > 0);
    if (firstUse) {
        // Reproduce a fresh editor without changing the administrator's saved preferences.
        await page.evaluate(async () => {
            await wp.data.dispatch('core/preferences').setPersistenceLayer({
                get: async () => ({ 'core/edit-post': { welcomeGuide: true } }),
                set: () => {},
            });
        });
    }
    const labels = await page.evaluate(() => ({
        settingsButton: wp.i18n._x('Settings', 'panel button label'),
        settingsTab: wp.i18n.__('Settings'),
        blockTab: wp.i18n.__('Block'),
        welcome: wp.i18n.__('Welcome to the editor'),
        close: wp.i18n.__('Close'),
    }));
    const welcome = page.getByRole('dialog', { name: labels.welcome, exact: true });
    if (firstUse) await expect(welcome).toBeVisible();
    if (await welcome.isVisible()) await welcome.getByRole('button', { name: labels.close, exact: true }).click();
    await page.evaluate(() => {
        const find = blocks => {
            for (const block of blocks) {
                if (block.name === 'core/image' && block.attributes.className?.includes('kg-subtle-motion')) return block;
                const inner = find(block.innerBlocks || []);
                if (inner) return inner;
            }
        };
        const image = find(wp.data.select('core/block-editor').getBlocks());
        if (!image) throw new Error('Animated native image missing from editor');
        wp.data.dispatch('core/block-editor').selectBlock(image.clientId);
    });
    const animations = page.getByRole('button', { name: 'Animations', exact: true });
    const settings = page.getByRole('button', { name: labels.settingsButton, exact: true });
    if (await settings.getAttribute('aria-expanded') !== 'true') {
        await settings.click();
    }
    await page.getByRole('tab', { name: labels.blockTab, exact: true }).click();
    await page.getByRole('tab', { name: labels.settingsTab, exact: true }).click();
    await animations.click();
    await expect(page.locator('.o-animations-control')).toBeVisible();
    await expect(page.locator('.o-animations-control')).toContainText('Fade In');
    await expect(page.getByLabel('Speed', { exact: true })).toHaveValue('faster');
    expect(await page.evaluate(() => {
        const invalid = blocks => blocks.flatMap(block => [ ...(block.isValid === false ? [block.name] : []), ...invalid(block.innerBlocks || []) ]);
        return invalid(wp.data.select('core/block-editor').getBlocks());
    })).toEqual([]);
});
}

test('Official animation engine fades selected images once and leaves purchase UI untouched', async ({ page }) => {
    const requests = [];
    page.on('request', request => requests.push(request.url()));
    await page.goto('/');
    const images = page.locator('.kg-subtle-motion');
    await expect(images).toHaveCount(3);
    await expect(page.locator('script[src*="/blocks-animation/build/animation/frontend.js"]')).toHaveCount(1);
    await expect(page.locator('header .animated,.kg-hero .animated')).toHaveCount(0);
    const image = images.first();
    await expect(image).toHaveClass(/o-anim-ready/);
    await image.evaluate(e => {
        e.dataset.animationStarts = '0';
        e.addEventListener('animationstart', () => { e.dataset.animationStarts = String(Number(e.dataset.animationStarts) + 1); });
    });
    await image.scrollIntoViewIfNeeded();
    await expect.poll(() => image.evaluate(e => getComputedStyle(e).animationName)).toBe('fadeIn');
    expect(await image.evaluate(e => parseFloat(getComputedStyle(e).animationDuration))).toBe(0.5);
    await expect(image).not.toHaveClass(/\banimated\b/);
    expect(await image.getAttribute('data-animation-starts')).toBe('1');
    await page.evaluate(() => scrollTo(0, 0));
    await image.scrollIntoViewIfNeeded();
    expect(await image.evaluate(e => parseFloat(getComputedStyle(e).animationDuration))).toBe(0);
    expect(await image.getAttribute('data-animation-starts')).toBe('1');
    expect(requests.filter(url => /blocks-animation/.test(url)).every(url => new URL(url).origin === 'http://localhost:8080')).toBe(true);
    await page.goto('/geschichte/');
    await expect(page.locator('.kg-subtle-motion')).toHaveCount(2);
    for (const route of ['/product/geschenkbox/', '/cart/', '/checkout/', '/kastanien/']) {
        await page.goto(route);
        await expect(page.locator('.kg-subtle-motion')).toHaveCount(0);
        await expect(page.locator('script[src*="/blocks-animation/build/animation/frontend.js"]')).toHaveCount(0);
    }
});

test('Reduced motion and failed animation scripts never hide content', async ({ browser }) => {
    for (const scenario of [{ reducedMotion: 'reduce' }, { javaScriptEnabled: false }, { print: true }, {}]) {
        const { print, ...options } = scenario;
        const context = await browser.newContext(options);
        const page = await context.newPage();
        if (print) await page.emulateMedia({ media: 'print' });
        if (!print && !options.reducedMotion && options.javaScriptEnabled !== false) {
            await page.route('**/blocks-animation/build/animation/frontend.js*', route => route.abort());
        }
        await page.goto('http://localhost:8080/');
        const images = page.locator('.kg-subtle-motion');
        await expect(images).toHaveCount(3);
        for (const image of await images.all()) {
            await image.scrollIntoViewIfNeeded();
            await expect(image).toBeVisible();
            expect(await image.evaluate(e => getComputedStyle(e).opacity)).toBe('1');
            expect(await image.evaluate(e => getComputedStyle(e).animationName)).toBe('none');
        }
        await context.close();
    }
});
