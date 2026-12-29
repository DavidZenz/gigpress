'use strict';
// A fresh disposable site for each leg of the spreadsheet round trip.
const { chromium } = require('playwright');
const fs = require('node:fs');
const assert = require('node:assert/strict');

// Native submissions can return to the same URL with the fixed toolbar over a pointer target.
async function submitForm(page, button) {
    await button.waitFor({ state: 'visible' });
    assert.ok(await button.isEnabled());
    const [response] = await Promise.all([
        page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
        button.press('Enter')
    ]);
    assert.equal(response?.status(), 200);
}

async function transfer(browser, session, input, output, mode = 'classic') {
    const zones = mode !== 'classic';
    const count = zones ? 4 : 2;
    const data = JSON.parse(fs.readFileSync(session, 'utf8'));
    assert.match(data.url, /^http:\/\/127\.0\.0\.1:\d+$/);
    const context = await browser.newContext({ javaScriptEnabled: false, acceptDownloads: true });
    await context.route('**/*', route =>
        new URL(route.request().url()).origin === data.url ? route.continue() : route.abort());
    const page = await context.newPage();
    await page.goto(data.url + '/wp-login.php');
    await page.locator('#user_login').fill(data.admin_user);
    await page.locator('#user_pass').fill(data.password);
    await page.locator('#wp-submit').click();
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
    assert.ok(await page.getByRole('radio', { name: 'Import as drafts' }).isChecked());
    await page.getByRole('radio', { name: 'Publish immediately' }).check();
    await page.locator('#gp-import-file').setInputFiles(input);
    await submitForm(page, imports.getByRole('button', { name: 'Validate and preview CSV', exact: true }));
    const rows = await page.locator('#gp-import-review li strong').allTextContents();
    assert.equal(rows.length, mode === 'source' ? 8 : count);
    assert(rows.slice(0, count).every(row => row.includes('Ready')));
    if (zones) {
        const review = await page.locator('#gp-import-review').innerText();
        for (const text of ['America/New_York', 'Europe/London', 'WordPress site time', '2027-03-15 00:00:17 UTC', 'Time not specified']) {
            assert.ok(review.includes(text), text);
        }
    }
    if (mode === 'source') {
        assert.match(rows[4], /Row 6 · Invalid/);
        assert.match(rows[5], /Row 7 · Conflict/);
        assert.match(rows[6], /Row 8 · Invalid/);
        assert.match(rows[7], /Row 9 · Ready/);
        await page.getByLabel('Select row 9', { exact: true }).press('Space');
    }
    assert.match(await summary.innerText(), /matching shows: 26\./);
    await submitForm(page, imports.getByRole('button', { name: 'Import and publish selected rows', exact: true }));
    assert.ok((await page.locator('.gp-csv-result-counts').innerText()).startsWith(count + ' imported'));
    if (mode === 'source') assert.match(await page.locator('#gp-import-result').innerText(), /3 skipped during review · 1 ready row left unselected/);
    assert.ok((await summary.innerText()).includes('matching shows: ' + (26 + count) + '.'));
    await page.locator('#gp-export-artist').selectOption({ label: 'Closeout Band' });
    await page.locator('#gp-export-tour').selectOption({ label: 'Closeout Tour' });
    await submitForm(page, exports.getByRole('button', { name: 'Apply filters', exact: true }));
    assert.match(await summary.innerText(), /Closeout Band.*Closeout Tour/);
    assert.ok((await summary.innerText()).includes('matching shows: ' + count + '.'));
    if (zones) {
        assert.match(await exports.locator('#gp-export-warning').innerText(), /named timezones from 3 shows/);
        await submitForm(page, exports.getByRole('button', { name: 'Download CSV', exact: true }));
        assert.match(page.url(), /export_notice=timezone/);
        assert.match(await exports.getByRole('alert').innerText(), /Review the current selection/);
        assert.ok((await summary.innerText()).includes('matching shows: 4.'));
    }
    const submit = exports.getByRole('button', { name: zones ? 'Download CSV with timezones' : 'Download CSV', exact: true });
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
