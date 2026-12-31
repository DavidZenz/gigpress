'use strict';
const assert = require('node:assert/strict');
const {isDeepStrictEqual} = require('node:util');
const {fixture, feed} = require('./announcement-browser.cjs');
const {representation, calendar, compare, listings, rss} = require('./publication-origin.cjs');
const {parseCalendar} = require('./tour-calendars.cjs');

// Check both the complete response (including hidden markup) and the association with one particular show.
function contacts(text, rows, where) {
    const body = text.replace(/\r?\n[ \t]/g, '');
    const actual = body.match(/transit-(?:pre|main)-\d\d|6762409\d\d/g) || [];
    const intended = rows.flatMap(r => [r.url?.split('/').pop(), r.box]).filter(Boolean);
    assert.deepEqual([...new Set(actual)].sort(), intended.sort(), where);
    for (const row of rows) if (row.url) assert.ok(body.includes(row.url), where);
}

async function pages(visitor, data, stage, expected) {
    const refs = data.ids.map(id => expected.get(id));
    async function check(page, type, html) {
        contacts(html, refs, type + ' source');
        const selector = {sidebar: '[data-sidebar-show]', related: 'ul.gigpress-related-show'}[type] || 'tr.gigpress-row';
        const rows = await page.locator(selector).evaluateAll(nodes => nodes.map(node => {
            const container = node.closest('tbody') || node;
            return {id: +(node.dataset.showId || node.dataset.sidebarShow), text: container.innerText,
                html: container.outerHTML, links: [...container.querySelectorAll('a.gigpress-tickets-link')].map(a => a.href)};
        }));
        if (type === 'related') assert.equal(rows.length, refs.length);
        for (const [i, id] of data.ids.entries()) {
            const ref = refs[i];
            const row = rows.find(row => type === 'related' ? row.text.includes(ref.room) : row.id === id);
            const where = type + ' #' + id;
            assert.ok(row, where);
            contacts(row.html, [ref], where);
            assert.deepEqual(row.links, ref.url ? [ref.url] : [], where);
            if (ref.box) assert.ok(row.text.includes(ref.box), where);
        }
        if (type === 'sidebar' || type === 'related') return;
        const scripts = await page.locator('script[type="application/ld+json"]').allTextContents();
        const events = scripts.flatMap(s => [JSON.parse(s)].flat()).filter(event => event['@type'] === 'Event');
        for (const ref of refs) {
            const event = events.find(e => e.location.name === ref.room);
            contacts(JSON.stringify(event), [ref], type + ' structured ' + ref.room);
            assert.equal(event.offers?.url || '', ref.url);
            assert.equal(event.offers?.seller?.telephone || '', ref.box);
            if (!ref.url && ref.status !== 'soldout') assert.ok(!event.offers);
            if (ref.status === 'soldout') assert.equal(event.offers.availability, 'SoldOut');
        }
    }
    await listings(visitor, data, 'sale-' + stage, expected, check);
    assert.equal((await visitor.goto(data.relatedUrl)).status(), 200);
    await check(visitor, 'related', await visitor.content());
}

async function observe(visitor, data, stage, now, expected, revised, subs) {
    const current = {}, calendars = {}, next = {};
    for (const [route, query] of Object.entries(subs.queries)) {
        const result = await representation(visitor, query, subs.previous[route], revised.size > 0);
        current[route] = result;
        contacts(result.text, [...expected.values()], route);
        if (route === 'rss') {
            rss(result.text, expected);
            for (const [, item] of result.text.matchAll(/<item>([\s\S]*?)<\/item>/g)) {
                const id = Number(item.match(/#show-(\d+)<\/guid>/)[1]);
                contacts(item, [expected.get(id)], 'RSS #' + id);
            }
        } else calendars[route] = calendar(result.text, route, expected);
    }
    const state = fixture('snapshot');
    assert.deepEqual([state.cron, state.clock, state.zone], [true, now, 'Pacific/Auckland']);
    assert.equal(state.rows.length, 33);
    for (const [i, row] of state.rows.slice(3).entries()) {
        const ref = expected.get(data.ids[i]);
        assert.deepEqual([+row.show_id, row.show_date, row.show_expire, row.show_time, row.show_timezone, row.show_status],
            [data.ids[i], ref.date, ref.expire, '20:00:00', ref.zone, ref.status]);
        assert.deepEqual(JSON.parse(row.show_sale_window), ref.sale);
    }
    for (const [route, events] of Object.entries(calendars)) {
        next[route] = compare(events, route, state, expected, subs.identities[route], revised);
        for (const [id, {event}] of next[route]) contacts(event.description || '', [expected.get(id)], route + ' #' + id);
    }
    await pages(visitor, data, stage, expected);
    const files = subs.files ??= new Map();
    for (const id of data.ids) {
        const query = 'gigpress-ical&show_id=' + id;
        const previous = files.get(id);
        const file = await feed(visitor, query, revised.has(id) && previous?.etag);
        if (previous) assert.equal(previous.etag !== file.etag, revised.has(id), 'file ETag #' + id);
        await feed(visitor, query, file.etag, 304);
        const events = parseCalendar(file.text);
        const {uid, event} = next.upcoming.get(id);
        assert.ok(events.size === 1 && isDeepStrictEqual(events.get(uid), event), 'download #' + id);
        contacts(file.text, [expected.get(id)], 'file #' + id);
        files.set(id, file);
    }
    assert.deepEqual(await visitor.context().cookies(), []);
    subs.previous = current;
    subs.identities = next;
    return files.size;
}
module.exports = {observe};
