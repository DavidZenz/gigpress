'use strict';
// A fresh, loopback-only visitor fixture. Leave its shows intact for the public checks.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');
const session = JSON.parse(fs.readFileSync(process.argv[2], 'utf8'));
assert.equal(session.schema, 'gigpress-browser-session/v1');
assert.match(session.url, /^http:\/\/127\.0\.0\.1:\d+$/);
const shows = session.url + '/wp-admin/admin.php?page=gigpress-shows&scope=all&limit=10';
const errors = [];
const action = (page, value) => page.locator('button[name="gp_action"][value="' + value + '"]').first();
const ids = (page, checked = false) => page.locator('.gp-show-row input' + (checked ? ':checked' : ''))
    .evaluateAll(rows => rows.map(row => Number(row.value)));
const count = async (page, expected) => assert.equal(await page.locator('#gp-selected-count').textContent(), expected + ' selected');
const matches = async (page, expected) => assert.equal(await page.locator('.gp-match-count').textContent(),
    expected + (expected === 1 ? ' matching show' : ' matching shows'));
const press = async (page, selector) => page.locator(selector).press('Space');

async function login(browser, js, user = session.admin_user) {
    // Let rapid keyboard submissions finish without an overlapping cross-document animation.
    const page = await browser.newPage({ javaScriptEnabled: js, reducedMotion: 'reduce', viewport: { width: 1380, height: 960 } });
    page.setDefaultTimeout(15000);
    page.on('pageerror', err => errors.push(err.message));
    await page.goto(session.url + '/wp-login.php');
    if (js) await page.locator('#user_login:focus').waitFor();
    await page.fill('#user_login', user);
    await page.fill('#user_pass', session.password);
    await Promise.all([page.waitForURL(/wp-admin/), page.click('#wp-submit')]);
    return page;
}

async function go(page, control) {
    const button = typeof control === 'string' ? action(page, control) : control;
    const [response] = await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), button.press('Enter')]);
    assert.equal(response.status(), 200);
    assert.equal(await page.locator('.gp-admin-shows .notice-error').count(), 0, 'Unexpected Shows error');
}

async function layout(page, width, name) {
    await page.setViewportSize({ width, height: 960 });
    const panel = page.locator('.gp-admin-shows');
    assert.ok(await panel.evaluate(el => {
        const right = el.getBoundingClientRect().right;
        return el.scrollWidth <= el.clientWidth + 1 && right <= innerWidth &&
            Array.from(el.querySelectorAll('input, button, select, summary, table, a')).every(control =>
                control.getBoundingClientRect().right <= right + 1);
    }), 'Shows overflow at ' + width);
    assert.ok(await panel.locator('.gp-row-actions a, .gp-row-actions button').evaluateAll(actions =>
        actions.length > 0 && actions.every(item => {
            const rect = item.getBoundingClientRect();
            return rect.width >= 24 && rect.height >= 24;
        })), 'Each Edit, Copy and Trash control has a 24-pixel target at ' + width);
    if (process.argv[3]) await page.screenshot({ fullPage: true, path: path.join(process.argv[3], 'shows-' + name + '.png') });
}

async function filters(page, js) {
    const mode = js ? 'enhanced' : 'native';
    await page.goto(shows);
    await matches(page, 30);
    assert.deepEqual(await ids(page), [27, 28, 29, 1, 22, 2, 3, 4, 5, 6]);
    assert.ok(await page.locator('#gp-shows-form').evaluate(form => {
        const ids = Array.from(form.querySelectorAll('[id]'), item => item.id);
        const fields = form.querySelectorAll('input:not([type="hidden"]), select');
        return ids.length === new Set(ids).size && Array.from(fields).every(field => field.labels.length);
    }), 'Every visible input has a label and a unique ID');
    const search = page.getByLabel('Search shows', { exact: true });
    await search.focus();
    await page.keyboard.press('Tab');
    assert.equal(await page.evaluate(() => document.activeElement.id), 'gp_from');
    await page.fill('#gp_from', '2032-05-07');
    await page.fill('#gp_through', '2032-05-06');
    await go(page, 'apply');
    assert.deepEqual(await ids(page), []);
    assert.match(await page.locator('.gp-admin-shows [role="alert"]').innerText(), /Through date/);
    await page.fill('#gp_from', '2032-05-06');
    await page.fill('#gp_through', '2033-06-02');
    await press(page, '#gp-status-cancelled');
    await press(page, '#gp-status-soldout');
    await go(page, 'apply');
    assert.deepEqual(await ids(page), [2, 26]);
    assert.deepEqual(await page.locator('.gp-show-status').allTextContents(), ['Cancelled', 'Sold Out']);
    assert.deepEqual(await page.locator('.gp-show-publication').allTextContents(), ['Published', 'Published']);
    assert.ok(await page.locator('.gp-show-details .gigpress-soldout').evaluate(label => {
        const luminance = rgb => rgb.match(/\d+/g).slice(0, 3).map(Number)
            .map(n => n / 255).map(n => n <= 0.04045 ? n / 12.92 : ((n + 0.055) / 1.055) ** 2.4)
            .reduce((sum, n, i) => sum + n * [0.2126, 0.7152, 0.0722][i], 0);
        const bg = luminance(getComputedStyle(label.closest('tr')).backgroundColor);
        const fg = luminance(getComputedStyle(label).color);
        return (bg + 0.05) / (fg + 0.05) >= 4.5;
    }), 'Sold Out detail must be legible on the alternating row');
    await go(page, 'reset');
    await search.fill('%_');
    await go(page, search);
    await matches(page, 0);
    await search.fill('#26');
    await go(page, 'apply');
    assert.deepEqual(await ids(page), [26]);
    await search.fill('Graz');
    await go(page, 'apply');
    assert.deepEqual(await ids(page), [23, 25]);
    await search.fill('');
    await page.locator('.gp-list-groups summary').press('Enter');
    await page.fill('#gp-list-venue-search', 'Kunstler');
    if (!js) await go(page, 'apply');
    assert.equal(await page.locator('#gp-list-venue label:visible').count(), 1);
    await press(page, '#gp-list-venue-2');
    await press(page, '#gp-list-artist-1');
    await press(page, '#gp-list-artist-3');
    await press(page, '#gp-list-tour-2');
    await go(page, 'apply');
    assert.deepEqual(await ids(page), [23]);
    await matches(page, 1);
    assert.equal(await page.locator('#gp-list-artist :checked').count(), 2);
    await layout(page, 1380, mode + '-groups');
    await layout(page, 841, mode + '-tablet');
    await layout(page, 320, mode + '-phone');
    assert.ok(await page.locator('.gp-show-row .gp-mobile-label').first().isVisible());
    if (js) {
        const remove = page.getByRole('button', { name: /Remove Studio West/ });
        await page.fill('#gp-list-venue-search', 'no-such-venue');
        assert.ok(await page.locator('#gp-list-venue .gp-listing-none').isVisible());
        await remove.press('Enter');
        assert.ok(!await page.locator('#gp-list-venue-2').isChecked());
        assert.ok(await page.locator('#gp-list-venue-search:focus').count());
    }
    await go(page, 'reset');
    await matches(page, 30);
    await page.goto(shows + '&view_show_id=26');
    assert.deepEqual(await ids(page), [26]);
    await press(page, '#gp-select-show-26');
    await page.selectOption('#gp-list-sort', 'desc');
    await go(page, 'apply');
    assert.deepEqual(await ids(page, true), [26]);
    await matches(page, 1);
    await go(page, 'clear');
    await page.goto(shows + '&artist_id=1,99999999');
    await matches(page, 0);
    const missing = page.getByRole('checkbox', { name: 'Unavailable (#99999999)', exact: true });
    assert.ok(await missing.isChecked());
    await missing.press('Space');
    await go(page, 'apply');
    await matches(page, 28);
    await go(page, 'reset');
    await page.goto(shows + '&artist_id=' + Array.from({ length: 25 }, (_, i) => i + 1).join(','));
    const extra = page.locator('#gp-list-artist-26');
    if (js) {
        assert.ok(await extra.isDisabled());
        await press(page, '#gp-list-artist-25');
        assert.ok(await extra.isEnabled());
    } else {
        await extra.press('Space');
        await go(page, 'apply');
        await matches(page, 0);
        assert.equal(await page.locator('#gp-list-artist :checked').count(), 26);
        await extra.press('Space');
        await go(page, 'apply');
        await matches(page, 30);
    }
    await go(page, 'reset');
    await go(page, 'scope-past');
    assert.deepEqual(await ids(page), [27, 28, 29]);
    await go(page, 'scope-upcoming');
    await matches(page, 27);
    assert.equal((await ids(page))[0], 1);
    await go(page, 'scope-all');
    await matches(page, 30);
}

async function selection(page, js) {
    await page.setViewportSize({ width: js ? 1380 : 320, height: 960 });
    if (js) {
        await press(page, '#cb-select-all-1');
        await count(page, 10);
        assert.equal((await ids(page, true)).length, 10);
        await press(page, '#cb-select-all-2');
        await count(page, 0);
    }
    await press(page, '#gp-select-show-2');
    if (js) {
        await count(page, 1);
        assert.ok(await page.locator('#cb-select-all-1').evaluate(box => box.indeterminate));
    }
    await go(page, 'page-2');
    await count(page, 1);
    assert.deepEqual(await ids(page, true), []);
    for (const [command, selected] of [['select-page', 11], ['clear-page', 1]]) {
        if (js) await action(page, command).press('Enter');
        else await go(page, command);
        await count(page, selected);
        assert.equal((await ids(page, true)).length, selected - 1);
    }
    await press(page, '#gp-select-show-7');
    await go(page, 'page-3');
    await count(page, 2);
    await press(page, '#gp-select-show-26');
    await go(page, 'save');
    await count(page, 3);
    const saved = new URL(page.url());
    assert.equal(saved.searchParams.get('gp-page'), '3');
    assert.ok(!saved.searchParams.has('show_id'));
    for (const command of ['Edit', 'Copy']) {
        await go(page, page.getByRole('link', { name: command + ' show #26' + (command === 'Copy' ? ' as draft' : ''), exact: true }));
        assert.ok(await page.locator('#show_form').isVisible());
        await go(page, page.getByRole('link', { name: 'Back to Shows' }));
        assert.ok(page.url() === saved.href, 'Row link lost the page, filters or saved selection');
        await count(page, 3);
        assert.deepEqual(await ids(page, true), [26]);
    }
    await go(page, 'review');
    assert.deepEqual(await ids(page), [2, 7, 26]);
    await matches(page, 3);
    await layout(page, js ? 1380 : 320, js ? 'review' : 'native-review');
    await go(page, 'back');
    assert.equal(new URL(page.url()).searchParams.get('gp-page'), '3');
    await page.selectOption('#gp-list-sort', 'desc');
    await page.selectOption('#gp-list-limit', '25');
    await go(page, 'apply');
    await count(page, 3);
    assert.deepEqual(await ids(page, true), [26, 7, 2]);
    await press(page, '#gp-select-show-7');
    await go(page, 'review');
    assert.deepEqual(await ids(page), [26, 2]);
    await count(page, 2);
    await go(page, 'back');
    await go(page, 'scope-past');
    assert.match(await page.locator('.gp-admin-shows').innerText(), /clear 2 selected shows/);
    await go(page, page.getByRole('link', { name: 'Cancel', exact: true }));
    assert.deepEqual(await ids(page, true), [26, 2]);
    for (const [control, targets] of [[page.getByRole('button', { name: 'Trash show #7', exact: true }), [7]], ['trash', [2, 26]]]) {
        await go(page, control);
        const summary = await page.locator('.wrap.gigpress > p').first().innerText();
        assert.ok(summary.startsWith(targets.length === 1 ? '1 selected show.' : '2 selected shows.'), summary);
        assert.deepEqual(await page.locator('input[name="show_id[]"]').evaluateAll(fields => fields.map(f => Number(f.value))), targets);
        await go(page, page.locator('[name="trash_stage"][value="cancel"]'));
        assert.deepEqual(await ids(page, true), [26, 2]);
        await matches(page, 30);
    }
    await page.fill('#gp-list-search', '#7');
    await go(page, 'apply');
    assert.match(await page.locator('.gp-admin-shows').innerText(), /clear 2 selected shows/);
    await go(page, 'confirm-filter');
    await count(page, 0);
    assert.deepEqual(await ids(page), [7]);
    await press(page, '#gp-select-show-7');
    await go(page, 'review');
    await go(page, 'clear');
    assert.deepEqual(await ids(page), [7]);
    await count(page, 0);
    assert.ok(!new URL(page.url()).searchParams.has('gp_selection'));
    await page.goto(saved.href);
    assert.match(await page.locator('.gp-admin-shows [role="alert"]').innerText(), /expired or is unavailable/);
    await go(page, page.getByRole('link', { name: 'Return to Shows' }));
    await matches(page, 30);
}

async function main() {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH });
    try {
        for (const js of [false, true]) {
            const page = await login(browser, js);
            await filters(page, js);
            await selection(page, js);
            await page.close();
        }
        const writer = await login(browser, true, 'browser-writer');
        assert.equal((await writer.goto(shows)).status(), 403);
        assert.equal(await writer.locator('#gp-shows-form').count(), 0);
        assert.deepEqual(errors, []);
        console.log('PASS: Shows search, filters, cross-page selection, row return and reviewed Trash with and without scripts');
    } finally { await browser.close(); }
}

main().catch(error => {
    console.error(String(error.stack || error).replace(/(gp_selection|_wpnonce|trash_token|undo_token)=[^&\s]+/g, '$1=[redacted]'));
    process.exitCode = 1;
});
