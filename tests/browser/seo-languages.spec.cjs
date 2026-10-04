const { test, expect } = require('@playwright/test');

const routes = [
    ['/', 'Honey from southern Styria'],
    ['/geschichte/', 'About Kastaniengold: bees and sweet chestnuts'],
    ['/kastanien/', 'Collect your own chestnuts in Altenbach'],
    ['/product/kastanienhonig/', 'Chestnut honey'],
    ['/product/bluetenhonig/', 'Blossom honey'],
    ['/product/honigduo/', 'Honey duo'],
    ['/product/geschenkbox/', 'Gift box'],
    ['/impressum/', 'Legal notice'],
    ['/datenschutz/', 'Privacy'],
    ['/widerruf/', 'Withdrawal and cancellation'],
    ['/versand-zahlung/', 'Shipping and payment'],
    ['/cart/', 'Your cart'],
];

test('English browser and social metadata use translated native SEO fields and matching language URLs', async ({ page }) => {
    test.setTimeout(90000);
    for (const [path, title] of routes) {
        await page.goto('/en' + path);
        await expect(page).toHaveTitle(title + ' - Kastaniengold');
        await expect(page.locator('meta[property="og:title"]')).toHaveAttribute('content', title);
        await expect(page.locator('meta[name="twitter:title"]')).toHaveAttribute('content', title);
        for (const selector of ['meta[name="description"]', 'meta[property="og:description"]', 'meta[name="twitter:description"]']) {
            const description = await page.locator(selector).getAttribute('content');
            expect(description.length, path).toBeGreaterThan(30);
            expect(description, path).not.toMatch(/Südsteiermark|Edelkastanien|Grußkarte|Versandkosten|Bestellung|Veröffentlichung|Zahlungsarten|2027/);
        }
        await expect(page.locator('link[rel="canonical"]')).toHaveAttribute('href', 'http://localhost:8080/en' + path);
        await expect(page.locator('link[hreflang="en-US"]')).toHaveAttribute('href', 'http://localhost:8080/en' + path);
        await expect(page.locator('link[hreflang="de-AT"]')).toHaveAttribute('href', 'http://localhost:8080' + path);
        const schemas = await page.locator('script[type="application/ld+json"]').allTextContents();
        const websites = schemas.flatMap(text => JSON.parse(text)['@graph'] || []).filter(node => node['@type'] === 'WebSite');
        expect(websites, path).toHaveLength(1);
        expect(websites[0].description).toBe('Honey and sweet chestnuts from southern Styria');
        // This remains a local, non-indexable shop, not a public SEO launch.
        await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', /noindex/);
    }
    await page.goto('/');
    await expect(page).toHaveTitle('Honig aus der Südsteiermark - Kastaniengold');
    await page.goto('/geschichte/');
    await expect(page).toHaveTitle('Über Kastaniengold: Bienen und Edelkastanien - Kastaniengold');
});

test('Native product JSON-LD translates descriptions without changing prices, availability or German source text', async ({ page }) => {
    test.setTimeout(90000);
    for (const path of routes.map(route => route[0]).filter(path => path.startsWith('/product/'))) {
        const read = async prefix => {
            await page.goto(prefix + path);
            const schemas = await page.locator('script[type="application/ld+json"]').allTextContents();
            const products = schemas.flatMap(text => JSON.parse(text)['@graph'] || []).filter(node => node['@type'] === 'Product');
            expect(products, prefix + path).toHaveLength(1);
            const product = products[0];
            return { product, metadata: await page.locator('meta[name="description"]').getAttribute('content') };
        };
        const german = await read('');
        const english = await read('/en');
        expect(english.product.description, path).toBe(english.metadata);
        expect(english.product.description).not.toBe(german.product.description);
        expect(english.product.sku).toBe(german.product.sku);
        const amounts = product => product.offers.map(offer => ({ price: offer.price, currency: offer.priceCurrency, availability: offer.availability, specification: offer.priceSpecification }));
        expect(amounts(english.product)).toEqual(amounts(german.product));
        expect((await read('')).product.description).toBe(german.product.description);
    }
});

test('Filled English checkout has translated metadata without reflecting private greeting-card text', async ({ page }) => {
    const privateText = 'Private greeting 🌰 not for search engines';
    await page.goto('/en/product/geschenkbox/');
    await page.getByLabel('Add a greeting card · free draft option').check();
    await page.getByLabel('Your message (optional)').fill(privateText);
    await page.getByRole('button', { name: 'Add to cart', exact: true }).click();
    for (const [path, title] of [['/cart/', 'Your cart'], ['/checkout/', 'Address, payment and review']]) {
        await page.goto('/en' + path);
        await expect(page).toHaveURL('http://localhost:8080/en' + path);
        await expect(page).toHaveTitle(title + ' - Kastaniengold');
        await expect(page.locator('meta[property="og:title"]')).toHaveAttribute('content', title);
        const metadata = await page.locator('head').innerHTML();
        expect(metadata).not.toContain(privateText);
        expect(await page.locator('meta[name="description"]').getAttribute('content')).not.toMatch(/Lieferadresse|Artikel und Mengen|Bestellabschluss/);
    }
    await expect(page.locator('#kg-checkout-message')).toHaveValue(privateText);
});
