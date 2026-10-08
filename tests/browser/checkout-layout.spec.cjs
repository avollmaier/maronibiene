const { test, expect } = require('@playwright/test');
const AxeBuilder = require('@axe-core/playwright').default;

for (const width of [320, 390, 768, 1440]) {
    test(`Cart and Checkout with gift at ${width}px`, async ({ page }) => {
        test.setTimeout(60000);
        await page.setViewportSize({ width, height: 1000 });
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.goto('/product/geschenkbox/');
        await page.getByRole('button', { name: 'In den Warenkorb', exact: true }).click();
        for (const route of ['/cart/', '/checkout/']) {
            await page.goto(route);
            await expect(page.locator('main')).toHaveCount(1);
            await expect(page.locator('main')).toContainText('Geschenkbox');
            const gift = route === '/cart/' ? page.locator('[data-kg-gift="cart"]') : page.locator('.kg-checkout-card');
            await expect(gift).toBeVisible();
            await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
            await expect(page.locator('main img')).not.toHaveCount(0);
            const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa']).analyze();
            const violations = results.violations.map(v => ({ id: v.id, nodes: v.nodes.map(n => n.target) }));
            expect(violations).toEqual([]);
            if (route === '/checkout/') {
                await expect(page.locator('#email')).toHaveAttribute('autocomplete', 'email');
                const shipping = page.locator('#shipping-country');
                expect(await shipping.locator('option[value="US"]').evaluate(option => option.disabled && option.hidden)).toBe(true);
                expect(await shipping.locator('option[value="AT"]').evaluate(option => !option.disabled && !option.hidden)).toBe(true);
                await expect(page.locator('.wc-block-checkout__terms a')).toHaveCount(3);
            }
            await page.screenshot({ path: `.local/screens/${route.includes('checkout') ? 'checkout' : 'cart'}-${width}.png`, fullPage: true });
        }
        expect(errors).toEqual([]);
    });
}

for (const started of [false, true]) {
    test(`Initial wallet selection restores regular payment only before express starts: ${started}`, async ({ page }) => {
        await page.goto('/product/kastanienhonig/');
        await page.getByRole('button', { name: 'In den Warenkorb', exact: true }).click();
        await page.goto('/checkout/');
        await expect(page.locator('#email')).toBeVisible();
        await expect.poll(() => page.evaluate(() => wp.data.select('wc/store/payment').paymentMethodsInitialized())).toBe(true);
        // Reproduce a wallet becoming active before a regular method is ready.
        // Native payment state and components are used; no provider is contacted.
        await page.evaluate(started => {
            wc.wcBlocksRegistry.registerPaymentMethod({
                name: 'ppcp-gateway',
                // PayPal's registered name is ready before its HTML label.
                label: wp.element.createElement('span', { dangerouslySetInnerHTML: { __html: '' } }),
                ariaLabel: 'PayPal',
                content: wp.element.createElement('p', null, 'Audit payment description'),
                edit: wp.element.createElement('span', null, 'PayPal'),
                canMakePayment: () => true,
                supports: { features: ['products'] }
            });
            const dispatch = wp.data.dispatch('wc/store/payment');
            dispatch.__internalSetAvailableExpressPaymentMethods({ 'audit-wallet': { name: 'audit-wallet', paymentMethodId: 'audit-wallet' } });
            dispatch.__internalSetActivePaymentMethod('audit-wallet');
            if (started) dispatch.__internalSetExpressPaymentStarted();
            dispatch.__internalSetAvailablePaymentMethods({ 'ppcp-gateway': { name: 'ppcp-gateway' } });
        }, started);
        if (started) {
            await page.waitForTimeout(150);
            expect(await page.evaluate(() => wp.data.select('wc/store/payment').getActivePaymentMethod())).toBe('audit-wallet');
        } else {
            await expect.poll(() => page.evaluate(() => wp.data.select('wc/store/payment').getActivePaymentMethod())).toBe('ppcp-gateway');
            await expect(page.getByRole('radio', { name: 'PayPal', exact: true })).toBeVisible();
            await expect(page.locator('#radio-control-wc-payment-method-options-ppcp-gateway__label')).toContainText('PayPal');
        }
    });
}
