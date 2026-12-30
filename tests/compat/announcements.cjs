'use strict';
// A fresh disposable site and two independent login contexts. Only the CLI fixture controls the request clock.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const { chromium } = require('playwright');
const session = JSON.parse(fs.readFileSync(process.argv[2], 'utf8'));
assert.equal(session.schema, 'gigpress-browser-session/v1');
assert.match(session.url, /^http:\/\/127\.0\.0\.1:\d+$/);
const base = session.url;
const shows = base + '/wp-admin/admin.php?page=gigpress-shows&scope=all';
const directory = shows + '&gp_announcements=1';
const capture = process.env.GIGPRESS_ANNOUNCEMENT_CAPTURE;
const errors = [];
const fixture = step => JSON.parse(execFileSync('bash', ['tests/compat/run.sh', 'browser-fixture',
    '--action', 'announcements', '--session', process.argv[2], '--step', step], {encoding: 'utf8'}));

async function submit(page, control) {
    await control.focus();
    await Promise.all([page.waitForNavigation({waitUntil: 'domcontentloaded'}), control.press('Enter')]);
}
async function account(browser, user, scripts) {
    const page = await browser.newPage({javaScriptEnabled: scripts, reducedMotion: 'reduce'});
    await page.route('**/*', route => route.request().url().startsWith(base + '/') ? route.continue() : route.abort());
    page.setDefaultTimeout(15000);
    page.on('pageerror', e => errors.push(e.message));
    await page.goto(base + '/wp-login.php');
    if (scripts) await page.locator('#user_login:focus').waitFor();
    await page.fill('#user_login', user);
    await page.fill('#user_pass', session.password);
    await Promise.all([page.waitForURL(/wp-admin/), page.locator('#wp-submit').press('Enter')]);
    return page;
}

async function layout(page, name, scripts, selector = '.gp-announcements') {
    const panel = page.locator(selector);
    const scan = scripts && process.env.GIGPRESS_ANNOUNCEMENT_AXE === '1';
    if (scan && !await page.evaluate(() => !!window.axe)) await page.addScriptTag({path: require.resolve('axe-core/axe.min.js')});
    const widths = process.env.GIGPRESS_ANNOUNCEMENT_LAYOUT === '1' ? [320, 375, 480, 600, 782, 783, 960, 1024, 1280] : [320, 1280];
    for (const width of widths) {
        await page.setViewportSize({width, height: 980});
        const problem = await panel.evaluate(el => {
            const out = [...el.querySelectorAll('input, button, select, a')].filter(item => item.offsetWidth
                && (item.getBoundingClientRect().right > document.documentElement.clientWidth + 1 || item.getBoundingClientRect().left < -1));
            return [el.scrollWidth - el.clientWidth, out.map(item => item.id || item.name || item.textContent)];
        });
        assert.ok(problem[0] <= 1 && problem[1].length === 0, name + ' overflow at ' + width + ' ' + JSON.stringify(problem));
        if (width !== 320 && width !== 1280) continue;
        if (scan) {
            const issues = await panel.evaluate(async el => (await window.axe.run(el, {
                runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']
            })).violations.map(item => [item.id, item.nodes.map(node => node.target)]));
            assert.deepEqual(issues, [], name + ' accessibility at ' + width + 'px, ' + JSON.stringify(issues));
        }
        if (capture && scripts) {
            await page.evaluate(() => window.scrollTo(0, 0));
            await page.screenshot({path: path.join(capture, name + '-' + width + '.png')});
        }
    }
}

const utc = value => Math.floor(Date.parse(value) / 1000);
const sorted = items => [...items].sort((a, b) => a - b);
const isoStart = index => {
    const day = new Date(Date.UTC(2027, 6, 12 + index)).toISOString().slice(0, 10);
    return day + 'T20:00:00' + ['+02:00', '+01:00', '-04:00'][index % 3];
};
const icalStart = index => new Date(isoStart(index)).toISOString().replaceAll(/[-:]/g, '').replace('.000', '');
const entries = text => text.replace(/\r\n[ \t]/g, '').split('BEGIN:VEVENT').slice(1).map(entry => entry.split('END:VEVENT')[0]);
const feed = async (visitor, query, previous, status = 200, method = 'GET') => {
    const headers = {'Accept-Encoding': 'identity'};
    if (previous) headers['If-None-Match'] = previous;
    const response = await visitor.request.fetch(base + '/?feed=' + query, {headers, method});
    assert.equal(response.status(), status, method + ' ' + query);
    const etag = response.headers().etag;
    if (status === 200) assert.ok(etag, query + ' ETag');
    const text = await response.text();
    if (method === 'HEAD' || status === 304) assert.equal(text, '');
    return {text, etag};
};

async function checkPages(visitor, data, indices) {
    for (const [type, url] of Object.entries(data.pages)) {
        const response = await visitor.goto(url);
        assert.equal(response.status(), 200);
        const rows = visitor.locator('tr.gigpress-row');
        assert.deepEqual(sorted(await rows.evaluateAll(items => items.map(el => Number(el.dataset.showId)))),
            sorted(indices.map(i => data.ids[i])), type + ' exact IDs');
        const scripts = await visitor.locator('script[type="application/ld+json"]').allTextContents();
        const events = scripts.flatMap(s => [JSON.parse(s)].flat()).filter(event => event['@type'] === 'Event');
        assert.deepEqual(events.map(event => event.startDate).sort(), indices.map(isoStart).sort(), type + ' exact event clocks');
        if (indices.length > 1) {
            assert.ok((await visitor.locator('body').innerText()).includes(data.marker + ' New Hall'));
            for (const [i, label] of ['Vienna time (UTC+02:00)', 'London time (UTC+01:00)', 'New York time (UTC−04:00)'].entries()) {
                const row = visitor.locator('tbody').filter({has: visitor.locator('[data-show-id="' + data.ids[i] + '"]')}).first();
                assert.ok((await row.innerText()).replace(/\s+/g, ' ').includes('20:00:00 ' + label), type + ' ' + label);
            }
        } else {
            assert.equal((await visitor.content()).includes(data.marker + ' tour'), false);
            assert.equal((await visitor.content()).includes(data.marker + ' New Hall'), false);
        }
    }
}

async function origin(visitor, data, visible, prior = {}) {
    const indices = visible ? [...Array(30).keys(), 32] : [32];
    const expected = indices.map(i => data.ids[i]);
    const artist = '&artist=' + data.artist;
    const tags = {};
    const rss = await feed(visitor, 'gigpress' + artist, prior.rss);
    tags.rss = rss.etag;
    assert.deepEqual(sorted(Array.from(rss.text.matchAll(/#show-(\d+)<\/guid>/g), m => Number(m[1]))), sorted(expected), 'RSS IDs');
    const calendars = {
        upcoming: ['gigpress-ical' + artist, 'regular_uid'],
        all: ['gigpress-ical-all', 'all_uid'],
        stable: ['gigpress-ical-stable', 'stable_uid'],
        filtered: ['gigpress-ical-filtered' + artist, 'all_uid']
    };
    const observed = {};
    for (const [name, [query]] of Object.entries(calendars)) {
        const result = await feed(visitor, query, prior[name]);
        tags[name] = result.etag;
        if (prior[name]) assert.notEqual(result.etag, prior[name]);
        const all = entries(result.text);
        if (name === 'all' || name === 'stable') assert.ok(all.length > 100, 'calendar pagination');
        observed[name] = all.filter(s => s.includes(data.marker));
        assert.equal(observed[name].length, expected.length, name + ' selected event count');
        await feed(visitor, query, result.etag, 304, 'HEAD');
    }
    const current = fixture('snapshot');
    assert.equal(current.cron, true);
    assert.equal(current.zone, 'Pacific/Auckland');
    for (const [name, [, field]] of Object.entries(calendars)) {
        const events = observed[name];
        const uids = events.map(e => e.match(/^UID:([^\r\n]+)/m)[1]);
        assert.equal(new Set(uids).size, expected.length);
        for (const index of indices) {
            const id = data.ids[index];
            const event = events[uids.indexOf(current.events[id][field])];
            assert.ok(event, name + ' missing #' + id);
            assert.ok(event.includes('DTSTART;VALUE=DATE-TIME:' + icalStart(index) + '\r\n'), name + ' clock #' + id);
            assert.ok(!event.includes('STATUS:CANCELLED'));
        }
    }
    const tour = await feed(visitor, 'gigpress-ical-filtered&tour=' + data.tour, null, visible ? 200 : 404);
    assert.equal(entries(tour.text).length, visible ? 30 : 0);
    for (const index of [0, 30, 31]) {
        const result = await feed(visitor, 'gigpress-ical&show_id=' + data.ids[index]);
        assert.equal(entries(result.text).length, visible && index === 0 ? 1 : 0, 'individual download');
    }
    await checkPages(visitor, data, indices);
    assert.deepEqual(await visitor.context().cookies(), []);
    return tags;
}

async function exportsAtCutoff(publisher, data, scripts, visible) {
    const indices = visible ? [...Array(30).keys(), 32] : [32];
    const button = name => publisher.getByRole('button', {name, exact: true});
    await publisher.goto(base + '/wp-admin/admin.php?page=gigpress-import-export');
    await publisher.selectOption('#gp-export-artist', {label: data.marker});
    if (!scripts) await submit(publisher, button('Apply filters'));
    const summary = publisher.locator('#gp-export-summary');
    const counts = 'matching shows: ' + indices.length + '. This export omits 3 matching drafts.';
    await summary.filter({hasText: counts}).waitFor();
    assert.equal((await summary.innerText()).includes('It also omits 30 scheduled shows.'), !visible);
    const download = async name => {
        const [file] = await Promise.all([publisher.waitForEvent('download'), button(name).press('Enter')]);
        return fs.readFileSync(await file.path(), 'utf8');
    };
    const zoned = await download('Download CSV with timezones');
    const rows = zoned.trimEnd().split('\r\n').slice(1);
    assert.equal(rows.length, indices.length);
    for (const index of indices) {
        const day = isoStart(index).slice(0, 10);
        const row = rows.find(line => line.startsWith('"' + day + '","20:00:00",'));
        assert.ok(row && row.includes('"' + data.marker + '"') && row.endsWith('"' + data.zones[index % 3] + '"'), day);
        assert.equal(row.includes(data.marker + ' New Hall'), index === 3);
    }
    await publisher.locator('[name=confirm_loss]').press('Space');
    assert.equal(await download('Download CSV'), zoned.replace(/,"(?:Show timezone|Europe\/Vienna|Europe\/London|America\/New_York)"\r\n/g, '\r\n'));
}

async function timeline(publisher, visitor, data, scripts) {
    assert.equal(fixture('old').at, utc('2027-07-01T08:00:00Z'));
    const quiet = await origin(visitor, data, false);
    assert.equal(fixture('before').at, utc('2027-07-02T07:59:59Z'));
    await feed(visitor, 'gigpress&artist=' + data.artist, quiet.rss, 304);
    await feed(visitor, 'gigpress-ical-all', quiet.all, 304);
    const before = await origin(visitor, data, false);
    await exportsAtCutoff(publisher, data, scripts, false);
    if (scripts) {
        assert.equal(fixture('cross').armed, true);
        const crossing = await feed(visitor, 'gigpress-ical-all');
        assert.equal(crossing.etag, before.all, 'an earlier request must finish with its own cutoff');
        // No CLI, admin, cron or warm-up request between the two feeds.
        const fresh = await feed(visitor, 'gigpress-ical-all', before.all);
        assert.equal(entries(fresh.text).filter(s => s.includes(data.marker)).length, 31, 'first fresh calendar after cutoff');
        const check = fixture('snapshot');
        assert.ok(check.pages >= 2, 'advanced server time during a multi-page feed');
        assert.equal(check.clock, utc('2027-07-02T08:00:00Z'));
    } else {
        assert.equal(fixture('due').at, utc('2027-07-02T08:00:00Z'));
        await checkPages(visitor, data, [...Array(30).keys(), 32]);
    }
    const after = await origin(visitor, data, true, before);
    assert.notEqual(after.rss, before.rss);
    await exportsAtCutoff(publisher, data, scripts, true);
    await publisher.goto(shows + '&gp_visibility=published&artist_id=' + data.artist + '&limit=50');
    assert.equal(await publisher.locator('.gp-show-row').count(), 31);
    await publisher.goto(directory);
    assert.equal(await publisher.locator('.gp-announcements .gp-bulk-row').filter({hasText: data.marker}).count(), 0);
    fixture('after');
    await feed(visitor, 'gigpress&artist=' + data.artist, after.rss, 304);
    await origin(visitor, data, true);
}

async function lifecycle(browser, scripts) {
    const data = fixture('seed');
    const { ids, artist, marker, changed } = data;
    const selected = ids.slice(0, 30);
    const organizer = await account(browser, 'browser-organizer', scripts);
    const publisher = await account(browser, session.admin_user, scripts);
    const visitor = await browser.newPage({javaScriptEnabled: false});
    await visitor.route('**/*', route => route.request().url().startsWith(base + '/') ? route.continue() : route.abort());
    const list = shows + '&sort=asc&artist_id=' + artist;
    const panel = publisher.locator('.gp-announcements');
    const click = name => submit(publisher, publisher.getByRole('button', {name, exact: true}));
    const title = async text => {
        assert.equal(await panel.locator('h1').count(), 1, (await publisher.locator('#wpbody-content').innerText()).slice(0, 210));
        assert.equal(await panel.locator('h1').innerText(), text);
    };
    const open = async () => {
        await publisher.goto(directory);
        const row = panel.locator('.gp-bulk-row').filter({hasText: marker});
        await submit(publisher, row.getByRole('button', {name: 'View announcement'}));
        await title('Scheduled announcement');
    };
    const setClock = async (date, time) => {
        await publisher.fill('[name=gp_announce_date]', date);
        await publisher.fill('[name=gp_announce_time]', time);
    };
    try {
        const original = fixture('snapshot');
        assert.equal(original.cron, true);
        assert.equal(original.clock, data.at);
        assert.equal(original.rows.length, 33);
        assert.equal(original.zone, 'Europe/Vienna');
        await organizer.goto(directory);
        assert.equal(await organizer.locator('.gp-announcements, [value=schedule-announcement], a[href*="gp_announcements="]').count(), 0);
        await publisher.goto(list + '&limit=10&gp_visibility=draft');
        await layout(publisher, 'shows', scripts, '.gp-admin-shows');
        for (let i = 0; i < 3; i++) {
            const checks = publisher.locator('.gp-show-row input[name="show_id[]"]');
            assert.deepEqual(await checks.evaluateAll(items => items.map(el => Number(el.value))), selected.slice(i * 10, i * 10 + 10));
            for (let j = 0; j < 10; j++) await checks.nth(j).press('Space');
            if (i < 2) await submit(publisher, publisher.locator('[name=gp_action][value="page-' + (i + 2) + '"]').first());
        }
        await click('Schedule announcement');
        await title('Schedule announcement');
        assert.match(await panel.innerText(), /30 shows selected/);
        assert.equal(await publisher.inputValue('[name=gp_announce_zone]'), 'Europe/Vienna');
        await layout(publisher, 'time', scripts);
        await setClock('2027-03-28', '02:30');
        await click('Review announcement');
        assert.match(await panel.getByRole('alert').innerText(), /does not exist/);
        assert.equal(await publisher.inputValue('[name=gp_announce_time]'), '02:30');
        await layout(publisher, 'gap', scripts);
        await setClock('2027-10-31', '02:30');
        await click('Review announcement');
        const radios = panel.getByRole('radio');
        assert.equal(await radios.count(), 2);
        assert.equal(await panel.locator('input:checked').count(), 0);
        assert.match(await panel.innerText(), /UTC\+02:00.*00:30 UTC[\s\S]*UTC\+01:00.*01:30 UTC/);
        await layout(publisher, 'overlap', scripts);
        await radios.nth(1).press('Space');
        await click('Review announcement');
        await title('Review announcement');
        assert.match(await panel.locator('.gp-announce-deadline').innerText(), /2027-10-31 01:30 UTC/);
        await click('Edit announcement time');
        await setClock('2027-07-01', '10:00');
        await click('Review announcement');
        await title('Review announcement');
        assert.match(await panel.innerText(), /Selected 30 · Included 30 · Skipped 0/);
        assert.deepEqual((await panel.locator('.gp-bulk-row h2').allTextContents()).map(s => Number(s.match(/^#([0-9]+)/)[1])), selected);
        assert.match(await panel.innerText(), /2027-07-01 10:00 Europe\/Vienna \(UTC\+02:00\) · 2027-07-01 08:00 UTC/);
        for (const zone of data.zones) assert.ok((await panel.innerText()).includes(zone));
        await layout(publisher, 'review', scripts);
        await click('Schedule 30 shows');
        await title('Announcement scheduled');
        await layout(publisher, 'result', scripts);
        await submit(publisher, panel.getByRole('link', {name: 'Pending announcements'}));
        await title('Pending announcements');
        await layout(publisher, 'directory', scripts);
        await publisher.goto(list + '&limit=50&gp_visibility=scheduled');
        assert.equal(await publisher.locator('.gp-show-row').count(), 30);
        assert.equal(await publisher.locator('.gp-show-row input[name="show_id[]"]').count(), 0);
        await organizer.goto(shows + '&view_show_id=' + ids[0]);
        await submit(organizer, organizer.getByRole('link', {name: 'Copy as draft for show #' + ids[0], exact: true}));
        assert.equal(await organizer.locator('[name=show_announcement], [name=show_announce_at], #show_id, button[value=publish]').count(), 0);
        await submit(organizer, organizer.locator('.gp-entry-savebar [value=draft]'));
        const copied = fixture('snapshot').rows;
        assert.equal(copied.length, 34);
        assert.equal(copied[33].show_publication, 'draft');
        assert.equal(copied[33].show_announcement, '');
        assert.equal(copied[33].show_announce_at, '0');
        await open();
        await layout(publisher, 'pending', scripts);
        await click('Change show #' + ids[3]);
        await title('Change scheduled show');
        await publisher.selectOption('[name="gp_modes[show_venue_id]"]', 'set');
        await publisher.selectOption('[name="gp_values[show_venue_id]"]', String(changed));
        await layout(publisher, 'edit', scripts);
        await click('Review changes');
        await title('Review scheduled show changes');
        assert.match(await panel.innerText(), /New Hall/);
        assert.ok((await panel.locator('.gp-bulk-row h2').first().innerText()).startsWith('#' + ids[3] + ' ·'));
        assert.ok((await panel.innerText()).includes('Changing show #' + ids[3] + ' · 30 scheduled shows'));
        await layout(publisher, 'changes', scripts);
        await click('Confirm changes');
        await title('Scheduled show updated');
        await open();
        await click('Postpone announcement');
        await title('Postpone announcement');
        await click('Review postponement');
        assert.match(await panel.getByRole('alert').innerText(), /later/);
        await setClock('2027-07-02', '10:00');
        await click('Review postponement');
        await title('Review postponement');
        assert.match(await panel.innerText(), /2027-07-01 08:00 UTC[\s\S]*2027-07-02 08:00 UTC/);
        await layout(publisher, 'postpone', scripts);
        await click('Confirm postponement');
        await title('Announcement postponed');
        await publisher.goto(shows + '&view_show_id=' + ids[30]);
        await publisher.locator('#gp-select-show-' + ids[30]).press('Space');
        await click('Schedule announcement');
        await setClock('2027-07-03', '10:00');
        await click('Review announcement');
        await click('Schedule 1 show');
        await title('Announcement scheduled');
        await publisher.goto(directory);
        await submit(publisher, panel.locator('.gp-bulk-row').filter({hasText: '#' + ids[30] + ' ·'}).getByRole('button', {name: 'View announcement'}));
        await click('Cancel announcement');
        await title('Cancel announcement');
        assert.match(await panel.innerText(), /private as drafts/);
        await layout(publisher, 'cancel', scripts);
        await click('Confirm cancellation');
        await title('Announcement cancelled');
        const current = fixture('snapshot');
        for (const [index, row] of current.rows.slice(0, 33).entries()) {
            const before = original.rows[index];
            const expected = {...before};
            if (index < 30) {
                expected.show_publication = 'scheduled';
                expected.show_announce_at = String(Date.parse('2027-07-02T08:00:00Z') / 1000);
                expected.show_announcement = current.rows[0].show_announcement;
                assert.match(expected.show_announcement, /^[0-9a-f]{32}$/);
                if (index === 3) expected.show_venue_id = String(changed);
            } else if (index === 30) expected.show_announcement = row.show_announcement;
            assert.deepEqual(row, expected, 'Unexpected edit to show ' + ids[index]);
        }
        await timeline(publisher, visitor, data, scripts);
        assert.deepEqual(fixture('snapshot').rows, current.rows, 'fresh reads must not mutate show rows');
        assert.deepEqual(errors, []);
    } finally {
        await Promise.all([organizer, publisher, visitor].map(page => page.context().close()));
    }
}

(async () => {
    const browser = await chromium.launch({executablePath: process.env.CHROMIUM_PATH});
    try {
        for (const scripts of [true, false]) await lifecycle(browser, scripts);
    } finally { await browser.close(); }
    console.log('PASS: scheduled announcement review, changes, postponement and cancellation with and without scripts');
    console.log('PASS: 30 international dates, fresh origin boundary, paged feeds and independent controls with WP-Cron disabled');
})().catch(error => { console.error(error); process.exitCode = 1; });
