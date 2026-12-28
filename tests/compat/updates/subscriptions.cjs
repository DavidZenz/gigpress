'use strict';
// Capture public output at 2.8.0, after the rejected update and on the verified candidate.
const assert = require('node:assert/strict');
const { isDeepStrictEqual } = require('node:util');
const { readCalendar } = require('../tour-calendars.cjs');

const routes = (base, artist) => ({
    upcoming: base + '/?feed=gigpress-ical',
    all: base + '/?feed=gigpress-ical-all',
    stable: base + '/?feed=gigpress-ical-stable',
    filtered: base + '/?feed=gigpress-ical-filtered&artist=' + artist
});
const fields = { upcoming: 'regular_uid', all: 'all_uid', stable: 'stable_uid', filtered: 'all_uid' };

function subscriptions(visitor, base, site) {
    const { artist, events } = JSON.parse(site('identities'));
    assert.ok(Number.isInteger(artist) && artist > 0);
    const urls = routes(base, artist);
    const originals = {};
    let reads = 0;
    const unique = new Set();
    assert.equal(events.length, 26);
    return async () => {
        for (const [route, url] of Object.entries(urls)) {
            const feed = await readCalendar(visitor, url);
            assert.equal(feed.size, events.length, route + ' membership');
            for (const row of events) {
                const uid = row[fields[route]];
                // Historical UIDs may contain an address. Never include the raw maps in a failure.
                assert.ok(feed.has(uid), route + ' lost an existing show');
                unique.add(uid);
                const event = feed.get(uid);
                assert.equal(event.sequence, row.sequence);
                assert.equal(event.modified, row.modified);
                assert.equal(event.status, 'CONFIRMED');
                assert.equal(event.start, row.start);
                assert.equal(event.end || '', row.end);
            }
            if (!originals[route]) originals[route] = feed;
            assert.ok(isDeepStrictEqual(feed, originals[route]), route + ' changed through upgrade');
            assert.ok(isDeepStrictEqual(await readCalendar(visitor, url), feed), route + ' changed on repeat');
            reads += 2;
        }
        assert.equal(unique.size, 78);
        return { ...Object.fromEntries(Object.entries(originals).map(([k, v]) => [k, v.size])),
            distinct: unique.size, reads };
    };
}

module.exports = { subscriptions, routes, fields };
