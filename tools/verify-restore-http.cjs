// No order submission and no emails: only the restored anonymous storefront.
const { chromium } = require('@playwright/test');
(async () => {
    const browser = await chromium.launch();
    try {
        const page = await browser.newPage({ viewport: { width: 390, height: 844 } });
        const checked = [];
        for (const route of ['/', '/geschichte/', '/kastanien/', '/product/geschenkbox/', '/cart/', '/checkout/', '/en/', '/en/geschichte/', '/en/product/geschenkbox/']) {
            const response = await page.goto(`http://localhost:8091${route}`);
            if (response.status() !== 200 || new URL(page.url()).port !== '8091') throw new Error(`Restored route failed: ${route}`);
            for (const image of await page.locator('main img').all()) {
                if (!await image.isVisible()) continue;
                await image.scrollIntoViewIfNeeded();
                await image.evaluate(element => element.decode());
                if (new URL(await image.getAttribute('src'), page.url()).port !== '8091') throw new Error(`Image still points to source: ${route}`);
            }
            if (await page.locator('main').count() !== 1) throw new Error(`Missing restored main: ${route}`);
            if (route.startsWith('/en/')) {
                if (await page.locator('html').getAttribute('lang') !== 'en-US') throw new Error(`Restored language failed: ${route}`);
                if (/Verpackungsentwurf|Bienenwabe|Symbolbild|produkt/i.test((await page.locator('main img').evaluateAll(es => es.map(e => e.alt))).join(' '))) throw new Error(`Restored image labels not translated: ${route}`);
            }
            if (route === '/en/') {
                const gift = page.locator('#fragen details').nth(1);
                await gift.locator('summary').click();
                if (!(await gift.innerText()).includes('Use same address for billing')) throw new Error('Restored English FAQ missing.');
                if (!(await gift.locator('a').getAttribute('href')).startsWith('http://localhost:8091/en/')) throw new Error('Restored FAQ link points to old origin.');
            }
            checked.push(route);
        }
        console.log(JSON.stringify({ origin: 'http://localhost:8091', checked }, null, 2));
    } finally { await browser.close(); }
})().catch(error => { console.error(error.message); process.exitCode = 1; });
