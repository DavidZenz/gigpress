'use strict';
// A single set of IDs from 2.8.0 through the native update and every subsequent edit.
const assert = require('node:assert/strict');
const { isDeepStrictEqual } = require('node:util');
const { readCalendar } = require('../tour-calendars.cjs');
const { routes, fields } = require('./subscriptions.cjs');
const { expected, year, moves, marker, stages } = require('./tour-data.cjs');

async function submit(page, name, role = 'button') {
    const [response] = await Promise.all([page.waitForNavigation({ waitUntil: 'load' }),
        page.getByRole(role, { name, exact: true }).first().press('Enter')]);
    assert.equal(response.status(), 200, name);
    assert.doesNotMatch(page.url(), /gp_record|gp_input|gp_dates|gp_bulk=|gp_move=|review_token|_wpnonce/);
}

async function schedule(page, admin, fixture) {
    await page.goto(admin + 'gigpress/gigpress.php');
    await submit(page, 'Multiple dates', 'link');
    const field = key => page.locator('#gp-dates-' + key);
    const rows = expected('baseline');
    await field('show_artist_id').selectOption(String(fixture.artist));
    await field('show_venue_id').selectOption(String(fixture.venues[0]));
    await field('show_tour_id').selectOption(String(fixture.tour));
    await page.locator('summary').filter({ hasText: 'Tickets and other details' }).press('Enter');
    await field('show_notes').fill(marker);
    await field('length').fill('2');
    await field('dates').fill(rows.map(r => r.date).join('\n'));
    await field('clock').fill(rows[0].clock);
    await submit(page, 'Review dates');
    for (let i = 1; i < rows.length; i++) {
        await submit(page, 'Change #' + (i + 1));
        await field('venue').selectOption(String(fixture.venues[i]));
        await field('clock').fill(rows[i].clock === '00:00:01' ? '' : rows[i].clock);
        await submit(page, 'Update review');
    }
    await submit(page, 'Create 12 shows');
    assert.match(await page.locator('.gp-dates').innerText(), /Saved 12 · Skipped 0 · Failed 0/);
    const ids = await page.locator('.gp-dates-rows li a').evaluateAll(links =>
        links.map(a => Number(new URL(a.href).searchParams.get('show_id'))));
    assert.equal(ids.length, 12);
    assert.equal(new Set(ids).size, 12);
    assert.ok(ids.every(id => Number.isInteger(id) && id > 0));
    return ids;
}

async function listings(visitor, base, pages, ids, rows) {
    for (const [type, url] of Object.entries(pages)) {
        assert.equal(new URL(url).origin, base);
        assert.equal((await visitor.goto(url)).status(), 200);
        assert.equal(await visitor.locator('.wp-block-gigpress-shows').count(), Number(type === 'block'));
        const visible = await visitor.locator('tr.gigpress-row').evaluateAll(list => list.map(el => {
            const info = el.nextElementSibling;
            const time = [...info.querySelectorAll('.gigpress-info-item')].find(item =>
                item.querySelector('.gigpress-info-label')?.textContent.trim() === 'Time:');
            return { id: Number(el.dataset.showId), info: Number(info.dataset.showId),
                date: el.querySelector('.gigpress-date').textContent.trim().replace(/\s+[–-]\s+/g, ' - '),
                status: el.querySelector('.gigpress-event-status')?.textContent.trim() || '',
                time: time?.textContent.trim() || '' };
        }));
        assert.deepEqual(visible.map(r => r.id).sort(), [...ids].sort());
        for (const entry of visible) {
            const ref = rows[ids.indexOf(entry.id)];
            assert.equal(entry.info, entry.id);
            assert.ok(entry.date.includes(ref.date + ' - ' + ref.last), type + ' date ' + entry.date);
            assert.equal(entry.status, ref.status === 'cancelled' ? 'Cancelled' : '');
            if (ref.clock === '00:00:01') assert.equal(entry.time, '');
            else if (!ref.zone) assert.equal(entry.time, 'Time: ' + ref.clock + '.');
            else {
                const city = ref.zone.split('/').pop().replaceAll('_', ' ');
                assert.ok(entry.time.startsWith('Time: ' + ref.clock + ' ' + city), type + ' clock ' + entry.time);
            }
        }
    }
}

function observer({ visitor, base, site }, fixture, ids, clients) {
    const urls = routes(base, fixture.artist);
    const history = [];
    let original, previous;
    async function observe(stage) {
        assert.equal(stages[history.length], stage);
        const ref = expected(stage);
        const feeds = {};
        for (const [route, url] of Object.entries(urls)) {
            const live = feeds[route] = await readCalendar(visitor, url);
            assert.equal(live.size, route === 'filtered' ? 12 : 38, route + ' membership at ' + stage);
            assert.ok(isDeepStrictEqual(live, await readCalendar(visitor, url)), route + ' changed on reread');
        }
        const data = JSON.parse(site('journey-rows'));
        assert.equal(data.length, ids.length);
        const uids = data.map(row => row.uids);
        if (!original) original = uids;
        assert.ok(isDeepStrictEqual(original, uids), 'A saved tour UID changed at ' + stage);
        for (const [index, raw] of data.entries()) {
            const { uids: unused, ...saved } = raw;
            const { start, end, ...values } = ref[index];
            assert.deepEqual(saved, { ...values, id: ids[index], venue: fixture.venues[index],
                artist: fixture.artist, tour: fixture.tour });
        }
        let changes = 0;
        for (const [route, feed] of Object.entries(feeds)) {
            const members = new Set(original.map(meta => meta[fields[route]]));
            assert.equal(members.size, 12);
            for (const [index, row] of ref.entries()) {
                const uid = original[index][fields[route]];
                const event = feed.get(uid), last = previous?.[route].get(uid);
                assert.ok(event, route + ' lost show ' + ids[index] + ' at ' + stage);
                assert.equal(event.start, row.start);
                assert.equal(event.end, row.end);
                assert.equal(event.status, row.status === 'cancelled' ? 'CANCELLED' : 'CONFIRMED');
                const changed = last && (last.start !== row.start || last.end !== row.end || last.status !== event.status);
                if (changed) {
                    assert.equal(event.sequence, last.sequence + 1);
                    if (route === 'filtered') changes++;
                } else if (last) assert.deepEqual(event, last);
            }
            if (previous) for (const [uid, event] of feed) {
                if (!members.has(uid)) assert.deepEqual(previous[route].get(uid), event, 'Unselected show changed');
            }
        }
        await listings(visitor, base, fixture.pages, ids, ref);
        const counts = { zoned: 9, edit: 1, editUndo: 1, move: 3, moveUndo: 3, cancel: 1, cancelUndo: 1 };
        assert.equal(changes, counts[stage] || 0);
        history.push({ stage, changes, cancelled: ref.filter(row => row.status === 'cancelled').length });
        if (clients) await clients.observe(stage, ref.map((row, i) => ({
            room: row.room, start: row.start, end: row.end, status: row.status,
            sequence: feeds.filtered.get(original[i].all_uid).sequence
        })));
        previous = feeds;
        console.error('Verified tour step ' + stage);
    }
    return { observe, history };
}

async function applyDefaults(page, admin, fixture) {
    const { venueForm } = require('../timezones.cjs');
    for (const [i, row] of expected('zoned').entries()) {
        if (row.zone) await venueForm(page,
            admin + 'gigpress-venues&gpaction=edit&venue_id=' + fixture.venues[i], '', row.zone);
    }
}

async function select(page, admin, ids, command) {
    await page.goto(admin + 'gigpress-shows&scope=all&limit=300&gp_from=' + year + '-03-01&gp_through=' + year + '-12-20');
    for (const id of ids) await page.locator('#gp-select-show-' + id).press('Space');
    await submit(page, command);
}

async function change(page, admin, ids, field, value, count) {
    await select(page, admin, ids, 'Edit selected shows');
    await page.locator('[name="gp_modes[' + field + ']"]').selectOption('set');
    await page.locator('[name="gp_values[' + field + ']"]').selectOption(value);
    await submit(page, 'Review changes');
    await submit(page, 'Confirm changes');
    const status = await page.locator('.gp-bulk').getByRole('status').innerText();
    assert.ok(status.includes('Changed ' + count + ' · Unchanged ' + (ids.length - count) + ' · Conflicts 0 · Failed 0'), status);
}

async function undo(page, count = 1) {
    await submit(page, count === 1 ? 'Undo changes' : 'Undo rescheduling');
    const status = await page.locator(count === 1 ? '.gp-bulk' : '.gp-move').getByRole('status').innerText();
    assert.ok(status.includes('Restored ' + count + ' · Undo skipped 0 · Undo failed 0'), status);
}

async function revisions(page, admin, ids, observe) {
    await change(page, admin, [ids[3]], 'show_timezone', 'America/New_York', 1);
    await observe('edit');
    await undo(page);
    await observe('editUndo');

    await select(page, admin, moves.map(i => ids[i]), 'Reschedule selected shows');
    await page.getByLabel('Number of days').fill('2');
    await submit(page, 'Preview dates');
    await submit(page, 'Move 3 shows');
    assert.match(await page.locator('.gp-move').getByRole('status').innerText(), /Moved 3 · Skipped 0 · Failed 0/);
    await observe('move');
    await undo(page, 3);
    await observe('moveUndo');

    await change(page, admin, [ids[4]], 'show_status', 'cancelled', 1);
    await observe('cancel');
    await undo(page);
    await observe('cancelUndo');
}

async function journey(input) {
    const { page, base, site, upgrade, candidate, visitor } = input;
    const { source: previous, target } = candidate;
    const admin = base + '/wp-admin/admin.php?page=';
    const fixture = JSON.parse(site('journey-prepare'));
    assert.equal(fixture.version, previous);
    const ids = await schedule(page, admin, fixture);
    const clients = require('../calendar/clients.cjs').open({ visitor, url: routes(base, fixture.artist).filtered });
    try {
        const { observe, history } = observer(input, fixture, ids, clients);
        await observe('baseline');
        await upgrade();
        assert.equal(site('journey-verify'), target);
        await observe('upgrade');
        await applyDefaults(page, admin, fixture);
        await observe('defaults');
        // Naming Kathmandu changes a stored setting while keeping its +05:45 instant.
        await change(page, admin, ids, 'show_timezone', 'venue', 10);
        await observe('zoned');
        const transfer = await require('./transfer.cjs').send(page, admin, input.file);
        await observe('transfer');
        await revisions(page, admin, ids, observe);
        assert.deepEqual(history.map(entry => entry.stage), stages);
        const result = { ...candidate, year, shows: ids.length, history, transfer };
        clients?.save(result);
        return result;
    } finally {
        await clients?.close();
    }
}

module.exports = { journey };
