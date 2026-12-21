const { test, expect } = require('@playwright/test');

test('Fresh guest shopping works without attribution cookies or external requests', async ({ page, context, baseURL }) => {
    const external = new Set();
    const errors = [];
    page.on('request', request => {
        const url = new URL(request.url());
        if (['http:', 'https:'].includes(url.protocol) && url.origin !== new URL(baseURL).origin) external.add(url.host);
    });
    page.on('pageerror', error => errors.push(error.message));
    await page.goto('/');
    await expect(page.locator('script[src*="wp-emoji"],img[src*="s.w.org"]')).toHaveCount(0);
    expect(await page.evaluate(() => typeof window._wpemojiSettings)).toBe('undefined');
    await page.goto('/product/kastanienhonig/');
    await page.getByRole('button', { name: 'In den Warenkorb', exact: true }).click();
    await page.goto('/en/cart/');
    await expect(page.locator('.kg-cart-count')).toHaveText('1');
    await page.goto('/en/checkout/');
    await expect(page.locator('#email')).toBeVisible();
    const names = (await context.cookies()).map(cookie => cookie.name);
    expect(names.some(name => name.startsWith('sbjs_'))).toBe(false);
    expect(names).toContain('woocommerce_items_in_cart');
    expect([...external]).toEqual([]);
    expect(errors).toEqual([]);
});
