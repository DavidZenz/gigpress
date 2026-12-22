'use strict';
// A fresh disposable site for each leg of the spreadsheet round trip.
const { chromium } = require('playwright');
const fs = require('node:fs');
const assert = require('node:assert/strict');

// Keep native form controls clear of the fixed WordPress toolbar after navigation.
async function clickControl(control) {
    await control.evaluate(element => element.scrollIntoView({ block: 'center', behavior: 'instant' }));
    await control.click();
}

async function transfer(browser, session, input, output) {
    const data = JSON.parse(fs.readFileSync(session, 'utf8'));
    assert.match(data.url, /^http:\/\/127\.0\.0\.1:\d+$/);
    const context = await browser.newContext({ javaScriptEnabled: false, acceptDownloads: true });
    await context.route('**/*', route =>
        new URL(route.request().url()).origin === data.url ? route.continue() : route.abort());
    const page = await context.newPage();
    await page.goto(data.url + '/wp-login.php');
    await page.locator('#user_login').fill(data.admin_user);
    await page.locator('#user_pass').fill(data.password);
    await clickControl(page.locator('#wp-submit'));
    await page.waitForURL(/wp-admin\//);
    await page.goto(data.url + '/wp-admin/admin.php?page=gigpress-import-export');
    const imports = page.locator('.gp-import-panel');
    const exports = page.locator('.gp-export-panel');
    const a = await imports.boundingBox();
    const b = await exports.boundingBox();
    assert(b.y >= a.y + a.height - 1);
    for (const section of [imports, exports]) {
        const heading = section.locator('details.gp-csv-help > summary');
        const body = section.locator('details.gp-csv-help > :nth-child(2)');
        assert(!await body.isVisible());
        await heading.press('Enter');
        await body.waitFor({ state: 'visible' });
        await heading.press('Space');
        await body.waitFor({ state: 'hidden' });
    }
    const summary = page.locator('#gp-export-summary');
    assert.match(await summary.innerText(), /matching shows: 26\./);
    await page.locator('#gp-import-file').setInputFiles(input);
    await clickControl(page.getByRole('button', { name: 'Validate and preview CSV' }));
    const rows = await page.locator('#gp-import-review li strong').allTextContents();
    assert.equal(rows.length, 2);
    assert(rows.every(row => row.includes('Ready')));
    assert.match(await summary.innerText(), /matching shows: 26\./);
    await clickControl(page.locator('button[value="import-confirm"]'));
    assert.match(await page.locator('.gp-csv-result-counts').innerText(), /^2 imported/);
    assert.match(await summary.innerText(), /matching shows: 28\./);
    await page.locator('#gp-export-artist').selectOption({ label: 'Closeout Band' });
    await page.locator('#gp-export-tour').selectOption({ label: 'Closeout Tour' });
    await clickControl(page.locator('.gp-csv-export-apply'));
    assert.match(await summary.innerText(), /Closeout Band.*Closeout Tour.*matching shows: 2\./);
    const submit = exports.getByRole('button', { name: 'Download CSV', exact: true });
    await submit.waitFor({ state: 'visible' });
    assert.ok(await submit.isEnabled());
    // Trigger the native POST with a keyboard gesture and require a real download.
    await submit.focus();
    const [download] = await Promise.all([page.waitForEvent('download'), page.keyboard.press('Enter')]);
    assert.equal(await download.failure(), null);
    await download.saveAs(output);
}

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH });
    try { await transfer(browser, ...process.argv.slice(2)); }
    finally { await browser.close(); }
})().catch(error => { console.error(error.stack); process.exitCode = 1; });
