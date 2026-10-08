const { test, expect } = require('@playwright/test');

for (const width of [320, 390, 768, 1440]) {
    test(`All FAQ answers explain real shopping steps and remain readable at ${width}px`, async ({ page }) => {
        await page.setViewportSize({ width, height: 1000 });
        for (const prefix of ['', '/en']) {
            await page.goto(`${prefix}/`);
            const items = page.locator('#fragen details');
            await expect(items).toHaveCount(5);
            for (const item of await items.all()) {
                await item.locator('summary').focus();
                await page.keyboard.press('Enter');
                await expect(item).toHaveAttribute('open', '');
                await expect(item.locator('p')).toHaveCount(2);
                for (const paragraph of await item.locator('p').all()) {
                    await expect(paragraph).toBeVisible();
                    expect((await paragraph.innerText()).length).toBeGreaterThan(50);
                }
            }
            const text = await page.locator('#fragen').innerText();
            expect(text).toContain(prefix ? '240 characters' : '240 Zeichen');
            expect(text).toContain(prefix ? 'Use same address for billing' : 'Gleiche Adresse als Rechnungsadresse verwenden');
            expect(text).toContain(prefix ? 'one card per order' : 'eine Karte pro Bestellung');
            expect(text).toContain(prefix ? 'total price including shipping' : 'Gesamtpreis einschließlich Versand');
            expect(text).toContain(prefix ? 'supported EU countries' : 'unterstützten EU-Länder');
            expect(text).not.toContain(prefix ? 'We deliver to Austria and Germany' : 'Wir liefern nach Österreich und Deutschland');
            if (prefix) expect(text).not.toMatch(/Wähle|Füllmenge|Deaktiviere|Gru[ßs]karte|Gift boxpage|our About us/);
            for (const link of await page.locator('#fragen details a').all()) {
                const url = new URL(await link.getAttribute('href'), page.url());
                expect(url.hostname).toBe('localhost');
                if (prefix) expect(url.pathname).toMatch(/^\/en\//);
                expect((await page.request.get(url.href)).status()).toBe(200);
            }
            expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
            await page.locator('#fragen').screenshot({ path: `.local/screens/faq-${prefix ? 'en' : 'de'}-${width}.png` });
        }
        for (const path of ['/product/kastanienhonig/', '/product/bluetenhonig/', '/product/honigduo/', '/product/geschenkbox/']) {
            await page.goto('/en' + path);
            const faq = page.getByRole('region', { name: 'Questions about honey', exact: true });
            await expect(faq).toBeVisible();
            await expect(faq.locator('details')).toHaveCount(2);
            for (const summary of await faq.locator('summary').all()) await summary.click();
            await expect(faq).toContainText('glass and packaging are not part');
            await expect(faq).toContainText('bee colonies we look after ourselves');
        }
    });
}

test('Image descriptions translate across all main pages; removed about sections stay absent', async ({ page }) => {
    for (const path of ['/', '/geschichte/', '/kastanien/', '/product/kastanienhonig/', '/product/bluetenhonig/', '/product/honigduo/', '/product/geschenkbox/']) {
        await page.goto('/en' + path);
        const alts = await page.locator('main img').evaluateAll(es => es.map(e => e.alt));
        expect(alts.length).toBeGreaterThan(0);
        expect(alts.join(' '), path).not.toMatch(/Verpackungsentwurf|Gläser|Honiggläser|Bienenwabe|bei den Bienen|Symbolbild|produkt/i);
        expect(alts.every(alt => alt.trim().length > 0)).toBe(true);
    }
    await page.goto('/geschichte/');
    await expect(page.locator('main')).not.toContainText('UNSERE BIENENSTÄNDE');
    await expect(page.locator('.kg-about-chestnuts')).toHaveCount(0);
    await expect(page.locator('.kg-about-intro')).toContainText('Um beides kümmern wir uns gemeinsam');
    await expect(page.locator('.kg-story-copy')).toContainText('Wesensgemäße');
    await page.locator('main').screenshot({ path: '.local/screens/about-short-de.png' });
});
