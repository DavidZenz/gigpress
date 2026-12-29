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
    assert.ok(await page.getByRole('radio', { name: 'Import as drafts' }).isChecked());
    const publish = page.getByRole('radio', { name: 'Publish immediately' });
    await publish.press('Space');
    assert.ok(await publish.isChecked());
    await page.locator('#gp-import-file').setInputFiles({
        name: 'promoter.csv', mimeType: 'text/csv', buffer: Buffer.from(text)
    });
    await submit(page, 'button[name="custom_csv"]');
    assert.equal(await page.locator('#gp-import-review .gp-import-intent strong').innerText(), 'Publish immediately');
}
async function view(page, name, width) {
    await page.setViewportSize({ width, height: 900 });
    const panel = page.locator('.gp-import-panel');
    const size = await panel.evaluate(el => [el.scrollWidth, el.clientWidth]);
    assert.ok(size[0] <= size[1] + 1, name + ' overflow ' + size);
    if (images) {
        const target = name.startsWith('profiles') ? page.locator('.gp-csv-profiles')
            : name.startsWith('conflict') ? page.locator('.gp-csv-row').nth(1)
            : name.startsWith('review') ? page.locator('.gp-csv-total') : panel.locator('h3').first();
        await target.scrollIntoViewIfNeeded();
        await page.evaluate(() => document.fonts.ready);
        await page.screenshot({ path: images + '/' + name + '.png', animations: 'disabled' });
    }
}
async function correctionReport(page) {
    const [download] = await Promise.all([page.waitForEvent('download'),
        page.getByRole('button', { name: 'Download correction CSV' }).press('Enter')]);
    assert.equal(await download.failure(), null);
    assert.equal(download.suggestedFilename(), 'gigpress-corrections.csv');
    const text = fs.readFileSync(await download.path(), 'utf8');
    assert.match(text, /^"Source row",Outcome,Fields,Reason,"Next step"/);
    assert.deepEqual(text.trimEnd().split('\r\n').slice(1).map(row => row.split(',')[0]), ['4', '5', '6']);
    assert.match(text, /4,Invalid,Date,/);
    assert.match(text, /5,"Duplicate in file"/);
    assert.doesNotMatch(text, /private|Closeout Band|=2\+2|00100/);
    return text;
}

async function test(browser, enabled) {
    const context = await browser.newContext({ javaScriptEnabled: enabled, acceptDownloads: true });
    await context.route('**/*', route =>
        new URL(route.request().url()).origin === data.url ? route.continue() : route.abort());
    const page = await context.newPage();
    page.setDefaultTimeout(45000);
    await page.goto(data.url + '/wp-login.php');
    // WordPress sets focus after a delay when scripts are enabled.
    if (enabled) await page.locator('#user_login:focus').waitFor();
    await page.locator('#user_login').fill(data.admin_user);
    await page.locator('#user_pass').fill(data.password);
    assert.ok(await page.locator('#loginform:valid').isVisible(), 'WordPress login form is incomplete');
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
        const total = page.locator('.gp-csv-total');
        await page.locator('.gp-csv-choice input').first().press('Space');
        assert.equal(await total.innerText(), '25');
        await action('next');
        assert.equal(await total.innerText(), '25');
        assert.match(await step.innerText(), /Row 27 · Ready/);
        await action('previous');
        assert.equal(await page.locator('.gp-csv-choice input').first().isChecked(), false);
        await action('all');
        assert.equal(await total.innerText(), '26');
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
    const profile = name => submit(page, 'button[value="profile-' + name + '"]');
    await page.locator('.gp-csv-profiles summary').press('Enter');
    await page.locator('input[name="profile_name"]').fill('Tour agency');
    await profile('save');
    assert.match(await step.innerText(), /Profile saved/);
    await action('map');
    assert.match(await count.innerText(), /matching shows: 26\./);
    const summary = await step.innerText();
    for (const text of ['2 ready · 3 skipped', '06/05/2032', '2032-05-06', '19:30:00',
                        'Row 4 · Invalid', 'Row 5 · Duplicate in file', 'Row 6 · Invalid']) assert.ok(summary.includes(text), text);
    await page.locator('.gp-csv-row summary').nth(1).press('Enter');
    assert.match(await step.innerText(), /00:00:00/);
    await page.locator('.gp-csv-row summary').nth(2).press('Space');
    assert.match(await step.innerText(), /real calendar date/);
    await view(page, 'review-mobile', 320);
    await view(page, 'review', 1280);
    const report = await correctionReport(page);
    const confirm = page.locator('input[name="confirm_dates"]');
    assert.equal(await confirm.isChecked(), false);
    await confirm.press('Space');
    await action('confirm');
    assert.match(await page.locator('.gp-csv-result-counts').innerText(), /^2 imported/);
    assert.match(await count.innerText(), /matching shows: 28\./);
    assert.equal(await correctionReport(page), report);
    await page.locator('#gp-export-artist').selectOption({ label: 'Closeout Band' });
    await page.locator('#gp-export-tour').selectOption({ label: 'Closeout Tour' });
    await submit(page, '.gp-csv-export-apply');
    const [download] = await Promise.all([page.waitForEvent('download'),
        page.locator('.gp-export-panel').getByRole('button', { name: 'Download CSV', exact: true }).press('Enter')]);
    assert.equal(await download.failure(), null);
    await download.saveAs(output);
    await page.goto(data.url + '/wp-admin/admin.php?page=gigpress-import-export');

    // Reuse a layout, inspect a conflict, then repair a changed header and retry the corrected row.
    const corrected = base.replace('06/05/2032', '08/05/2032');
    await upload(page, [header, base, corrected.replace('00100', '00200')].join('\n'));
    await profile('apply');
    assert.equal(await page.locator('#gp-date-format').inputValue(), 'DD/MM/YYYY');
    await action('map');
    assert.match(await step.innerText(), /Row 2 · Already exists/);
    assert.match(await step.innerText(), /View existing show/);
    await page.locator('.gp-csv-row summary').nth(1).press('Enter');
    assert.match(await step.innerText(), /Row 3 · Conflict/);
    assert.match(await step.innerText(), /Postal code\s+00100\s+00200/);
    await view(page, 'conflict-mobile', 320);
    await action('cancel');
    await upload(page, [header.replace('Band', 'Artist'), base, corrected].join('\n'));
    await profile('apply');
    assert.match(await step.innerText(), /column layout has changed/);
    assert.equal(await page.locator('#gp-date-format').inputValue(), '');
    await page.locator('#gp-date-format').selectOption('DD/MM/YYYY');
    await page.locator('input[name="confirm_layout"]').press('Space');
    await page.locator('.gp-csv-profiles summary').press('Enter');
    await view(page, 'profiles-mobile', 320);
    await profile('update');
    await action('map');
    assert.match(await step.innerText(), /1 ready · 1 skipped/);
    await confirm.press('Space');
    await action('confirm');
    assert.match(await page.locator('.gp-csv-result-counts').innerText(), /^1 imported/);
    assert.match(await count.innerText(), /matching shows: 29\./);
    await page.locator('.gp-csv-profiles summary').press('Enter');
    await page.locator('input[name="profile_name"]').fill('Agency 2');
    await profile('rename');
    assert.equal(await page.locator('input[name="profile_name"]').inputValue(), 'Agency 2');
    await page.locator('input[name="confirm_delete"]').press('Space');
    await profile('delete');
    assert.match(await page.locator('.gp-import-panel').innerText(), /Profile deleted/);
    assert.equal(await page.locator('.gp-csv-profiles').count(), 0);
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
