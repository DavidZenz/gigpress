'use strict';
const assert = require('node:assert/strict');
const { chromium } = require('playwright');
const { session, base, shows, errors, fixture, submit, account, utc } = require('./announcement-browser.cjs');
const rows = () => fixture('snapshot').rows;
const click = (p, name) => submit(p, p.getByRole('button', {name, exact: true}).first());
const early = id => 'https://tickets.example.org/early-' + id;
const regular = id => 'https://tickets.example.org/regular-' + id;
const editor = id => base + '/wp-admin/admin.php?page=gigpress/gigpress.php&gpaction=edit&show_id=' + id;
const preview = p => submit(p, p.locator('[name=gp_preview_time]'));
const bulk = p => p.locator('.gp-bulk');
const field = (p, name) => p.locator('[name="gp_tickets[' + name + ']"]');
const list = data => shows + '&sort=asc&artist_id=' + data.artist;
const select = (p, id) => p.locator('#gp-select-show-' + id).press('Space');
const change = async (p, key, value) => {
    await field(p, key + '_mode').selectOption(value === '' ? 'clear' : 'set');
    if (value) await field(p, key).fill(value);
};
async function timeline(p, other, v, data) {
    for (const index of [31, 32]) {
        const id = data.ids[index];
        await p.goto(editor(id));
        if (index === 32) {
            await p.fill('#gp_sale_until', '2027-07-02T11:00');
            await preview(p);
            assert.match(await p.innerText('body'), /cannot overlap general sale/);
            assert.equal(await p.locator('.gp-ticket-timeline').count(), 0);
            await p.fill('#gp_sale_until', '2027-07-01T14:00');
        }
        const form = await p.locator('#show_form').evaluate(el => ({
            action: el.action, fields: Object.fromEntries(new FormData(el))
        }));
        for (const page of [other, v]) {
            const response = await page.request.post(form.action, {form: {...form.fields, gp_preview_time: '1'}});
            assert.ok(!(await response.text()).includes('Private ticket preview'));
        }
        await preview(p);
        const panel = p.locator('.gp-ticket-timeline');
        await p.setViewportSize({width: 320, height: 800});
        assert.ok(await panel.evaluate(el => el.getBoundingClientRect().right <= innerWidth + 1));
        await p.setViewportSize({width: 1280, height: 800});
        assert.equal(await panel.locator('details').count(), index === 32 ? 5 : 4);
        for (const stage of ['before_presale', 'presale', 'before', 'open', 'ended']) {
            if (stage === 'before' && index === 31) continue;
            const item = panel.locator('[data-stage=' + stage + ']');
            await item.locator('summary').press('Enter');
            assert.match(await item.innerText(), /Europe\/Vienna.*UTC/);
            const url = stage === 'presale' ? early(id) : stage === 'open' ? regular(id) : null;
            if (url) assert.equal(await item.locator('a').getAttribute('href'), url);
            else assert.equal(await item.locator('a').count(), 0);
        }
        // Exercise the real write and reopen, not just seeded values.
        await p.fill('#gp_presale_url', early(id) + '-saved');
        await preview(p);
        await submit(p, p.locator('.gp-entry-savebar [value=update]'));
        await p.goto(editor(id));
        assert.equal(await p.inputValue('#gp_presale_url'), early(id) + '-saved');
    }
    for (const step of ['pre-before', 'old', 'gap', 'before', 'due', 'closed']) {
        fixture(step);
        if (step === 'old') assert.equal(fixture('tour-checks').passed, true);
        for (const page of [...Object.values(data.pages), base + '/?feed=gigpress&artist=' + data.artist]) {
            const response = await v.request.get(page);
            assert.ok(response.ok());
            const body = await response.text();
            for (const index of [31, 32]) {
                const id = data.ids[index];
                assert.equal(body.includes(early(id) + '-saved'), step === 'old' ||
                    (index === 31 && ['gap', 'before'].includes(step)), step + ' presale ' + index);
                assert.equal(body.includes(regular(id)), step === 'due', step + ' general');
                assert.equal(body.includes('787650' + id), step === 'due', step + ' phone');
            }
        }
    }
}

async function tour(p, retry, data) {
    const {ids} = data;
    const start = rows();
    const filtered = list(data) + '&limit=10&gp_visibility=draft';
    await p.goto(filtered);
    for (const i of [0, 1, 2, 4]) await select(p, ids[i]);
    await submit(p, p.locator('[name=gp_action][value="page-2"]').first());
    await select(p, ids[10]);
    await click(p, 'Edit selected shows');
    assert.equal(await field(p, 'zone').inputValue(), 'venue');
    await change(p, 'pre', '2027-07-04T10:00');
    await change(p, 'start', '2027-07-05T10:00');
    await change(p, 'end', '2027-07-06T10:00');
    await click(p, 'Review changes');
    const review = await bulk(p).innerText();
    assert.match(review, /Will change 5/);
    for (const hour of ['08', '09', '14']) assert.ok(review.includes('2027-07-05 ' + hour + ':00 UTC'));
    for (const i of [0, 1, 2, 4, 10]) {
        assert.ok(review.includes(early(ids[i])));
        assert.ok(review.includes(regular(ids[i])));
    }
    const replay = await bulk(p).locator('form').evaluate(el => ({
        action: el.action, fields: Object.fromEntries(new FormData(el, el.querySelector('button[name="gp_command[confirm]"]')))
    }));
    fixture('tour-edit');
    await click(p, 'Confirm changes');
    assert.match(await bulk(p).innerText(), /Changed 3 · Unchanged 0 · Conflicts 1 · Failed 1/);
    assert.equal(fixture('tour-resume').reset, true);
    const changed = rows();
    assert.equal(changed.length, 34);
    assert.deepEqual(changed[1], {...start[1], show_notes: 'Changed separately'});
    assert.deepEqual(changed[2], start[2]);
    assert.equal(changed[33].show_sale_window, start[0].show_sale_window);
    for (const i of [0, 4, 10]) {
        const sale = JSON.parse(changed[i].show_sale_window);
        assert.equal(sale.start, utc('2027-07-05T' + (i === 0 ? '08' : '09') + ':00Z'));
        assert.deepEqual(changed[i], {...start[i], show_sale_window: changed[i].show_sale_window});
    }
    const again = await p.request.post(replay.action, {form: replay.fields});
    assert.ok(!(await again.text()).includes('Bulk edit results'));
    assert.deepEqual(rows(), changed);
    await retry.goto(shows + '&gp_bulk_history=1');
    await click(retry, 'View results');
    await click(retry, 'Review failed shows');
    assert.match(await bulk(retry).innerText(), /Will change 1/);
    await click(retry, 'Confirm changes');
    assert.match(await bulk(retry).innerText(), /Changed 1/);
    assert.equal(JSON.parse(rows()[2].show_sale_window).start, utc('2027-07-05T14:00Z'));
    await click(retry, 'Undo changes');
    assert.deepEqual(rows(), changed);
    await retry.goto(filtered);
    await select(retry, ids[4]);
    await click(retry, 'Schedule announcement');
    await retry.fill('[name=gp_announce_date]', '2027-06-30');
    await retry.fill('[name=gp_announce_time]', '10:00');
    await click(retry, 'Review announcement');
    await click(retry, 'Schedule 1 show');
    fixture('tour-later');
    const later = rows();
    assert.equal(later[4].show_publication, 'scheduled');
    await click(p, 'Undo changes');
    assert.match(await bulk(p).innerText(), /Restored 1 · Undo skipped 2/);
    later[10] = start[10];
    assert.deepEqual(rows(), later);
}

async function simultaneous(p, data) {
    const original = rows();
    const open = async () => {
        await p.goto(list(data) + '&gp_visibility=published');
        for (const index of [31, 32]) await select(p, data.ids[index]);
        await click(p, 'Edit selected shows');
        await field(p, 'zone').selectOption('UTC');
        await change(p, 'start', '2027-07-02T09:00');
    };
    await open();
    await change(p, 'url', 'https://tickets.example.org/shared-early');
    await click(p, 'Review changes');
    const review = await bulk(p).innerText();
    assert.match(review, /Will change 2/);
    assert.ok(review.includes('2027-07-02 09:00 UTC'));
    assert.ok(review.includes('2027-07-02 10:00 Europe/London'));
    assert.ok(review.includes('2027-07-02 05:00 America/New_York'));
    assert.ok(review.includes('https://tickets.example.org/shared-early'));
    await click(p, 'Edit choices');
    assert.equal(await field(p, 'zone').inputValue(), 'UTC');
    assert.equal(await field(p, 'url_mode').inputValue(), 'set');
    await click(p, 'Review changes');
    await click(p, 'Confirm changes');
    assert.match(await bulk(p).innerText(), /Changed 2/);
    const saved = rows();
    for (const i of [31, 32]) {
        assert.equal(saved[i].show_presale_url, 'https://tickets.example.org/shared-early');
        assert.equal(saved[i].show_tix_url, original[i].show_tix_url);
        assert.deepEqual(JSON.parse(saved[i].show_sale_window), {...JSON.parse(original[i].show_sale_window),
            zone: 'UTC', start: utc('2027-07-02T09:00Z')});
    }
    await click(p, 'Undo changes');
    assert.deepEqual(rows(), original);
    await open();
    await click(p, 'Review changes');
    fixture('old');
    await click(p, 'Confirm changes');
    assert.match(await bulk(p).innerText(), /Changed 0 · Unchanged 0 · Conflicts 2/);
    assert.deepEqual(rows(), original);
}

async function run(browser, scripts) {
    const p = await account(browser, session.admin_user, scripts);
    const other = await account(browser, session.admin_user, scripts);
    const v = await browser.newPage({javaScriptEnabled: false});
    try {
        await timeline(p, other, v, fixture('tour-sales'));
        const data = fixture('tour-sales');
        await tour(p, other, data);
        await simultaneous(p, data);
    } finally {
        for (const page of [p, other, v]) await page.context().close();
    }
}

(async () => {
    const browser = await chromium.launch({executablePath: process.env.CHROMIUM_PATH});
    try {
        for (const scripts of [true, false]) await run(browser, scripts);
        assert.deepEqual(errors, []);
        console.log('PASS presales, private timeline and reviewed tour sales with and without JavaScript');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
