'use strict';
// Run after the existing visitor, scheduling and timezone checks on a disposable installed site.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');
const { readCalendar } = require('./tour-calendars.cjs');
const { addVenue, venueForm } = require('./timezones.cjs');
const session = JSON.parse(fs.readFileSync(process.argv[2], 'utf8'));
assert.equal(session.schema, 'gigpress-browser-session/v1');
assert.match(session.url, /^http:\/\/127\.0\.0\.1:\d+$/);
const base = session.url;
const admin = base + '/wp-admin/admin.php?page=';
const named = (page, name, role = 'button') => page.getByRole(role, { name, exact: true });
const dates = (page, key) => page.locator('#gp-dates-' + key);

async function submit(page, name, role) {
    const [response] = await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), named(page, name, role).first().press('Enter')]);
    assert.equal(response.status(), 200, name);
    assert.doesNotMatch(page.url(), /gp_record|gp_input|gp_dates|gp_bulk=|gp_move=|review_token|confirm_loss|_wpnonce/);
}

async function layout(page, selector, scripts, step) {
    const size = page.viewportSize();
    const widths = process.env.GIGPRESS_TOUR_LAYOUT ? [320, 375, 600, 782, 783, 1024, 1280] : [size.width];
    for (const width of widths) {
        await page.setViewportSize({ width, height: 980 });
        const issues = await page.locator(selector).evaluate(panel => {
            const issues = [];
            if (panel.scrollWidth > panel.clientWidth + 1 || panel.getBoundingClientRect().right > innerWidth + 1) issues.push('panel');
            const ids = [...panel.querySelectorAll('[id]')].map(e => e.id);
            if (new Set(ids).size !== ids.length) issues.push('duplicate id');
            for (const el of panel.querySelectorAll('input:not([type=hidden]), select, textarea, button, summary, a')) {
                const r = el.getBoundingClientRect();
                if (r.height && (r.left < -1 || r.right > innerWidth + 1)) issues.push(el.id || el.name || el.textContent);
                if (el.matches('select,input[type=checkbox]') && !el.labels.length) issues.push('unlabelled ' + el.name);
            }
            return issues;
        });
        assert.deepEqual(issues, [], selector + ' at ' + width + 'px ' + JSON.stringify(issues));
        if (scripts && process.env.GIGPRESS_TOUR_AXE && [320, 1280].includes(width)) {
            if (!await page.evaluate(() => Boolean(window.axe))) await page.addScriptTag({ path: require.resolve('axe-core/axe.min.js') });
            const issues = await page.evaluate(async root => {
                const result = await window.axe.run(root, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] });
                return result.violations.map(v => [v.id, v.nodes.map(n => n.target)]);
            }, selector);
            assert.deepEqual(issues, [], selector + ' ' + JSON.stringify(issues));
        }
    }
    await page.setViewportSize(size);
    if (process.argv[3]) await page.locator(selector).screenshot({ path: path.join(process.argv[3], step + (scripts ? '-desktop' : '-native') + '.png') });
}

async function schedule(page, scripts, ny, london) {
    await page.goto(admin + 'gigpress/gigpress.php');
    await submit(page, 'Multiple dates', 'link');
    await dates(page, 'show_artist_id').selectOption('1');
    await dates(page, 'show_venue_id').selectOption(ny);
    await dates(page, 'show_tour_id').selectOption('1');
    assert.equal(await dates(page, 'timezone').inputValue(), 'venue');
    await dates(page, 'dates').fill('2027-03-13\n2027-03-27\n2027-07-14\n2027-07-19');
    await dates(page, 'clock').fill('02:30:17');
    await dates(page, 'length').fill('2');
    await layout(page, '.gp-dates', scripts, 'entry');
    await submit(page, 'Review dates');
    const rows = page.locator('.gp-dates-rows li');
    assert.match(await rows.nth(0).innerText(), /does not exist on 2027-03-14 in America\/New_York/);
    assert.match(await rows.nth(1).innerText(), /2027-03-28 06:30:17 UTC/);
    assert.equal(await named(page, 'Create 4 shows').count(), 0);
    await submit(page, 'Change #1');
    assert.match(await page.locator('.gp-dates').innerText(), /does not exist on 2027-03-14 in America\/New_York/);
    await dates(page, 'venue').focus();
    await page.keyboard.press('Tab');
    assert.ok(await dates(page, 'timezone').evaluate(el => el === document.activeElement));
    await page.keyboard.press('Tab');
    assert.ok(await dates(page, 'clock').evaluate(el => el === document.activeElement));
    await layout(page, '.gp-dates', scripts, 'change');
    await dates(page, 'clock').fill('20:00:17');
    await submit(page, 'Update review');
    await submit(page, 'Change #3');
    await dates(page, 'venue').selectOption(london);
    await dates(page, 'clock').fill('20:00:17');
    await submit(page, 'Update review');
    await submit(page, 'Change #4');
    await dates(page, 'timezone').selectOption('');
    await dates(page, 'clock').fill('');
    await submit(page, 'Update review');
    assert.match(await rows.nth(0).innerText(), /2027-03-14 01:00:17 UTC.*2027-03-15 00:00:17 UTC/s);
    assert.match(await rows.nth(2).innerText(), /Europe\/London.*2027-07-14 19:00:17 UTC/s);
    assert.match(await rows.nth(3).innerText(), /WordPress site time.*Time not specified/s);
    await layout(page, '.gp-dates', scripts, 'schedule');
    await submit(page, 'Create 4 shows');
    assert.match(await page.locator('.gp-dates').innerText(), /Saved 4 · Skipped 0 · Failed 0/);
    const links = await rows.locator('a').evaluateAll(list => list.map(link => link.href));
    assert.equal(new Set(links).size, 4);
    return links;
}

async function select(page, ids, command) {
    await page.goto(admin + 'gigpress-shows&scope=all&limit=300&gp_from=2027-03-13&gp_through=2027-07-23');
    for (const id of ids) await page.locator('#gp-select-show-' + id).press('Space');
    await submit(page, command);
}

async function editAndMove(page, scripts, links, ny) {
    const ids = links.map(link => new URL(link).searchParams.get('show_id'));
    // Follow the same London event on the original subscription after each reviewed write.
    const feed = base + '/?feed=gigpress-ical-filtered&artist=1';
    const original = await readCalendar(page, feed);
    const uid = [...original.keys()].find(value => value.startsWith('show-' + ids[2] + '@'));
    assert.ok(uid, 'Missing London event before the bulk edit');
    async function checkEvent(step, start, end) {
        const events = await readCalendar(page, feed);
        const event = events.get(uid);
        assert.ok(event, 'Lost the original London UID after edit ' + step);
        assert.equal(events.size, original.size);
        assert.equal(event.sequence, original.get(uid).sequence + step);
        assert.equal(event.start, start);
        assert.equal(event.end, end);
        assert.equal(event.status, 'CONFIRMED');
    }
    await checkEvent(0, '20270714T190017Z', '20270715T190017Z');
    await select(page, ids, 'Edit selected shows');
    const mode = page.locator('[name="gp_modes[show_timezone]"]');
    assert.equal(await mode.inputValue(), 'keep');
    await page.locator('[name="gp_modes[show_venue_id]"]').selectOption('set');
    await page.locator('[name="gp_values[show_venue_id]"]').selectOption(ny);
    await layout(page, '.gp-bulk', scripts, 'edit');
    await submit(page, 'Review changes');
    const bulk = page.locator('.gp-bulk');
    assert.match(await bulk.innerText(), /Will change 1 · Unchanged 3 · Conflicts 0/);
    assert.match(await bulk.innerText(), /Europe\/London.*2027-07-14 19:00:17 UTC/s);
    await submit(page, 'Edit choices');
    await mode.selectOption('set');
    await page.locator('[name="gp_values[show_timezone]"]').selectOption('venue');
    await submit(page, 'Review changes');
    assert.match(await bulk.innerText(), /Will change 2 · Unchanged 2 · Conflicts 0/);
    assert.match(await bulk.innerText(), /New value — America\/New_York.*2027-07-15 00:00:17 UTC/s);
    await layout(page, '.gp-bulk', scripts, 'bulk');
    await submit(page, 'Confirm changes');
    assert.match(await bulk.getByRole('status').innerText(), /Changed 2 · Unchanged 2 · Conflicts 0 · Failed 0/);
    await checkEvent(1, '20270715T000017Z', '20270716T000017Z');
    await submit(page, 'Undo changes');
    assert.match(await bulk.getByRole('status').innerText(), /Restored 2 · Undo skipped 0 · Undo failed 0/);
    await checkEvent(2, '20270714T190017Z', '20270715T190017Z');
    await select(page, ids, 'Reschedule selected shows');
    await page.getByLabel('Number of days').fill('1');
    await submit(page, 'Preview dates');
    const move = page.locator('.gp-move');
    assert.match(await move.innerText(), /Will move 4 · Will skip 0/);
    assert.match(await move.innerText(), /2027-03-28 02:30:17.*2027-03-28 06:30:17 UTC/s);
    await layout(page, '.gp-move', scripts, 'move');
    await submit(page, 'Move 4 shows');
    assert.match(await move.getByRole('status').innerText(), /Moved 4 · Skipped 0 · Failed 0/);
    await checkEvent(3, '20270715T190017Z', '20270716T190017Z');
    await submit(page, 'Undo rescheduling');
    assert.match(await move.getByRole('status').innerText(), /Restored 4 · Undo skipped 0 · Undo failed 0/);
    await checkEvent(4, '20270714T190017Z', '20270715T190017Z');
    // Check both restored instants against fixed UTC expectations, independent of the browser and site zones.
    const expected = [
        ['2027-03-14 01:00:17', '2027-03-15 00:00:17'],
        ['2027-03-27 06:30:17', '2027-03-28 06:30:17'],
        ['2027-07-14 19:00:17', '2027-07-15 19:00:17'],
        []
    ];
    for (const [index, zone] of ['America/New_York', 'America/New_York', 'Europe/London', ''].entries()) {
        await page.goto(links[index]);
        assert.equal(await page.inputValue('#show_timezone'), zone);
        assert.equal(await page.inputValue('#show_date'), ['2027-03-13', '2027-03-27', '2027-07-14', '2027-07-19'][index]);
        assert.equal(await page.inputValue('#show_end_date'), ['2027-03-14', '2027-03-28', '2027-07-15', '2027-07-20'][index]);
        const text = await page.locator('#gp-time-preview').innerText();
        assert.deepEqual([...text.matchAll(/Calendar ([\d-]+ [\d:]+) UTC/g)].map(hit => hit[1]), expected[index]);
        if (zone) assert.equal(await page.inputValue('#gp_sec'), '17');
        else assert.match(text, /Time not specified/);
    }
}

async function download(page, name) {
    const [file] = await Promise.all([page.waitForEvent('download'), named(page, name).press('Enter')]);
    assert.equal(await file.failure(), null);
    return fs.readFileSync(await file.path(), 'utf8');
}

async function csv(page, scripts, suffix) {
    await page.goto(admin + 'gigpress-import-export');
    await layout(page, '.gp-import-panel', scripts, 'import');
    const template = await download(page, 'Download 24-column template with timezones');
    const classic = await download(page, 'Download blank CSV template');
    assert.equal(template, classic.trimEnd() + ',"Show timezone"\r\n');
    const artist = 'Transfer ' + suffix;
    const source = ['Artist;Venue;City;Country;Show date;Show time;Show timezone',
        artist + ';Transfer;London;UK;2027-07-14;20:00;Europe/London',
        artist + ';Transfer;London;UK;2027-07-15;20:00;site',
        artist + ';Transfer;London;UK;2027-07-14;20:00;UTC',
        artist + ';Transfer;London;UK;2027-07-16;20:00;Invalid/City'].join('\n');
    assert.ok(await page.getByRole('radio', { name: 'Import as drafts' }).isChecked());
    await page.getByRole('radio', { name: 'Publish immediately' }).check();
    await page.locator('#gp-import-file').setInputFiles({ name: 'tour.csv', mimeType: 'text/csv', buffer: Buffer.from(source) });
    await submit(page, 'Map custom CSV');
    assert.equal(await page.inputValue('#gp-map-6'), 'Show timezone');
    await page.selectOption('#gp-date-format', 'YYYY-MM-DD');
    await submit(page, 'Review mapped shows');
    const text = await page.locator('#gp-import-review').innerText();
    assert.match(text, /2 ready · 2 skipped/);
    assert.match(text, /2027-07-14 19:00:00 UTC/);
    assert.match(text, /Row 4 · Conflict/);
    assert.match(text, /Row 5 · Invalid/);
    await layout(page, '#gp-import-review', scripts, 'mapped');
    await submit(page, 'Import and publish selected rows');
    assert.match(await page.locator('.gp-csv-result-counts').innerText(), /^2 imported/);
    const warning = page.locator('#gp-export-warning');
    const ack = page.locator('[name=confirm_loss]');
    const filter = page.locator('#gp-export-artist');
    if (scripts) {
        await ack.press('Space');
        assert.equal(await ack.isChecked(), true);
        const updated = page.waitForResponse(r => r.url().endsWith('admin-ajax.php') &&
            new URLSearchParams(r.request().postData()).get('action') === 'gigpress_export_preview');
        await filter.selectOption({ label: artist });
        assert.ok((await updated).ok());
        await page.waitForFunction(() => document.getElementById('gp-export-warning').textContent.includes('from 1 show.'));
    } else {
        await filter.selectOption({ label: artist });
        await submit(page, 'Apply filters');
    }
    assert.equal(await ack.isChecked(), false);
    assert.match(await warning.innerText(), /drop the named timezone from 1 show\./);
    await named(page, 'Download CSV with timezones').focus();
    await page.keyboard.press('Tab');
    assert.ok(await ack.evaluate(el => el === document.activeElement));
    await page.keyboard.press('Tab');
    assert.ok(await named(page, 'Download CSV').evaluate(el => el === document.activeElement));
    await layout(page, '.gp-export-panel', scripts, 'export');
    // A native submit without the acknowledgment must retain the filters and offer a way back.
    await submit(page, 'Download CSV');
    assert.equal(new URL(page.url()).searchParams.get('export_notice'), 'timezone');
    assert.match(await page.locator('.gp-csv-download [role=alert]').innerText(), /Choose the 24-column file/);
    assert.equal(await filter.locator('option:checked').innerText(), artist);
    assert.equal(await ack.isChecked(), false);
    const extended = await download(page, 'Download CSV with timezones');
    assert.ok(extended.startsWith(template));
    const data = extended.trimEnd().split('\r\n');
    assert.equal(data.length, 3);
    assert.match(data[1], /,"site"$/);
    assert.match(data[2], /,"Europe\/London"$/);
    await ack.press('Space');
    const legacy = await download(page, 'Download CSV');
    assert.ok(legacy.startsWith(classic));
    assert.equal(legacy, data.map(r => r.slice(0, r.lastIndexOf(','))).join('\r\n') + '\r\n');
}

async function exercise(browser, scripts) {
    const context = await browser.newContext({ javaScriptEnabled: scripts, acceptDownloads: true, reducedMotion: 'reduce',
        timezoneId: 'Pacific/Auckland', viewport: { width: scripts ? 1280 : 320, height: 980 } });
    context.setDefaultTimeout(25000);
    await context.route('**/*', route => route.request().url().startsWith(base + '/') ? route.continue() : route.abort());
    const page = await context.newPage();
    const errors = [];
    page.on('pageerror', e => errors.push(e.message));
    try {
        await page.goto(base + '/wp-login.php');
        if (scripts) await page.locator('#user_login:focus').waitFor();
        await page.fill('#user_login', session.admin_user);
        await page.fill('#user_pass', session.password);
        await Promise.all([page.waitForURL(/wp-admin/), page.locator('#wp-submit').press('Enter')]);
        const suffix = Date.now().toString(36);
        const ny = await addVenue(page, base, 'A1 East ' + suffix);
        const london = await addVenue(page, base, 'A1 West ' + suffix, 'London', 'UK');
        await venueForm(page, london.href, 'America/New_York', 'Europe/London');
        const id = ny.searchParams.get('venue_id');
        const links = await schedule(page, scripts, id, london.searchParams.get('venue_id'));
        await editAndMove(page, scripts, links, id);
        await csv(page, scripts, suffix);
        assert.deepEqual(errors, []);
    } finally { await context.close(); }
}

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH });
    try {
        for (const scripts of [false, true]) await exercise(browser, scripts);
        console.log('PASS: international tour scheduling, zone changes, moves, Undo and CSV with and without scripts');
    } finally { await browser.close(); }
})().catch(error => {
    console.error(String(error.stack || error).replace(/(gp_selection|_wpnonce|gp_bulk|gp_move|review_token)=[^&\s]+/g, '$1=[redacted]'));
    process.exitCode = 1;
});
