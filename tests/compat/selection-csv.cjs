'use strict';
// Deliberately separate from the small transfer fixture. This test inserts 5,002 shows.
const { chromium } = require('playwright');
const fs = require('node:fs');
const assert = require('node:assert/strict');

async function run(browser, session) {
    const data = JSON.parse(fs.readFileSync(session, 'utf8'));
    assert.match(data.url, /^http:\/\/127\.0\.0\.1:\d+$/);
    const context = await browser.newContext({ javaScriptEnabled: false });
    await context.route('**/*', route =>
        new URL(route.request().url()).origin === data.url ? route.continue() : route.abort());
    const page = await context.newPage();
    page.setDefaultTimeout(180000);
    await page.goto(data.url + '/wp-login.php');
    await page.fill('#user_login', data.admin_user);
    await page.fill('#user_pass', data.password);
    await Promise.all([page.waitForURL(/wp-admin\//), page.click('#wp-submit')]);
    await page.goto(data.url + '/wp-admin/admin.php?page=gigpress-import-export');
    async function submit(selector) {
        const response = await Promise.all([page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
            page.locator(selector).press('Enter')]);
        assert.equal(response[0].status(), 200);
        assert.equal(await page.locator('body').getByText(/Fatal error|exhausted|critical error/i).count(), 0);
    }
    const act = name => submit('button[value="import-' + name + '"]');
    const total = async expected => {
        assert.equal(await page.locator('.gp-csv-total').textContent({timeout: 5000}), String(expected));
        assert.equal(await page.locator('.gp-csv-choice').count(), 25);
    };
    const check = row => page.locator('input[name="selected[]"][value="' + row + '"]');
    async function review(artist) {
        const lines = ['Artist,Date,Time,Venue,City,Country'];
        for (let i = 0; i < 5000; i++) {
            const time = new Date(i * 1000).toISOString().slice(11, 19);
            lines.push([artist, '2037-01-03', time, 'Capacity Hall', 'Graz', 'AT'].join(','));
        }
        assert.ok(await page.getByRole('radio', { name: 'Import as drafts' }).isChecked());
        const publish = page.getByRole('radio', { name: 'Publish immediately' });
        await publish.press('Space');
        assert.ok(await publish.isChecked());
        await page.locator('#gp-import-file').setInputFiles({
            name: 'large.csv', mimeType: 'text/csv', buffer: Buffer.from(lines.join('\n'))
        });
        await submit('button[name="custom_csv"]');
        await page.locator('#gp-date-format').selectOption('YYYY-MM-DD');
        await act('map');
        await total(5000);
    }
    const counts = page.locator('#gp-export-summary');
    assert.match(await counts.innerText(), /matching shows: 26\./);
    await review('Sparse Band');
    await act('none');
    await total(0);
    await act('confirm');
    assert.match(await page.locator('#gp-import-review').innerText(), /No rows selected/);
    assert.match(await counts.innerText(), /matching shows: 26\./);
    console.log('PASS 5,000 ready, zero selected, no changes');
    await check(2).press('Space');
    await act('next');
    await total(1);
    await check(27).press('Space');
    await act('previous');
    await total(2);
    assert.ok(await check(2).isChecked());
    await act('confirm');
    assert.match(await page.locator('.gp-csv-result-counts').innerText(), /^2 imported/);
    assert.match(await counts.innerText(), /matching shows: 28\./);
    console.log('PASS sparse selection on two pages');
    await review('All Band');
    await act('none');
    await act('all');
    await total(5000);
    await act('confirm');
    assert.match(await page.locator('.gp-csv-result-counts').innerText(), /^5000 imported/);
    assert.match(await counts.innerText(), /matching shows: 5028\./);
    console.log('PASS 5,000 selected and imported with JavaScript disabled');
    await context.close();
}

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH });
    try { await run(browser, process.argv[2]); }
    finally { await browser.close(); }
})().catch(error => { console.error(error.stack); process.exitCode = 1; });
