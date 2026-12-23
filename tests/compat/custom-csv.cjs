'use strict';
// A separate disposable site must produce the same export as the original 23-column fixture.
const { chromium } = require('playwright');
const fs = require('node:fs');
const assert = require('node:assert/strict');

const [session, output, images] = process.argv.slice(2);
const data = JSON.parse(fs.readFileSync(session, 'utf8'));
assert.match(data.url, /^http:\/\/127\.0\.0\.1:\d+$/);

async function submit(page, selector) {
    const button = page.locator(selector);
    await button.focus();
    await Promise.all([page.waitForNavigation({ waitUntil: 'domcontentloaded' }), button.press('Enter')]);
}
async function upload(page, text) {
    await page.locator('#gp-import-file').setInputFiles({
        name: 'promoter.csv', mimeType: 'text/csv', buffer: Buffer.from(text)
    });
    await submit(page, 'button[name="custom_csv"]');
}
async function view(page, name, width) {
    await page.setViewportSize({ width, height: 900 });
    const panel = page.locator('.gp-import-panel');
    const size = await panel.evaluate(el => [el.scrollWidth, el.clientWidth]);
    assert.ok(size[0] <= size[1] + 1, name + ' overflow ' + size);
    if (images) await panel.screenshot({path: images + '/' + name + '.png'});
}
async function test(browser, enabled) {
    const context = await browser.newContext({ javaScriptEnabled: enabled, acceptDownloads: true });
    await context.route('**/*', route =>
        new URL(route.request().url()).origin === data.url ? route.continue() : route.abort());
    const page = await context.newPage();
    page.setDefaultTimeout(45000);
    await page.goto(data.url + '/wp-login.php');
    await page.locator('#user_login').fill(data.admin_user);
    await page.locator('#user_pass').fill(data.password);
    await Promise.all([
        page.waitForURL(url => url.origin === data.url && url.pathname.startsWith('/wp-admin/'),
            { waitUntil: 'domcontentloaded' }),
        page.click('#wp-submit')
    ]);
    await page.goto(data.url + '/wp-admin/admin.php?page=gigpress-import-export');
    const count = page.locator('#gp-export-summary');
    assert.match(await count.innerText(), /matching shows: 26\./);
    const step = page.locator('#gp-import-review');
    const select = (i, label) => page.locator('#gp-map-' + i).selectOption(label);
    const action = name => submit(page, 'button[value="import-' + name + '"]');
    if (enabled) {
        const tab = ['Band\tArtist\tShow Date\tLocation\tTown\tCountry\tNotes\tTime'];
        for (let i = 1; i <= 26; i++) tab.push('Example\tInternal\t' + String(i).padStart(2, '0') +
            '.04.2032\tHall\tZürich\tCH\t"Two, parts;\nquoted ""text"""\t');
        await upload(page, tab.join('\n'));
        await page.waitForFunction(() => document.activeElement.id === 'gp-import-review');
        assert.equal(await page.locator('#gp-separator').inputValue(), 'tab');
        assert.equal(await page.locator('.gp-csv-samples tbody tr').count(), 5);
        assert.equal(await page.locator('#gp-map-0').inputValue(), '');
        await select(0, 'Artist');
        await select(1, 'Artist');
        await page.locator('#gp-date-format').selectOption('DD.MM.YYYY');
        await action('map');
        assert.match(await step.innerText(), /Both columns 1 and 2 map to Artist/);
        await select(1, '-');
        await action('map');
        assert.match(await step.innerText(), /26 ready · 0 skipped/);
        assert.match(await step.innerText(), /Unspecified/);
        assert.equal(await page.locator('.gp-csv-row').count(), 25);
        await submit(page, 'button[name="review_page"][value="2"]');
        assert.match(await step.innerText(), /Row 27 · Ready/);
        await action('cancel');
        assert.match(await count.innerText(), /matching shows: 26\./);
        assert.match(await page.locator('#gp-import-result').innerText(), /cancelled/);
        // Correcting an empty review by changing the date format without another upload.
        await upload(page, 'Venue,Artist,City,Country,Date\nHall,Test Band,Vienna,AT,2026-03-01');
        assert.equal(await page.locator('#gp-separator').inputValue(), 'comma');
        await page.locator('#gp-date-format').selectOption('DD/MM/YYYY');
        await action('map');
        assert.match(await step.innerText(), /0 ready · 1 skipped/);
        assert.equal(await page.locator('button[value="import-confirm"]').count(), 0);
        await action('back');
        await page.locator('#gp-date-format').selectOption('YYYY-MM-DD');
        await action('map');
        assert.match(await step.innerText(), /1 ready · 0 skipped/);
        await action('cancel');
        assert.match(await count.innerText(), /matching shows: 26\./);
        await context.close();
        return;
    }
    const header = 'Band;Venue;Show Date;Town;Country;Booking Ref;Show Time;Postal code;Venue phone;Ticket phone;Tour;Status;End date;Notes';
    const base = 'Closeout Band;Closeout Hall;06/05/2032;Vienna;AT;private;19:30;00100;+00012;+43-1-555-0100;Closeout Tour;active;;=2+2';
    const other = 'Closeout Band;Closeout Hall;07/05/2032;Vienna;AT;private;00:00;00100;+00012;+43-1-555-0100;Closeout Tour;cancelled;09/05/2032;"Zażółć 東京 🎟, ""quoted"""';
    await upload(page, [header, base, other, base.replace('06/05/2032', '31/02/2032'), base, 'short;row'].join('\r\n'));
    assert.equal(await page.locator('#gp-separator').inputValue(), 'semicolon');
    await page.locator('#gp-separator').selectOption('tab');
    await action('separator');
    assert.equal(await page.locator('#gp-map-0').count(), 0);
    await page.locator('#gp-separator').selectOption('semicolon');
    await action('separator');
    assert.equal(await page.locator('#gp-map-5').inputValue(), '-');
    await view(page, 'mapping', 1280);
    await view(page, 'mapping-mobile', 320);
    await page.locator('#gp-date-format').selectOption('MM/DD/YYYY');
    await action('map');
    assert.match(await step.innerText(), /2032-06-05/);
    await action('back');
    assert.equal(await page.locator('#gp-date-format').inputValue(), 'MM/DD/YYYY');
    assert.equal(await page.locator('#gp-map-0').inputValue(), 'Artist');
    await page.locator('#gp-date-format').selectOption('DD/MM/YYYY');
    await action('map');
    assert.match(await count.innerText(), /matching shows: 26\./);
    const summary = await step.innerText();
    for (const text of ['2 ready · 3 skipped', '06/05/2032', '2032-05-06', '19:30:00',
                        'Row 4 · Rejected', 'Row 5 · Duplicate', 'Row 6 · Rejected']) assert.ok(summary.includes(text), text);
    await page.locator('.gp-csv-row summary').nth(1).press('Enter');
    assert.match(await step.innerText(), /00:00:00/);
    await page.locator('.gp-csv-row summary').nth(2).press('Space');
    assert.match(await step.innerText(), /real calendar date/);
    await view(page, 'review-mobile', 320);
    await view(page, 'review', 1280);
    const confirm = page.locator('input[name="confirm_dates"]');
    assert.equal(await confirm.isChecked(), false);
    await confirm.press('Space');
    await action('confirm');
    assert.match(await page.locator('.gp-csv-result-counts').innerText(), /^2 imported/);
    assert.match(await count.innerText(), /matching shows: 28\./);
    await page.locator('#gp-export-artist').selectOption({ label: 'Closeout Band' });
    await page.locator('#gp-export-tour').selectOption({ label: 'Closeout Tour' });
    await submit(page, '.gp-csv-export-apply');
    const [download] = await Promise.all([page.waitForEvent('download'),
        page.locator('.gp-export-panel').getByRole('button', { name: 'Download CSV', exact: true }).press('Enter')]);
    assert.equal(await download.failure(), null);
    await download.saveAs(output);
    await context.close();
}

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH });
    try {
        await test(browser, true);
        await test(browser, false);
        console.log('PASS custom CSV browser ' + browser.version());
    } finally { await browser.close(); }
})().catch(error => { console.error(error.stack); process.exitCode = 1; });
