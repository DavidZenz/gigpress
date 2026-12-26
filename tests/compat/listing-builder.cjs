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
    // Native form submissions can outpace WordPress view transitions. Keep every page error actionable.
    const page = await browser.newPage({ javaScriptEnabled: js, reducedMotion: 'reduce', viewport: { width: 1440, height: 980 } });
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
    assert.match(await page.textContent('#gp-listing-summary'), /26 matching shows · 2 displayed · Total limit of 2/);
    const code = await page.inputValue(shortcode);
    assert.match(code, /^\[gigpress_shows artist="1,3" group_artists="no" show_menu="yearly" limit="2"\]$/);
    assert.ok(await page.isHidden('#gp-listing-copy'));
    await page.locator(shortcode).selectText();
    assert.ok(await page.locator(shortcode).evaluate(el => el.readOnly && el.selectionEnd - el.selectionStart === el.value.length));
    const nativeIds = await page.locator('#gp-listing-sample li').evaluateAll(list => list.map(el => el.dataset.showId));
    assert.deepEqual(await publicRows(browser, await publish(page, code), 'Select Year'), nativeIds);
    await layout(page, 320, 'native');
    await page.fill('#gp-listing-limit', '0');
    await submit(page, '#gp-listing-update');
    assert.ok(await page.isHidden('#gp-listing-output'));
    assert.equal(await page.inputValue(shortcode), '');
    await page.fill('#gp-listing-limit', '3');
    await submit(page, '#gp-listing-retry');
    assert.match(await page.inputValue(shortcode), /limit="3"/);
    const key = await page.inputValue('#gp-listing-filter_id');
    assert.match(key, /^shows-[a-f0-9]{12}$/);
    await page.locator('.gp-listing-choices [value=artist]').press('Space');
    await page.locator('.gp-listing-choices [value=date]').press('Space');
    await submit(page, '#gp-listing-update');
    assert.ok((await page.inputValue(shortcode)).includes('visitor_filters="artist,date" filter_id="' + key + '"'));
    const name = 'No script dates ' + Date.now();
    await page.fill('#gp-listing-name', name);
    await page.fill('#gp-listing-limit', '4');
    await preset(page, 'save');
    assert.match(await page.innerText('.gp-listing-results'), /My listing presets/);
    assert.match(await page.innerText('#gp-listing-builder .notice-error'), /Review the updated preview/);
    assert.equal(await page.inputValue('#gp-listing-name'), name);
    await preset(page, 'save');
    const saved = await page.inputValue('#gp-listing-preset');
    assert.ok(saved);
    await page.goto(builder);
    await page.selectOption('#gp-listing-preset', saved);
    await preset(page, 'open');
    assert.match(await page.inputValue(shortcode), /limit="4"/);
    assert.equal(await page.inputValue('#gp-listing-filter_id'), key);
    assert.equal(await page.locator('.gp-listing-choices :checked').count(), 2);
    await page.locator('[name=gp_listing_confirm]').press('Space');
    assert.ok(await page.isChecked('[name=gp_listing_confirm]'));
    await preset(page, 'delete');
    assert.equal(await page.locator('#gp-listing-preset option[value="' + saved + '"]').count(), 0);
    await page.close();

    const denied = await login(browser, false, session.subscriber_user);
    assert.equal((await denied.goto(builder)).status(), 403);
    assert.equal(await denied.locator('#gp-listing-form').count(), 0);
    const forbidden = await denied.request.post(session.url + '/wp-admin/admin-ajax.php', { form: { action: 'gigpress_listing_preview' } });
    assert.equal(forbidden.status(), 403);
    await denied.close();
}

async function ready(page) {
    await page.locator('#gp-listing-output:visible').waitFor();
    assert.ok(await page.isEnabled('#gp-listing-copy'));
    return page.inputValue(shortcode);
}

async function choose(page, kind, query, name) {
    const search = page.locator('#gp-listing-' + kind + '-search');
    await search.fill(query);
    await search.press('Tab');
    const box = page.getByRole('checkbox', { name, exact: true });
    assert.ok(await box.evaluate(el => document.activeElement === el), 'Tab reaches ' + name);
    await page.keyboard.press('Space');
    assert.ok(await box.isChecked());
    return ready(page);
}

async function testRequests(page) {
    // Let an obsolete success finish after a newer response, even if the request was aborted.
    await page.evaluate(() => {
        const original = window.fetch;
        window.fetch = async (url, init) => {
            if (init?.body?.get?.('action') !== 'gigpress_listing_preview') return original(url, init);
            window.fetch = original;
            const response = await original(url, { ...init, signal: undefined });
            return new Promise(resolve => {
                window.finishObsolete = () => resolve(response);
            });
        };
    });
    const limit = page.locator('#gp-listing-limit');
    await limit.fill('4');
    assert.equal(await page.inputValue(shortcode), '');
    assert.ok(await page.isHidden('#gp-listing-output') && await page.isDisabled('#gp-listing-copy'));
    await page.waitForFunction(() => !!window.finishObsolete);
    await limit.fill('3');
    const expected = await ready(page);
    assert.match(expected, /limit="3"/);
    assert.match(await page.textContent('#gp-listing-summary'), /Total limit of 3/);
    await page.evaluate(() => window.finishObsolete());
    await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
    assert.equal(await page.inputValue(shortcode), expected);
    assert.equal(await page.locator('#gp-listing-sample li').count(), 3);

    const failPreview = route => {
        const action = new URLSearchParams(route.request().postData()).get('action');
        if (action !== 'gigpress_listing_preview') return route.continue();
        return route.fulfill({ status: 503, json: { success: false } });
    };
    const endpoint = '**/wp-admin/admin-ajax.php';
    await page.route(endpoint, failPreview);
    await limit.fill('2');
    await page.locator('#gp-listing-retry').waitFor();
    assert.ok(await page.isHidden('#gp-listing-output') && await page.isDisabled('#gp-listing-copy'));
    assert.equal(await page.inputValue(shortcode), '');
    assert.equal(await page.locator('#gp-listing-sample li').count(), 0);
    assert.ok(await page.isDisabled('[name=gp_listing_preset_action][value=save]'));
    await page.unroute(endpoint, failPreview);
    await page.locator('#gp-listing-retry').press('Enter');
    assert.match(await ready(page), /limit="2"/);
}

async function copyCode(page) {
    const field = page.locator(shortcode);
    await page.context().grantPermissions(['clipboard-read', 'clipboard-write'], { origin: session.url });
    await field.focus();
    await page.keyboard.press('Tab');
    const copy = page.locator('#gp-listing-copy');
    assert.ok(await copy.evaluate(el => el === document.activeElement));
    await page.keyboard.press('Enter');
    await page.getByText('Shortcode copied.', { exact: true }).waitFor();
    const text = await page.evaluate(() => navigator.clipboard.readText());
    assert.equal(text, await field.inputValue());
    await page.evaluate(() => {
        Object.defineProperty(navigator, 'clipboard', { configurable: true, value: {
            writeText() { return Promise.reject(new Error('Clipboard unavailable')); }
        } });
    });
    await copy.press('Enter');
    await page.locator('#gp-listing-copied').filter({ hasText: 'manually' }).waitFor();
    assert.ok(await field.evaluate(el => document.activeElement === el && el.selectionStart === 0 && el.selectionEnd === el.value.length));
    return text;
}

// Only the disposable editor publishes on the disposable localhost fixture.
async function publish(page, text) {
    const nonce = await page.request.get(session.url + '/wp-admin/admin-ajax.php?action=rest-nonce');
    const response = await page.request.post(session.url + '/?rest_route=/wp/v2/pages', {
        headers: { 'X-WP-Nonce': await nonce.text() },
        data: { title: 'Preview parity', status: 'publish', content: '<!-- wp:shortcode -->\n' + text + '\n<!-- /wp:shortcode -->' }
    });
    assert.equal(response.status(), 201, 'Disposable editor can publish the copied shortcode');
    const link = (await response.json()).link;
    assert.equal(new URL(link).origin, session.url);
    return link;
}

async function publicRows(browser, link, label = 'Choose a month') {
    const visitor = await browser.newPage({ javaScriptEnabled: false });
    assert.equal((await visitor.goto(link)).status(), 200);
    assert.equal(await visitor.locator('#wpadminbar').count(), 0);
    assert.equal(await visitor.locator('form.gigpress-date-filter label').textContent(), label);
    const rows = await visitor.locator('tr.gigpress-row').evaluateAll(list => list.map(el => el.dataset.showId));
    await visitor.close();
    return rows;
}

async function preset(page, action) {
    await submit(page, '[name=gp_listing_preset_action][value=' + action + ']');
}

async function savedListing(browser, page, code, link, expected) {
    await page.setViewportSize({ width: 1440, height: 980 });
    const name = 'Autumn dates ' + Date.now();
    const selection = page.locator('#gp-listing-preset');
    await page.fill('#gp-listing-name', name);
    await preset(page, 'save');
    const id = await selection.inputValue();
    assert.ok(id);
    assert.equal(await selection.locator('option:checked').textContent(), name);
    await layout(page, 1440, 'saved');
    await layout(page, 320, 'saved-mobile');
    const owner = await login(browser, false, session.admin_user);
    await owner.goto(builder);
    assert.equal(await owner.locator('#gp-listing-preset option[value="' + id + '"]').count(), 0);
    await owner.close();

    await page.goto(builder);
    assert.equal(await ready(page), '[gigpress_shows]');
    await selection.selectOption(id);
    await preset(page, 'open');
    assert.equal(await ready(page), code);
    await page.fill('#gp-listing-limit', '1');
    assert.ok(await page.isDisabled('[name=gp_listing_preset_action][value=update]'));
    assert.match(await ready(page), /limit="1"/);
    await preset(page, 'update');
    await page.fill('#gp-listing-name', 'Club dates');
    await preset(page, 'rename');
    assert.equal(await selection.locator('option:checked').textContent(), 'Club dates');
    await page.goto(builder);
    await selection.selectOption(id);
    await preset(page, 'open');
    assert.equal(await ready(page), code.replace('limit="2"', 'limit="1"'));
    assert.deepEqual(await publicRows(browser, link), expected);
    await preset(page, 'delete');
    assert.match(await page.textContent('#gp-listing-builder .notice-error'), /Confirm deletion/);
    await page.locator('[name=gp_listing_confirm]').press('Space');
    assert.ok(await page.isChecked('[name=gp_listing_confirm]'));
    await preset(page, 'delete');
    assert.equal(await page.locator('#gp-listing-preset option[value="' + id + '"]').count(), 0);
    assert.deepEqual(await publicRows(browser, link), expected);
}

async function live(browser) {
    const page = await login(browser, true);
    await page.goto(builder);
    await page.locator('#gp-listing-copy').waitFor();
    assert.equal(await ready(page), '[gigpress_shows]');
    await choose(page, 'artist', 'band', 'Browser Band');
    await choose(page, 'artist', 'order 72', 'Browser order 72');
    await choose(page, 'venue', 'vienna', 'Browser Hall — Vienna');
    await choose(page, 'venue', 'graz', 'Studio West — Graz');
    await page.fill('#gp-listing-venue-search', 'nothing found');
    const remove = page.getByRole('button', { name: 'Remove Studio West — Graz' });
    assert.ok(await remove.isVisible());
    await remove.press('Enter');
    assert.match(await ready(page), /artist="1,3" venue="1"/);
    assert.ok(await page.getByRole('button', { name: 'Remove Browser Hall — Vienna' }).evaluate(el => el === document.activeElement));
    await page.fill('#gp-listing-venue-search', '');
    await page.fill('#gp-listing-artist-search', '');
    await choose(page, 'tour', 'residency', 'Autumn residency');
    assert.match(await page.textContent('#gp-listing-note'), /No shows match/);
    assert.match(await ready(page), /tour="2"/);
    assert.equal(await page.locator('#gp-listing-sample li').count(), 0);
    await page.getByRole('button', { name: 'Remove Autumn residency' }).press('Enter');
    await ready(page);
    await choose(page, 'tour', 'browser', 'Browser Tour');
    await page.selectOption('#gp-listing-group_artists', 'no');
    assert.ok(await page.getByText('Total limit', { exact: true }).isVisible());
    assert.ok(await page.isHidden('#gp-listing-artist_order'));
    await page.selectOption('#gp-listing-sort', 'desc');
    await page.selectOption('#gp-listing-show_menu', 'monthly');
    await page.selectOption('#gp-listing-show_menu_count', 'yes');
    await page.fill('#gp-listing-menu_title', 'Choose a month');
    await ready(page);
    await testRequests(page);
    await layout(page, 1440, 'desktop');
    await layout(page, 320, 'mobile');
    await page.locator('.gp-listing-jump').press('Enter');
    assert.ok(await page.locator('#gp-listing-preview').evaluate(el => el === document.activeElement));
    const text = await copyCode(page);
    const expected = await page.locator('#gp-listing-sample li').evaluateAll(list => list.map(el => el.dataset.showId));
    assert.deepEqual(expected, ['26', '25']);
    const link = await publish(page, text);
    assert.deepEqual(await publicRows(browser, link), expected);
    await savedListing(browser, page, text, link, expected);

    await page.goto(builder);
    await page.locator('#gp-listing-copy').waitFor();
    assert.ok(await page.isHidden('#gp-listing-key'));
    for (const name of ['artist', 'venue', 'tour', 'date']) {
        await page.locator('.gp-listing-choices [value=' + name + ']').press('Space');
    }
    assert.equal(await page.inputValue('#gp-listing-show_menu'), 'monthly');
    await page.fill('#gp-listing-filter_id', 'Invalid ID');
    await page.locator('#gp-listing-note').filter({ hasText: 'lowercase letter' }).waitFor();
    assert.ok(await page.isHidden('#gp-listing-output'));
    await page.fill('#gp-listing-filter_id', 'club-2');
    const filtered = await ready(page);
    assert.match(filtered, /visitor_filters="artist,tour,venue,date" filter_id="club-2"/);
    await layout(page, 320, 'visitor-mobile');
    const visitor = await browser.newPage({ javaScriptEnabled: false });
    await visitor.goto(await publish(page, filtered));
    assert.equal(await visitor.locator('#gpv_club-2 select').count(), 4);
    assert.equal(await visitor.locator('tr.gigpress-row').count(), 26);
    await visitor.close();
    await page.close();
}

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH });
    try {
        await native(browser);
        await live(browser);
        assert.deepEqual(errors, []);
        console.log('PASS: listing builder editor access, native and live previews, keyboard selection, public shortcode parity and private presets');
    } finally {
        await browser.close();
    }
})().catch(err => { console.error(err); process.exitCode = 1; });
