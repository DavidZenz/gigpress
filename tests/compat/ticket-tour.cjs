'use strict';
// Expected instants and contact markers are independent of PHP storage and page output.
const assert = require('node:assert/strict');
const {base, shows, fixture, submit, utc} = require('./announcement-browser.cjs');
const {dates} = require('./tour-reference.cjs');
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

module.exports = {prepare};
