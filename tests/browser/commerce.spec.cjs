const { test, expect } = require('@playwright/test');
const AxeBuilder = require('@axe-core/playwright').default;

test('Real Store API set: canonical components, prices, reload and removal', async ({ page }) => {
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.goto('/product/geschenkbox/');
    const id = Number(await page.locator('[name="add-to-cart"]').getAttribute('value'));
    expect(id).toBeGreaterThan(0);
    const configured = await (await page.request.get(`/wp-json/wc/store/v1/products/${id}`)).json();
    const configuredPrice = configured.prices.price;
    expect(Number(configuredPrice)).toBeGreaterThan(1);
    const add = await page.evaluate(async id => {
        const cart = await fetch('/wp-json/wc/store/v1/cart');
        const nonce = cart.headers.get('Nonce');
        const response = await fetch('/wp-json/wc/store/v1/cart/add-item', {
            method: 'POST', headers: { 'Content-Type': 'application/json', Nonce: nonce },
            body: JSON.stringify({ id, quantity: 2, price: '0.01', cart_item_data: { _kg_parent: 'forged' } })
        });
        return { status: response.status, data: await response.json(), nonce: response.headers.get('Nonce') };
    }, id);
    expect(add.status).toBe(201);
    expect(add.data.items).toHaveLength(3);
    const parts = add.data.items.filter(item => item.extensions.kastaniengold.component);
    expect(parts).toHaveLength(2);
    expect(parts.map(item => item.quantity)).toEqual([2, 2]);
    expect(parts.map(item => item.prices.price)).toEqual(['0', '0']);
    expect(add.data.totals.total_items).toBe(String(Number(configuredPrice) * 2));
    const parent = add.data.items.find(item => !item.extensions.kastaniengold.component);
    expect(parent.prices.price).toBe(configuredPrice);
    await page.goto('/cart/');
    await expect(page.locator('.wc-block-cart-items__row:visible')).toHaveCount(1);
    await expect(page.locator('.wc-block-cart-items__row:visible')).toContainText('Geschenkbox');
    await page.reload();
    await expect(page.locator('.wc-block-cart-items__row:visible')).toHaveCount(1);
    const changed = await page.evaluate(async ({ key, nonce }) => {
        const response = await fetch('/wp-json/wc/store/v1/cart/update-item', {
            method: 'POST', headers: { 'Content-Type': 'application/json', Nonce: nonce }, body: JSON.stringify({ key, quantity: 9 })
        });
        return { status: response.status, data: await response.json(), nonce: response.headers.get('Nonce') };
    }, { key: parts[0].key, nonce: add.nonce });
    expect(changed.status).toBe(200);
    expect(changed.data.items.filter(item => item.extensions.kastaniengold.component).map(item => item.quantity)).toEqual([2, 2]);
    const removed = await page.evaluate(async ({ key, nonce }) => {
        const response = await fetch('/wp-json/wc/store/v1/cart/remove-item', {
            method: 'POST', headers: { 'Content-Type': 'application/json', Nonce: nonce }, body: JSON.stringify({ key })
        });
        return { status: response.status, data: await response.json() };
    }, { key: parent.key, nonce: changed.nonce });
    expect(removed.status).toBe(200);
    expect(removed.data.items).toHaveLength(0);
    expect([null, '0']).toContain(removed.data.totals.total_shipping);
    expect(removed.data.totals.total_price).toBe('0');
    await page.reload();
    await expect(page.locator('.wc-block-cart-items__row:visible')).toHaveCount(0);
    expect(errors).toEqual([]);
});

for (const route of ['/product/kastanienhonig/', '/product/geschenkbox/']) {
    test(`Product information and automated accessibility ${route}`, async ({ page }) => {
        await page.goto(route);
        await expect(page.locator('main')).toContainText('Das bekommst du');
        await expect(page.locator('.kg-draft-note')).toHaveCount(0);
        await expect(page.locator('main')).not.toContainText('lokaler Testbestand');
        await expect(page.locator('.kg-product-contents')).toContainText('/ kg');
        await expect(page.getByRole('button', { name: 'In den Warenkorb', exact: true })).toBeVisible();
        const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa']).analyze();
        expect(results.violations.map(v => ({ id: v.id, nodes: v.nodes.map(n => n.target) }))).toEqual([]);
    });
}
