'use strict';
// Anonymous checks address each public surface directly. Stored IDs come only from the browser import.
const assert = require('node:assert/strict');
const { isDeepStrictEqual } = require('node:util');
const { fixture, sorted, entries, feed } = require('./announcement-browser.cjs');
const { artist, tour, performance } = require('./tour-reference.cjs');
const { fields } = require('./updates/subscriptions.cjs');
const { parseCalendar } = require('./tour-calendars.cjs');

const live = stage => stage.startsWith('sale-') || ['due', 'after', 'move', 'cancel'].includes(stage);
const withheld = /Withdrawn Hall|Private Hall/;
const embargoed = /Summer Circuit|Tour Room|Replacement Hall|18 EUR/;
const clock = {
    'Europe/Vienna': '20:00:00 Vienna time (UTC+02:00)',
    'Europe/London': '20:00:00 London time (UTC+01:00)',
    'America/New_York': '20:00:00 New York time (UTC−04:00)'
};

function reference(data, stage) {
    const rows = new Map([[data.public, performance(-1)]]);
    if (live(stage)) data.ids.forEach((id, i) => rows.set(id, performance(i, {
        changed: true, moved: ['move', 'cancel'].includes(stage), cancelled: stage === 'cancel'
    })));
    return rows;
}

function privateContent(text, stage) {
    assert.ok(!withheld.test(text), stage + ' leaked a private control');
    if (!stage.startsWith('sale-')) assert.doesNotMatch(text.replace(/\r?\n[ \t]/g, ''), /transit-(?:pre|main)-|6762409\d\d/, stage + ' early ticket contact');
    if (!live(stage)) assert.ok(!embargoed.test(text), stage + ' leaked an unreleased show');
}

async function listings(visitor, data, stage, expected, audit) {
    const ids = sorted(expected.keys());
    for (const [type, url] of Object.entries(data.pages)) {
        const response = await visitor.goto(url);
        assert.equal(response.status(), 200);
        const html = await visitor.content();
        privateContent(html, stage);
        if (audit) await audit(visitor, type, html);
        const sidebar = type === 'sidebar';
        const rows = await visitor.locator(sidebar ? '[data-sidebar-show]' : 'tr.gigpress-row').evaluateAll(nodes =>
            nodes.map(el => ({
                id: Number(el.dataset.showId || el.dataset.sidebarShow), theme: el.dataset.tourTheme,
                text: (el.closest('tbody') || el).innerText.replace(/\s+/g, ' ')
            })));
        assert.deepEqual(sorted(rows.map(row => row.id)), ids, type + ' exact IDs at ' + stage);
        for (const row of rows) {
            const ref = expected.get(row.id);
            if (!sidebar) assert.equal(row.theme, 'active');
            for (const value of [ref.room, ref.date, ref.expire, clock[ref.zone]]) {
                assert.ok(row.text.includes(value), type + ' #' + row.id + ' missing ' + value);
            }
        }
        if (sidebar) continue;
        const scripts = await visitor.locator('script[type="application/ld+json"]').allTextContents();
        const events = scripts.flatMap(s => [JSON.parse(s)].flat()).filter(event => event['@type'] === 'Event');
        assert.equal(events.length, expected.size);
        for (const [id, row] of expected) {
            const event = events.find(e => e.location.name === row.room);
            assert.ok(event, 'missing event for ' + row.room);
            assert.deepEqual([event.name, event.performers.name, event.startDate, event.endDate],
                [id === data.public ? artist : tour, artist, row.iso, row.endIso]);
            assert.equal(event.eventStatus === 'EventCancelled', row.status === 'cancelled');
        }
        if (type !== 'shortcode') continue;
        const tours = await visitor.locator('#gpv_transit_tour option').allTextContents();
        assert.deepEqual(tours, live(stage) ? ['All tours', tour] : ['All tours']);
        const venues = await visitor.locator('#gpv_transit_venue option').allTextContents();
        assert.deepEqual(venues.slice(1).sort(), [...expected.values()].map(e => e.room + ' — ' + e.city).sort());
        if (live(stage)) {
            await visitor.selectOption('#gpv_transit_tour', String(data.tour));
            await Promise.all([visitor.waitForNavigation(), visitor.locator('#gpv_transit').getByRole('button',
                { name: 'Apply filters' }).press('Enter')]);
            const selected = await visitor.locator('tr.gigpress-row').evaluateAll(els => els.map(el => +el.dataset.showId));
            assert.deepEqual(sorted(selected), sorted(data.ids), 'tour-only filter excludes public control');
        }
    }
}

function rss(text, expected) {
    const ids = [];
    for (const [, item] of text.matchAll(/<item>([\s\S]*?)<\/item>/g)) {
        const id = Number(item.match(/#show-(\d+)<\/guid>/)?.[1]);
        const ref = expected.get(id);
        assert.ok(ref && item.includes(ref.room) && item.includes(clock[ref.zone]), 'RSS show ' + id);
        assert.equal(Date.parse(item.match(/<pubDate>(.+)<\/pubDate>/)[1]), Date.parse(ref.iso));
        ids.push(id);
    }
    assert.deepEqual(sorted(ids), sorted(expected.keys()), 'RSS membership');
}

function calendar(text, route, expected) {
    const events = parseCalendar(text);
    const names = [...events.values()].map(event => event.summary);
    const titles = names.filter(name => name.startsWith(artist + ' at '));
    assert.deepEqual(titles.sort(), [...expected.values()].map(row => artist + ' at ' + row.room).sort(), route + ' membership');
    if (route === 'all' || route === 'stable') {
        assert.equal(events.size, 26 + 2 + 105 + expected.size, route + ' global membership');
        assert.deepEqual(names.filter(n => n.startsWith('Archive Trio at ') && n.endsWith(' Archive')),
            ['Archive Trio at Second Archive', 'Archive Trio at Third Archive'], route + ' history cap');
        assert.equal(names.filter(n => n === 'Archive Trio at Page Control').length, 105);
    } else assert.equal(events.size, expected.size);
    return events;
}

function compare(events, route, state, expected, prior, revised) {
    const identities = new Map();
    for (const [id, ref] of expected) {
        const saved = state.events[id];
        const uid = saved[fields[route]];
        const event = events.get(uid);
        assert.ok(event, route + ' missing show ' + id);
        assert.equal(event.summary, artist + ' at ' + ref.room, route + ' venue for show ' + id);
        assert.deepEqual([event.start, event.end, event.status, event.sequence, event.modified],
            [ref.start, ref.end, ref.status === 'cancelled' ? 'CANCELLED' : 'CONFIRMED', saved.sequence, saved.modified]);
        const previous = prior?.get(id);
        if (previous) {
            assert.ok(previous.uid === uid, route + ' UID changed for show ' + id);
            const changed = revised ? revised.has(id) :
                event.start !== previous.event.start || event.status !== previous.event.status;
            if (changed) assert.equal(event.sequence, previous.event.sequence + 1);
            else assert.ok(isDeepStrictEqual(event, previous.event), route + ' unexpected revision for show ' + id);
        }
        identities.set(id, {uid, event});
    }
    assert.equal(new Set([...identities.values()].map(row => row.uid)).size, expected.size);
    return identities;
}

async function downloads(visitor, data, stage, expected, {upcoming, filtered}) {
    const checks = new Set([data.public, data.cancel, data.private]);
    if (data.ids) {
        const selected = ['before', 'due'].includes(stage) ? data.ids : [data.ids[0], data.ids[5], data.ids[7]];
        selected.forEach(id => checks.add(id));
        const tourFeed = await feed(visitor, 'gigpress-ical-filtered&tour=' + data.tour, null, live(stage) ? 200 : 404);
        privateContent(tourFeed.text, stage);
        assert.equal(entries(tourFeed.text).length, expected.size - 1);
        if (live(stage)) {
            const events = parseCalendar(tourFeed.text);
            for (const id of data.ids) {
                const {uid, event} = filtered.get(id);
                assert.ok(isDeepStrictEqual(events.get(uid), event), 'tour subscription #' + id);
            }
        }
    }
    for (const id of checks) {
        const file = await feed(visitor, 'gigpress-ical&show_id=' + id);
        privateContent(file.text, stage);
        const events = parseCalendar(file.text);
        assert.equal(events.size, Number(expected.has(id)), 'individual download #' + id);
        const active = upcoming.get(id);
        if (active) assert.ok(isDeepStrictEqual(events.get(active.uid), active.event), 'individual calendar #' + id);
    }
    return checks.size;
}

// Read the actual body as well as asking the origin to revalidate. A 304 alone cannot prove membership.
async function representation(visitor, query, previous, changed) {
    const tag = previous?.etag;
    const result = await feed(visitor, query, changed && tag);
    assert.match(result.cache, /\bprivate\b/);
    assert.match(result.cache, /\bno-cache\b/);
    assert.match(result.cache, /\bmust-revalidate\b/);
    if (previous) {
        assert.equal(result.etag !== tag, changed, query + ' ETag transition');
        assert.equal(result.text !== previous.text, changed, query + ' body transition');
        if (changed) {
            const updated = await feed(visitor, query, tag, 200, 'HEAD');
            assert.equal(updated.etag, result.etag);
        }
    }
    for (const method of ['GET', 'HEAD']) {
        const unchanged = await feed(visitor, query, result.etag, 304, method);
        assert.equal(unchanged.etag, result.etag);
    }
    return result;
}

function observer(visitor, data, clients) {
    const queries = {
        all: 'gigpress-ical-all', stable: 'gigpress-ical-stable',
        upcoming: 'gigpress-ical&artist=' + data.artist,
        filtered: 'gigpress-ical-filtered&artist=' + data.artist,
        rss: 'gigpress&artist=' + data.artist
    };
    let previous, identities;
    const history = [];
    async function observe(stage) {
        const expected = reference(data, stage);
        const changed = ['due', 'move', 'cancel'].includes(stage);
        const current = {}, calendars = {};
        for (const [route, query] of Object.entries(queries)) {
            // Moving the site timezone can independently change unrelated shows following site time.
            const reset = stage === 'old' && ['all', 'stable'].includes(route);
            const result = await representation(visitor, query, reset ? null : previous?.[route], changed);
            current[route] = result;
            privateContent(result.text, stage);
            if (route === 'rss') rss(result.text, expected);
            else calendars[route] = calendar(result.text, route, expected);
        }
        const state = fixture('snapshot');
        assert.equal(state.cron, true);
        const next = {};
        for (const [route, events] of Object.entries(calendars)) {
            next[route] = compare(events, route, state, expected, identities?.[route]);
        }
        const files = await downloads(visitor, data, stage, expected, next);
        await listings(visitor, data, stage, expected);
        assert.equal((await visitor.goto(data.relatedUrl)).status(), 200);
        privateContent(await visitor.content(), stage);
        assert.deepEqual(await visitor.context().cookies(), []);
        const revised = [...next.filtered].filter(([id, row]) =>
            identities?.filtered.has(id)
            && identities.filtered.get(id).event.sequence !== row.event.sequence);
        assert.equal(revised.length, Number(['move', 'cancel'].includes(stage)));
        history.push({stage, clock: state.clock, shows: next.filtered.size, downloads: files, changes: revised.length,
            cancelled: [...next.filtered.values()].filter(row => row.event.status === 'CANCELLED').length});
        if (clients) await clients.observe(stage, [...expected].map(([id, row]) => ({
            artist, room: row.room, start: row.start, end: row.end, status: row.status,
            sequence: next.filtered.get(id).event.sequence
        })));
        previous = current;
        identities = next;
        console.error('Verified publication stage ' + stage);
    }
    async function cross() {
        assert.equal(fixture('cross').armed, true);
        const crossing = await feed(visitor, queries.all);
        assert.equal(crossing.etag, previous.all.etag);
        assert.ok(crossing.text === previous.all.text, 'a page of the in-flight response crossed the deadline');
        // Observe the next request with the previous tag, before any CLI or administrative warm-up.
        await observe('due');
        assert.ok(fixture('snapshot').pages >= 2, 'expected multiple calendar pages');
    }
    return { observe, cross, history, subscriptions: () => ({queries, previous, identities}) };
}

module.exports = { observer, representation, calendar, compare, listings, rss };
