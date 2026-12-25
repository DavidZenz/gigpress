'use strict';
// A synthetic editor on the private, disposable run.sh browser fixture.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');
const session = JSON.parse(fs.readFileSync(process.argv[2], 'utf8'));
assert.equal(session.schema, 'gigpress-browser-session/v1');
assert.match(session.url, /^http:\/\/127\.0\.0\.1:\d+$/);
const builder = session.url + '/wp-admin/admin.php?page=gigpress-listing-builder';
const shortcode = '#gp-listing-shortcode';
const errors = [];

async function login(browser, js, user = 'browser-editor') {
    const page = await browser.newPage({ javaScriptEnabled: js, viewport: { width: 1440, height: 980 } });
    page.setDefaultTimeout(12000);
    page.on('pageerror', err => errors.push(err.message));
    await page.goto(session.url + '/wp-login.php');
    if (js) await page.locator('#user_login:focus').waitFor();
    await page.fill('#user_login', user);
    await page.fill('#user_pass', session.password);
    assert.ok(await page.locator('#loginform:valid').isVisible());
    await Promise.all([page.waitForURL(/wp-admin/), page.click('#wp-submit')]);
    return page;
}

async function layout(page, width, name) {
    await page.setViewportSize({ width, height: 950 });
    const panel = page.locator('#gp-listing-builder');
    assert.ok(await panel.evaluate(el => el.scrollWidth <= el.clientWidth + 1 &&
        el.getBoundingClientRect().right <= innerWidth && [...el.querySelectorAll('input, button, select, textarea')]
            .every(child => child.getBoundingClientRect().right <= el.getBoundingClientRect().right + 1)),
    'Builder overflows at ' + width);
    if (process.argv[3]) await page.screenshot({ fullPage: true, path: path.join(process.argv[3], 'builder-' + name + '.png') });
}

async function submit(page, selector) {
    await Promise.all([page.waitForNavigation(), page.locator(selector).press('Enter')]);
    await page.locator('#gp-listing-builder').waitFor();
}

async function native(browser) {
    const page = await login(browser, false);
    assert.equal((await page.goto(builder)).status(), 200);
    const menu = page.locator('#toplevel_page_gigpress-gigpress .wp-submenu');
    const names = await menu.locator('a').allTextContents();
    assert.ok(names.includes('Shows') && names[names.indexOf('Shows') + 1] === 'Listing Builder', JSON.stringify(names));
    assert.ok(!names.includes('Settings'));
    assert.equal(await page.inputValue(shortcode), '[gigpress_shows]');
    assert.equal(await page.locator('#gp-listing-sample li').count(), 5);
    await page.getByRole('checkbox', { name: 'Browser Band' }).press('Space');
    await page.fill('#gp-listing-artist-search', 'order 72');
    await submit(page, '.gp-listing-find');
    assert.ok(await page.getByRole('checkbox', { name: 'Browser Band' }).isChecked());
    assert.equal(await page.locator('#gp-listing-artist label:visible').count(), 2);
    await page.getByRole('checkbox', { name: 'Browser order 72' }).press('Space');
    await page.selectOption('#gp-listing-group_artists', 'no');
    await page.selectOption('#gp-listing-show_menu', 'yearly');
    await page.fill('#gp-listing-limit', '2');
    await submit(page, '#gp-listing-update');
    assert.match(await page.textContent('#gp-listing-summary'), /26 matching shows · 2 displayed/);
    const code = await page.inputValue(shortcode);
    assert.match(code, /^\[gigpress_shows artist="1,3" group_artists="no" show_menu="yearly" limit="2"\]$/);
    assert.ok(await page.isHidden('#gp-listing-copy'));
    await page.locator(shortcode).selectText();
    assert.ok(await page.locator(shortcode).evaluate(el => el.readOnly && el.selectionEnd - el.selectionStart === el.value.length));
    await layout(page, 320, 'native');
    await page.fill('#gp-listing-limit', '0');
    await submit(page, '#gp-listing-update');
    assert.ok(await page.isHidden('#gp-listing-output'));
    assert.equal(await page.inputValue(shortcode), '');
    await page.fill('#gp-listing-limit', '3');
    await submit(page, '#gp-listing-retry');
    assert.match(await page.inputValue(shortcode), /limit="3"/);
    await page.close();

    const denied = await login(browser, false, session.subscriber_user);
    assert.equal((await denied.goto(builder)).status(), 403);
    assert.equal(await denied.locator('#gp-listing-form').count(), 0);
    await denied.close();
}

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH });
    try {
        await native(browser);
        assert.deepEqual(errors, []);
        console.log('PASS: listing builder native form, editor access and manual copy');
    } finally {
        await browser.close();
    }
})().catch(err => { console.error(err); process.exitCode = 1; });
