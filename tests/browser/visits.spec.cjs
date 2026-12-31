const { test, expect } = require('@playwright/test');

const route = '/wp-json/maronibiene/v1/visit';
const isVisit = r => new URL(r.url()).pathname.endsWith(route);
const visitCookies = async context => (await context.cookies()).filter(c => c.name === 'mb_visit');

test('Consent, campaign attribution and withdrawal work across languages without form data', async ({ page, context }) => {
    const sent = [];
    page.on('request', request => {
        if (isVisit(request)) sent.push(request.postDataJSON());
    });
    await page.goto('/?utm_source=instagram&utm_campaign=winter&utm_medium=social');
    await expect(page.locator('.mb-consent')).toBeVisible();
    await expect(page.locator('.mb-consent')).toHaveCSS('background-color', 'rgb(253, 250, 243)');
    expect(await visitCookies(context)).toHaveLength(0);
    await page.getByRole('button', { name: 'Ablehnen', exact: true }).click();
    await page.goto('/en/product/geschenkbox/?utm_source=instagram&utm_campaign=winter&utm_medium=social&utm_content=story&utm_term=PRIVATE');
    await expect(page.locator('.mb-consent')).toBeHidden();
    expect(sent).toEqual([]);
    expect(await visitCookies(context)).toHaveLength(0);

    await page.getByRole('button', { name: 'Cookie settings' }).click();
    const accepted = page.waitForResponse(isVisit);
    await page.getByRole('button', { name: 'Allow', exact: true }).click();
    expect((await accepted).status()).toBe(204);
    expect(sent[0]).toMatchObject({ kind: 'product', source: 'instagram', campaign: 'winter', medium: 'social', creative: 'story', lang: 'en' });
    expect(await visitCookies(context)).toHaveLength(1);
    await page.locator('[data-kg-gift="product"] input[type="checkbox"]').check();
    await page.locator('[data-kg-gift="product"] textarea').fill('PRIVATE');
    await page.goto('/datenschutz/');
    await expect(page.locator('#shop-statistik')).toContainText('30 Tage');
    const withdrawing = page.waitForResponse(r => isVisit(r) && r.request().postDataJSON().kind === 'withdraw');
    await page.getByRole('button', { name: 'Statistik widerrufen' }).click();
    expect((await withdrawing).status()).toBe(204);
    expect(await visitCookies(context)).toHaveLength(0);
    const count = sent.length;
    await page.goto('/kastanien/');
    expect(sent).toHaveLength(count);
    expect(JSON.stringify(sent)).not.toContain('PRIVATE');
});

test('Guest analytics rejects cross-site requests, missing consent and browser-reported sales', async ({ request, baseURL }) => {
    const origin = new URL(baseURL).origin;
    const cookie = 'mb_stats=yes-v1; mb_visit=' + 'f'.repeat(32);
    for (const [site, cookies, kind] of [
        ['https://unrelated.invalid', cookie, 'home'], [origin, '', 'home'],
        [origin, cookie, 'paid'], [origin, cookie, 'ordered'], [origin, cookie, 'sold'], [origin, cookie, 'booked']
    ]) {
        const response = await request.post(route, { headers: { Origin: site, Cookie: cookies }, data: { kind } });
        expect([401, 403]).toContain(response.status());
    }
    const report = await request.post('/wp-admin/admin-ajax.php', { form: { action: 'mb_visits' } });
    expect(report.ok()).toBe(false);
});
