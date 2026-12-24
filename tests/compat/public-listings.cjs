'use strict';
// Anonymous visitor on the disposable default browser fixture.
const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const session = JSON.parse(fs.readFileSync(process.argv[2], 'utf8'));
assert.equal(session.schema, 'gigpress-browser-session/v1');
assert.match(session.url, /^http:\/\/127\.0\.0\.1:\d+$/);

async function visit(browser, width, javaScriptEnabled) {
    const page = await browser.newPage({ javaScriptEnabled, viewport: { width, height: 900 } });
    page.setDefaultTimeout(12000);
    const errors = [];
    page.on('pageerror', err => errors.push(err.message));
    await page.goto(session.url + '/?pagename=gigpress-show-listing');
    const menu = page.getByRole('combobox', { name: 'Select Month' });
    const button = page.getByRole('button', { name: 'Show dates' });
    const rows = page.locator('tr.gigpress-row');
    const link = page.getByRole('link', { name: 'All dates for this selection' });
    await menu.waitFor();
    assert.deepEqual(await menu.locator('option').allTextContents(), ['All dates', 'May 2032 (26)']);
    assert.equal(await rows.count(), 2);
    assert.equal(await rows.locator('.gigpress-artist').count(), 2);
    const url = new URL(await link.getAttribute('href'));
    assert.equal(url.origin, session.url);
    assert.deepEqual([...url.searchParams], [['feed', 'gigpress-ical-filtered'], ['artist', '1,3'], ['tour', '1'], ['venue', '1']]);
    const feed = await page.request.get(url.href);
    assert.equal(feed.status(), 200);
    assert.equal((await feed.text()).match(/^BEGIN:VEVENT/gm)?.length, 26);
    assert(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth), 'listing overflows at ' + width);
    if (process.argv[3]) await page.screenshot({ path: path.join(process.argv[3], 'listing-' + width + '.png'), fullPage: true });

    // Match the visible initial exactly. Native Home/End handling differs on macOS and Linux.
    for (const [key, period, count] of [['M', '2032-05', 26], ['A', '', 2]]) {
        await menu.focus();
        await page.keyboard.press(key);
        assert.equal(await menu.inputValue(), period);
        await page.keyboard.press('Tab');
        assert(await button.evaluate(el => el === document.activeElement));
        await Promise.all([page.waitForNavigation(), page.keyboard.press('Enter')]);
        assert.equal(new URL(page.url()).searchParams.get('gigpress_date'), period);
        assert.equal(await menu.inputValue(), period);
        assert.equal(await rows.count(), count);
        assert.equal(await link.getAttribute('href'), url.href);
    }
    assert.deepEqual(errors, []);
    await page.close();
}

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || undefined });
    try {
        await visit(browser, 1280, true);
        await visit(browser, 320, false);
        console.log('PASS: public listing counts, keyboard navigation, reset and selection calendar');
    } finally {
        await browser.close();
    }
})().catch(err => { console.error(err); process.exitCode = 1; });
