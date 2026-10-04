const { test, expect } = require('@playwright/test');
const fs = require('fs');

test('Post package capacities are editable in native WooCommerce settings', async ({ page }) => {
    const password = fs.readFileSync('.env', 'utf8').match(/^ADMIN_PASSWORD=(.+)$/m)[1].trim();
    await page.goto('/wp-login.php');
    await page.locator('#user_login').fill('kastaniengold-local');
    await page.locator('#user_pass').fill(password);
    await page.locator('#wp-submit').click();
    await expect(page).toHaveURL(/wp-admin/);
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.goto('/wp-admin/admin.php?page=wc-settings&tab=shipping');
    const baseline = [...errors];
    errors.length = 0;
    await page.goto('/wp-admin/admin.php?page=wc-settings&tab=shipping&section=kastaniengold_post');
    for (const label of ['Glasplätze PM 45', 'Glasplätze PM 70', 'Glasplätze PM 120', 'Glasplätze je Geschenkbox', 'Bruttogewicht je Glasplatz (kg)', 'Karton und Polsterung je Paket (kg)']) {
        await expect(page.getByLabel(label, { exact: true })).toBeVisible();
        await expect(page.getByLabel(label, { exact: true })).toBeEditable();
    }
    await expect(page.getByRole('button', { name: 'Änderungen speichern', exact: true })).toBeVisible();
    // Compare with the native settings page, including any pre-existing admin errors.
    expect(errors.filter(error => !baseline.includes(error))).toEqual([]);
});
