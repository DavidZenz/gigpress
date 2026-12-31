'use strict';
// Expected instants and contact markers are independent of PHP storage and page output.
const assert = require('node:assert/strict');
const {base, shows, fixture, submit, utc} = require('./announcement-browser.cjs');
const {dates, performance} = require('./tour-reference.cjs');
const at = clock => utc('2027-07-10T' + clock + 'Z');
const code = i => String(i + 1).padStart(2, '0');
const presale = i => 'https://tickets.example.org/transit-pre-' + code(i);
const regular = i => 'https://tickets.example.org/transit-main-' + code(i);
const phone = i => '6762409' + code(i);
const start = at('23:00'), end = at('23:30'), gap = at('22:30');

function schedule(i) {
    // Half open at a shared UTC instant, half at 18:00 in the performance's named zone.
    const local = i >= 15;
    const zone = local ? dates[i].zone : 'UTC';
    const pre = local ? at(['16:00', '17:00', '22:00'][i % 3]) : at('16:00');
    return {zone, pre, until: i % 2 ? null : gap, start, end};
}

async function prepare(page, data) {
    for (const [i, id] of data.ids.entries()) {
        const sale = schedule(i);
        const offset = i < 15 ? 0 : [2, 1, -4][i % 3];
        const wall = value => value ? new Date((value + offset * 3600) * 1000).toISOString().slice(0, 16) : '';
        await page.goto(base + '/wp-admin/admin.php?page=gigpress/gigpress.php&gpaction=edit&show_id=' + id);
        if (!await page.locator('#gp_sale_start').isVisible()) await page.locator('.gp-entry-details summary').click();
        await page.selectOption('#gp_sale_zone', sale.zone);
        for (const k of ['pre', 'until', 'start', 'end']) await page.fill('#gp_sale_' + k, wall(sale[k]));
        await page.fill('#gp_presale_url', presale(i));
        await page.fill('#show_tix_url', regular(i));
        await page.fill('#show_tix_phone', phone(i));
        await page.selectOption('#show_related', String(data.related));
        await submit(page, page.locator('[name=gp_preview_time]'));
        await submit(page, page.locator('.gp-entry-savebar [name=gp_publication][value=draft]'));
        assert.match((await page.innerText('#wpbody-content')).slice(0, 500), /Draft saved/, 'draft #' + id);
    }
    const rows = fixture('snapshot').rows.slice(3);
    for (const [i, row] of rows.entries()) {
        assert.deepEqual([+row.show_id, +row.show_related, row.show_presale_url, row.show_tix_url, row.show_tix_phone],
            [data.ids[i], data.related, presale(i), regular(i), phone(i)]);
        assert.deepEqual(JSON.parse(row.show_sale_window), schedule(i), 'saved instants #' + row.show_id);
    }
}

// A controlled UTC day, long after announcement. Keep an unedited date and the public control.
const stages = [
    ['scheduled', '12:00'], ['advance', '12:00'], ['early-before', '14:59:59'], ['early', '15:00'],
    ['original-before', '15:59:59'], ['original', '16:00'], ['postpone', '16:00'],
    ['move', '16:00'], ['sell-out', '16:00'], ['cancel', '16:00'],
    ['delayed-before', '16:29:59'], ['delayed', '16:30'], ['london-before', '16:59:59'],
    ['london', '17:00'], ['new-york-before', '21:59:59'], ['new-york', '22:00'],
    ['gap-before', '22:29:59'], ['gap', '22:30'], ['general-before', '22:59:59'],
    ['general', '23:00'], ['close-before', '23:29:59'], ['close', '23:30']
];

async function change(page, ids, stage) {
    const index = {advance: 0, postpone: 1, move: 9, 'sell-out': 10, cancel: 11}[stage];
    if (index === undefined) return;
    const id = ids[index];
    const press = name => submit(page, page.getByRole('button', {name, exact: true}).first());
    await page.goto(shows + '&view_show_id=' + id);
    await page.locator('#gp-select-show-' + id).press('Space');
    if (stage === 'move') {
        await press('Reschedule selected shows');
        await page.getByLabel('Number of days').fill('1');
        await press('Preview dates');
        await press('Move 1 show');
        assert.match(await page.locator('.gp-move').innerText(), /Moved 1 · Skipped 0 · Failed 0/);
        return;
    }
    await press('Edit selected shows');
    if (index < 2) {
        await page.selectOption('[name="gp_tickets[zone]"]', 'UTC');
        await page.selectOption('[name="gp_tickets[pre_mode]"]', 'set');
        await page.fill('[name="gp_tickets[pre]"]', '2027-07-10T' + (index ? '16:30' : '15:00'));
    } else {
        await page.selectOption('[name="gp_modes[show_status]"]', 'set');
        await page.selectOption('[name="gp_values[show_status]"]', index === 10 ? 'soldout' : 'cancelled');
    }
    await press('Review changes');
    await press('Confirm changes');
    assert.match(await page.locator('.gp-bulk').innerText(), /Changed 1 · Unchanged 0 · Conflicts 0 · Failed 0/);
}

function expectedRows(data, seen, now) {
    const rows = new Map([[data.public, performance(-1)]]);
    for (const [i, id] of data.ids.entries()) {
        const ref = performance(i, {changed: true, moved: true, cancelled: true, ticketMove: seen.has('move')});
        if (i === 10 && seen.has('sell-out')) ref.status = 'soldout';
        if (i === 11 && seen.has('cancel')) ref.status = 'cancelled';
        const sale = schedule(i);
        if (i === 0 && seen.has('advance')) sale.pre = at('15:00');
        if (i === 1 && seen.has('postpone')) sale.pre = at('16:30');
        const phase = ref.status !== 'active' ? ref.status :
            now < sale.pre ? 'waiting' : now < (sale.until ?? start) ? 'presale' :
                now < start ? 'gap' : now < end ? 'general' : 'ended';
        const url = phase === 'presale' ? presale(i) : phase === 'general' ? regular(i) : '';
        const box = phase === 'general' ? phone(i) : '';
        // Moving an event, changing an advertised deadline or changing state revises its representation.
        const revision = [ref.start, phase, sale.pre].join('/');
        rows.set(id, {...ref, i, sale, phase, url, box, revision});
    }
    return rows;
}

async function run(page, visitor, data, subscriptions) {
    const {observe} = require('./ticket-origin.cjs');
    const history = [], seen = new Set();
    let previous;
    for (const [stage, time] of stages) {
        const now = at(time);
        const step = new Date(now * 1000).toISOString().slice(11, 19).replaceAll(':', '');
        assert.equal(fixture('ticket-' + step).at, now);
        await change(page, data.ids, stage);
        seen.add(stage);
        const expected = expectedRows(data, seen, now);
        const revised = new Set(data.ids.filter(id => previous && previous.get(id).revision !== expected.get(id).revision));
        const count = phase => [...expected.values()].filter(r => r.phase === phase).length;
        const downloads = await observe(visitor, data, stage, now, expected, revised, subscriptions);
        history.push({stage, clock: now, presale: count('presale'), general: count('general'),
            gap: count('gap'), cancelled: count('cancelled'), soldout: count('soldout'), changes: revised.size, downloads});
        previous = expected;
        console.error('Verified ticket stage ' + stage);
    }
    return { ...require('./tour-calendars.cjs').candidateIdentity(require('./announcement-browser.cjs').session),
        history, shows: data.ids.length, cronDisabled: true };
}

module.exports = {prepare, run};
