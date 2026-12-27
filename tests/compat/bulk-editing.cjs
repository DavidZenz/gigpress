'use strict';
// Run between the Shows and visitor checks. Restore all changed rows before handing back the fixture.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');
const session = JSON.parse(fs.readFileSync(process.argv[2], 'utf8'));
assert.equal(session.schema, 'gigpress-browser-session/v1');
assert.match(session.url, /^http:\/\/127\.0\.0\.1:\d+$/);
const shows = session.url + '/wp-admin/admin.php?page=gigpress-shows&scope=all&limit=10';
const filtered = shows + '&gp_from=2032-05-06&gp_through=2033-06-02&gp_status=soldout,cancelled';
const errors = [];
const mode = (page, field) => page.locator('[name="gp_modes[show_' + field + ']"]');
const value = (page, field) => page.locator('[name="gp_values[show_' + field + ']"]');
const button = (page, name) => page.getByRole('button', { name, exact: true });
const ids = page => page.locator('.gp-show-row input:checked').evaluateAll(nodes => nodes.map(n => Number(n.value)));

async function go(page, name, role = 'button') {
    const control = page.getByRole(role, { name, exact: true }).first();
    const [response] = await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), control.press('Enter')]);
    assert.equal(response.status(), 200, name);
    assert.equal(await page.locator('.gp-admin-shows .notice-error').count(), 0, name);
    assert.doesNotMatch(page.url(), /gp_bulk=|gp_values|gp_modes|gp_command|tickets\.example/);
}

async function screen(page, heading, screenshot, js) {
    const panel = page.locator('.gp-bulk');
    assert.equal(await panel.locator('h1').innerText(), heading);
    assert.ok(await panel.evaluate(el => {
        const ids = Array.from(el.querySelectorAll('[id]'), n => n.id);
        const right = el.getBoundingClientRect().right;
        return new Set(ids).size === ids.length && el.scrollWidth <= el.clientWidth + 1 && right <= innerWidth &&
            Array.from(el.querySelectorAll('select, input:not([type="hidden"]), button, a')).every(item => {
                const rect = item.getBoundingClientRect();
                return rect.right <= right + 1 && rect.left >= 0 && rect.height > 0;
            });
    }), 'Bulk editing overflow or duplicate IDs on ' + screenshot);
    if (process.argv[3]) {
        const filename = 'bulk-' + screenshot + (js ? '-enhanced' : '-native') + '.png';
        await panel.screenshot({ path: path.join(process.argv[3], filename) });
    }
    if (js && process.env.GIGPRESS_BULK_AXE === '1') {
        await page.addScriptTag({ path: require.resolve('axe-core/axe.min.js') });
        const issues = await page.evaluate(async () => {
            const result = await window.axe.run('.gp-bulk', { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'] });
            return result.violations.map(v => [v.id, v.nodes.map(n => n.target)]);
        });
        assert.deepEqual(issues, [], 'Accessibility on ' + screenshot + ' ' + JSON.stringify(issues));
    }
}

async function editor(page, js) {
    await screen(page, 'Edit selected shows', 'fields', js);
    assert.deepEqual(await page.locator('select[name^="gp_modes"]').evaluateAll(list => list.map(el => el.value)), Array(7).fill('keep'));
    for (const [field, label] of Object.entries({status: 'Status', tour_id: 'Tour', venue_id: 'Venue', price: 'Price',
        tix_url: 'Ticket URL', tix_phone: 'Ticket phone', timezone: 'Show timezone'})) {
        const role = ['status', 'tour_id', 'venue_id', 'timezone'].includes(field) ? 'combobox' : 'textbox';
        assert.equal(await page.getByRole('combobox', { name: label + ' action', exact: true }).count(), 1, label + ' action');
        assert.equal(await page.getByRole(role, { name: 'New value for ' + label, exact: true }).count(), 1, label + ' value');
        assert.equal(await mode(page, field).locator('[value="clear"]').count(), ['status', 'venue_id', 'timezone'].includes(field) ? 0 : 1);
    }
    assert.ok(await value(page, 'venue_id').evaluate(el => el.offsetWidth >= el.parentElement.clientWidth - 1));
    await mode(page, 'status').focus();
    await page.keyboard.press('s');
    await page.keyboard.press('Tab');
    assert.ok(await value(page, 'status').evaluate(el => el === document.activeElement));
    await page.keyboard.press('a');
    assert.equal(await mode(page, 'status').inputValue(), 'set');
    assert.equal(await value(page, 'status').inputValue(), 'active');
}

async function concurrent(page) {
    await page.goto(filtered);
    const original = await page.locator('.gp-show-details').allTextContents();
    for (const id of [2, 26]) await page.locator('#gp-select-show-' + id).press('Space');
    await go(page, 'Edit selected shows');
    await mode(page, 'status').selectOption('set');
    await value(page, 'status').selectOption('active');
    await go(page, 'Review changes');

    const other = await page.context().newPage();
    await other.goto(shows + '&view_show_id=26');
    await other.locator('#gp-select-show-26').press('Space');
    await go(other, 'Edit selected shows');
    await mode(other, 'price').selectOption('set');
    await value(other, 'price').fill('Single show 34');
    await go(other, 'Review changes');
    await go(other, 'Confirm changes');
    await go(page, 'Confirm changes');
    assert.match(await page.locator('.gp-bulk [role="status"]').innerText(), /Changed 1 · Unchanged 0 · Conflicts 1 · Failed 0/);
    assert.match(await page.locator('.gp-bulk-row').last().innerText(), /#26[\s\S]*Conflict/);
    await go(page, 'Undo changes');
    await page.goto(filtered);
    assert.match(await page.locator('.gp-show-details').last().innerText(), /Single show 34/);
    await go(other, 'Undo changes');
    await other.close();
    await page.goto(filtered);
    assert.deepEqual(await page.locator('.gp-show-details').allTextContents(), original);
    assert.deepEqual(await page.locator('.gp-show-status').allTextContents(), ['Cancelled', 'Sold Out']);
}

async function workflow(browser, js) {
    const context = await browser.newContext({ javaScriptEnabled: js, reducedMotion: 'reduce', viewport: { width: js ? 1280 : 320, height: 960 } });
    context.setDefaultTimeout(15000);
    context.on('page', p => p.on('pageerror', e => errors.push(e.message)));
    const page = await context.newPage();
    await page.goto(session.url + '/wp-login.php');
    if (js) await page.locator('#user_login:focus').waitFor();
    await page.fill('#user_login', session.admin_user);
    await page.fill('#user_pass', session.password);
    await Promise.all([page.waitForURL(/wp-admin/), page.click('#wp-submit')]);
    await page.goto(filtered);
    const statuses = () => page.locator('.gp-show-status').allTextContents();
    assert.deepEqual(await statuses(), ['Cancelled', 'Sold Out']);
    for (const id of [2, 26]) await page.locator('#gp-select-show-' + id).press('Space');
    await go(page, 'Edit selected shows');
    await editor(page, js);
    await mode(page, 'price').selectOption('set');
    await go(page, 'Review changes');
    assert.match(await page.locator('.gp-bulk [role="alert"]').innerText(), /Price/);
    assert.equal(await value(page, 'status').inputValue(), 'active');
    await value(page, 'price').fill('24');
    await go(page, 'Review changes');
    await go(page, 'Edit choices');
    assert.equal(await value(page, 'price').inputValue(), '24');
    await value(page, 'price').fill('32');
    await go(page, 'Review changes');
    assert.match(await page.locator('.gp-bulk').innerText(), /New value — 32/);
    await go(page, 'Cancel');
    assert.deepEqual(await ids(page), [2, 26]);
    assert.equal(new URL(page.url()).searchParams.get('gp_from'), '2032-05-06');
    assert.deepEqual(await statuses(), ['Cancelled', 'Sold Out']);

    await go(page, 'Review selection');
    await go(page, 'Edit selected shows');
    await editor(page, js);
    await mode(page, 'tix_url').selectOption('set');
    const url = 'https://tickets.example.org/' + 'a'.repeat(208);
    await value(page, 'tix_url').fill(url);
    await go(page, 'Review changes');
    await screen(page, 'Review changes', 'review', js);
    assert.equal(await page.locator('.gp-bulk-row').count(), 2);
    const review = await page.locator('.gp-bulk').innerText();
    for (const text of ['#2 ·', '#26 ·', 'Current value — Sold Out', 'Current value — Cancelled', 'New value — Active', url, '15 minutes']) {
        assert.ok(review.includes(text), text);
    }
    assert.equal(await page.locator('.gp-bulk input').count(), 2);
    await go(page, 'Confirm changes');
    await screen(page, 'Bulk edit results', 'result', js);
    assert.match(await page.locator('.gp-bulk [role="status"]').innerText(), /Changed 2 · Unchanged 0 · Conflicts 0 · Failed 0/);
    assert.equal(await button(page, 'Review failed shows').count(), 0);
    await go(page, 'Back to Shows', 'link');
    assert.equal(await page.locator('.gp-show-row').count(), 0);
    await go(page, 'Bulk edit history', 'link');
    await screen(page, 'Bulk edit history', 'history', js);
    await go(page, 'View results');
    await go(page, 'Undo changes');
    await screen(page, 'Bulk edit results', 'restored', js);
    assert.match(await page.locator('.gp-bulk [role="status"]').innerText(), /Restored 2 · Undo skipped 0 · Undo failed 0/);
    assert.deepEqual(await page.locator('.gp-bulk-new').allTextContents(),
        ['Restored — Cancelled', 'Restored — None', 'Restored — Sold Out', 'Restored — None']);
    assert.equal(await button(page, 'Undo changes').count(), 0);
    await go(page, 'Back to Shows', 'link');
    assert.deepEqual(await statuses(), ['Cancelled', 'Sold Out']);
    assert.deepEqual(await ids(page), [2, 26]);
    await go(page, 'Clear selection');
    if (js) await concurrent(page);
    await context.close();
}

async function main() {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH });
    try {
        for (const js of [false, true]) await workflow(browser, js);
        assert.deepEqual(errors, []);
        console.log('PASS: bulk edit review, correction, cancellation, private history and Undo with and without scripts');
    } finally { await browser.close(); }
}

main().catch(error => {
    console.error(String(error.stack || error).replace(/(gp_selection|_wpnonce|gp_bulk)=[^&\s]+/g, '$1=[redacted]'));
    process.exitCode = 1;
});
