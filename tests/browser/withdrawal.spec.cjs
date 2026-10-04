const { test, expect } = require('@playwright/test');
const { execFileSync } = require('node:child_process');
const { randomBytes } = require('node:crypto');
function fixture(action, reference) {
    return JSON.parse(execFileSync('docker', ['compose', 'run', '--rm', '-T', 'cli', 'eval-file', '/project/tools/withdrawal-test-fixture.php', action, reference], { encoding: 'utf8' }).trim());
}
test('Guest withdrawal: nonce, actual HTTP submission, private receipt and local mail', async ({ page, request }) => {
    test.setTimeout(90000);
    const reference = 'KG-HTTP-' + randomBytes(10).toString('hex');
    try {
        const invalid = await request.post('/wp-admin/admin-post.php', { form: { action: 'kastaniengold_withdrawal', kg_withdrawal_nonce: 'invalid', name: 'HTTP Prüfname', email: 'http-withdrawal@example.invalid', order_number: reference, message: 'Teilwiderruf: ein Glas.' } });
        expect(invalid.url()).toContain('ruecktritt=fehler');
        expect(fixture('inspect', reference)).toEqual([]);
        await page.goto('/widerruf/');
        await page.getByLabel('Vor- und Nachname').fill('HTTP Prüfname');
        await page.getByLabel('Bestellnummer', { exact: true }).fill(reference);
        await page.getByLabel('E-Mail-Adresse für die Eingangsbestätigung').fill('http-withdrawal@example.invalid');
        await page.getByLabel('Deine Erklärung').fill('Teilwiderruf: ein Glas. 🌰');
        await page.getByRole('button', { name: 'Widerruf bestätigen', exact: true }).click();
        await expect(page).toHaveURL(/ruecktritt=erhalten/);
        await expect(page.locator('.kg-booking-success')).toContainText('Rücktrittserklärung ist eingelangt');
        const records = fixture('inspect', reference);
        expect(records).toHaveLength(1);
        expect(records[0].status).toBe('private');
        expect(records[0].mail).toBe('sent');
        expect(records[0].copy).toContain('Teilwiderruf: ein Glas. 🌰');
        const mail = await request.get('http://localhost:8025/api/v1/search', { params: { query: reference } });
        expect(mail.ok()).toBeTruthy();
        expect((await mail.json()).messages.length).toBeGreaterThanOrEqual(2);
    } finally { fixture('delete', reference); }
});
