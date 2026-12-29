'use strict';
// A separate installation imports only the extended CSV. Compare by venue and local date.
const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const { createHash } = require('node:crypto');
const { expected } = require('./tour-data.cjs');
const { routes } = require('./subscriptions.cjs');
const { readCalendar } = require('../tour-calendars.cjs');

const digest = data => createHash('sha256').update(data).digest('hex');
const task = (page, name) => page.getByRole('button', { name, exact: true }).press('Enter');

async function download(page, admin, path) {
    await page.goto(admin + 'gigpress-import-export');
    await page.locator('#gp-export-artist').selectOption({ label: 'Meridian Trio' });
    await page.waitForFunction(() => document.getElementById('gp-export-summary').textContent.includes('matching shows: 12.'));
    assert.match(await page.locator('#gp-export-warning').innerText(), /named timezones from 10 shows/);
    const [download] = await Promise.all([page.waitForEvent('download'), task(page, 'Download CSV with timezones')]);
    assert.equal(await download.failure(), null);
    await download.saveAs(path);
    const csv = await fs.readFile(path, 'utf8');
    const lines = csv.trimEnd().split('\r\n');
    assert.equal(lines.length, 13);
    assert.equal(lines[0].split(',').length, 24);
    assert.equal(lines.filter(line => line.endsWith(',"site"')).length, 2);
    return csv;
}

async function review(page, admin, path, status) {
    await page.goto(admin + 'gigpress-import-export');
    assert.ok(await page.getByRole('radio', { name: 'Import as drafts' }).isChecked());
    await page.getByRole('radio', { name: 'Publish immediately' }).check();
    await page.locator('#gp-import-file').setInputFiles(path);
    await Promise.all([page.waitForNavigation(), task(page, 'Validate and preview CSV')]);
    const rows = await page.locator('#gp-import-review li strong').allTextContents();
    assert.equal(rows.length, 12);
    assert.ok(rows.every(row => row.includes(status)), rows.join(', '));
}

async function send(page, admin, file) {
    const path = file('tour.csv');
    const csv = await download(page, admin, path);
    await review(page, admin, path, 'Already exists');
    return { columns: 24, existing: 12, sha256: digest(csv) };
}

async function receive({ page, visitor, base, site, file, candidate }) {
    const source = JSON.parse(await fs.readFile(file('tour.json'), 'utf8'));
    for (const [field, value] of Object.entries(candidate)) assert.equal(source[field], value, field);
    const path = file('tour.csv');
    const csv = await fs.readFile(path, 'utf8');
    assert.equal(digest(csv), source.transfer.sha256);
    const admin = base + '/wp-admin/admin.php?page=';
    const controls = digest(site('identities'));
    assert.deepEqual(JSON.parse(site('transfer-rows')), []);
    await review(page, admin, path, 'Ready');
    await Promise.all([page.waitForNavigation(), task(page, 'Import and publish selected rows')]);
    assert.match(await page.locator('.gp-csv-result-counts').innerText(), /^12 imported/);
    const rows = JSON.parse(site('transfer-rows'));
    assert.equal(rows.length, 12);
    assert.equal(new Set(rows.map(row => row.venue)).size, 12);
    assert.equal(new Set(rows.map(row => row.tour)).size, 1);
    assert.equal(new Set(rows.map(row => row.artist)).size, 1);
    const url = routes(base, rows[0].artist).filtered;
    const feed = await readCalendar(visitor, url);
    assert.equal(feed.size, 12);
    const records = JSON.parse(site('journey-rows'));
    const references = expected('zoned');
    for (const [index, raw] of rows.entries()) {
        const { id, artist, tour, venue, ...values } = raw;
        const { start, end, ...saved } = references[index];
        assert.deepEqual(values, saved);
        assert.equal(records[index].id, id);
        const event = feed.get(records[index].uids.all_uid);
        assert.ok(event, 'Missing transferred show ' + values.room);
        assert.equal(event.start, start);
        assert.equal(event.end, end);
        assert.equal(event.status, 'CONFIRMED');
    }
    // Same-day ties sort by database ID, which is local to each site.
    const copy = await download(page, admin, file('copy.csv'));
    assert.deepEqual(copy.split('\r\n').sort(), csv.split('\r\n').sort());
    assert.equal(digest(site('identities')), controls, 'Existing calendar events changed on import');
    return { ...source, transfer: { ...source.transfer, imported: rows.length, reexported: true } };
}

module.exports = { send, receive };
