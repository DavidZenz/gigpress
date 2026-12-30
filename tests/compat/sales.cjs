'use strict';
const assert = require('node:assert/strict');
const { chromium } = require('playwright');
const { session, base, errors, fixture, submit, account, utc, feed } = require('./announcement-browser.cjs');

const start = '2027-07-02T10:00';
const end = '2027-07-03T10:00';
const expected = {zone: 'Europe/Vienna', start: utc('2027-07-02T08:00Z'), end: utc('2027-07-03T08:00Z')};
const preview = p => submit(p, p.locator('[name=gp_preview_time]'));
const save = (p, intent) => submit(p, p.locator('.gp-entry-savebar [value=' + intent + ']'));
const rows = () => fixture('snapshot').rows;

async function check(browser, scripts) {
    const data = fixture('seed');
    const id = data.ids[32];
    const url = action => base + '/wp-admin/admin.php?page=gigpress/gigpress.php&gpaction=' + action + '&show_id=' + id;
    const provider = 'https://tickets.example.org/booking-' + id;
    const phone = '555900' + id;
    const p = await account(browser, session.admin_user, scripts);
    const v = await browser.newPage();
    await p.goto(url('edit'));
    if (!await p.locator('#gp_sale_start').isVisible()) await p.locator('.gp-entry-details summary').click();
    await p.fill('#show_tix_url', provider);
    await p.fill('#show_tix_phone', phone);
    await p.fill('#show_price', 'EUR 42');
    await p.selectOption('#gp_sale_zone', expected.zone);
    await p.fill('#gp_sale_start', '2027-03-28T02:30');
    await preview(p);
    assert.ok((await p.innerText('body')).includes('does not exist in the sale timezone'));
    await p.fill('#gp_sale_start', '2027-10-31T02:30');
    await preview(p);
    const offsets = p.locator('[name=gp_sale_start_at]');
    assert.equal(await offsets.count(), 2);
    await offsets.last().check();
    await preview(p);
    assert.ok((await p.innerText('#gp-time-preview')).includes('01:30'));
    await p.fill('#gp_sale_start', end);
    await p.fill('#gp_sale_end', start);
    await preview(p);
    assert.ok((await p.innerText('body')).includes('Sales must close after they open'));
    assert.equal(rows()[32].show_sale_window, '');
    await p.fill('#gp_sale_start', start);
    await p.fill('#gp_sale_end', end);
    await preview(p);
    const summary = await p.innerText('#gp-time-preview');
    assert.match(summary, /Sales open.*10:00.*08:00/);
    assert.match(summary, /Sales close.*10:00.*08:00/);
    const replay = await p.locator('#show_form').evaluate(form => ({
        action: form.action, fields: Object.fromEntries(new FormData(form))
    }));
    await save(p, 'update');
    await p.request.post(replay.action, {form: {...replay.fields, gp_publication: 'update', show_price: 'Replay'}});

    const show = rows()[32];
    assert.ok(show.show_sale_window, (await p.innerText('body')).slice(300, 900));
    assert.deepEqual(JSON.parse(show.show_sale_window), expected);
    assert.equal(show.show_price, 'EUR 42');
    await p.setViewportSize({width: 320, height: 800});
    await p.goto(url('edit'));
    assert.equal(await p.inputValue('#gp_sale_start'), start);
    assert.equal(await p.inputValue('#gp_sale_end'), end);
    assert.equal(await p.inputValue('#gp_sale_zone'), expected.zone);

    for (const name of ['gp_sale_start', 'gp_sale_end', 'gp_sale_zone']) {
        const box = await p.locator('#' + name).boundingBox();
        assert.ok(box && box.x >= 0 && box.x + box.width <= 321, name + ' at 320px');
    }
    await p.setViewportSize({width: 1280, height: 800});
    fixture('old');
    let previous;
    for (const [step, open] of [['before', false], ['due', true], ['closing', true], ['closed', false]]) {
        fixture(step);
        if (step === 'due') assert.equal(fixture('sales').passed, true);
        for (const page of Object.values(data.pages)) {
            const response = await v.request.get(page);
            assert.ok(response.ok());
            const html = await response.text();
            assert.ok(html.includes('EUR 42'));
            assert.equal(html.includes(provider), open, step + ' HTML URL');
            assert.equal(html.includes(phone), open, step + ' HTML phone');
            if (step === 'before') assert.ok(html.includes('Tickets on sale 2027-07-02 10:00 Europe/Vienna'));
            if (step === 'closed') assert.ok(html.includes('Ticket sales ended'));
        }
        const rss = await (await v.request.get(base + '/?feed=gigpress&artist=' + data.artist)).text();
        assert.equal(rss.includes(provider), open, step + ' RSS URL');
        assert.equal(rss.includes(phone), open, step + ' RSS phone');
        const calendar = await feed(v, 'gigpress-ical&show_id=' + id, step === 'closing' ? null : previous);
        assert.equal(calendar.text.replace(/\r\n[ \t]/g, '').includes(phone), open, step + ' calendar');
        previous = calendar.etag;
    }
    for (const keep of [false, true]) {
        await p.goto(url('copy'));
        assert.equal(await p.inputValue('#gp_sale_copy'), 'omit');
        if (keep) await p.selectOption('#gp_sale_copy', 'keep');
        await preview(p);
        await save(p, 'draft');
        const copy = rows().at(-1);
        assert.equal(copy.show_publication, 'draft');
        assert.equal(copy.show_sale_window, keep ? show.show_sale_window : '');
        assert.equal(copy.show_tix_url, keep ? provider : '');
        assert.equal(copy.show_tix_phone, keep ? phone : '');
    }
    await p.goto(url('edit'));
    await p.fill('#gp_sale_end', '2027-07-04T10:00');
    await preview(p);
    const original = rows();
    try {
        assert.equal(fixture('revoke').can_publish, false);
        await save(p, 'update');
        assert.deepEqual(rows(), original, 'lost publication permission');
    } finally { assert.equal(fixture('restore').can_publish, true); }
    await p.goto(url('edit'));
    await p.fill('#show_date', '2027-06-30');
    await preview(p);
    assert.match(await p.innerText('#gp-time-preview'), /Sales open after the last performance day/);
    await save(p, 'update');
    const moved = rows();
    assert.equal(moved[32].show_date, '2027-06-30');
    assert.equal(moved[32].show_sale_window, show.show_sale_window);
    assert.deepEqual(moved.filter((_, i) => i !== 32), original.filter((_, i) => i !== 32));
    await p.goto(url('edit'));
    await p.fill('#gp_sale_start', '');
    await p.fill('#gp_sale_end', '');
    await preview(p);
    assert.match(await p.innerText('#gp-time-preview'), /Removing sale times/);
    await save(p, 'update');
    await p.goto(url('edit'));
    assert.equal(await p.inputValue('#gp_sale_start'), '');
    assert.equal(await p.inputValue('#gp_sale_end'), '');
    const cleared = rows()[32];
    assert.deepEqual(cleared, {...moved[32], show_sale_window: ''});
    await v.close();
    await p.close();
}

(async () => {
    const browser = await chromium.launch({executablePath: process.env.CHROMIUM_PATH});
    try {
        for (const scripts of [true, false]) await check(browser, scripts);
        assert.deepEqual(errors, []);
        console.log('PASS ticket sale windows with and without JavaScript');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
