'use strict';
// A single, fresh visitor fixture. The CLI controls the clock and observes storage, never the tour edits.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const { chromium } = require('playwright');
const { session, base, shows, directory, errors, fixture, submit, account, utc } = require('./announcement-browser.cjs');
const { observer } = require('./publication-origin.cjs');
const { artist, tour, dates, performance } = require('./tour-reference.cjs');

const press = (page, name) => submit(page, page.getByRole('button', {name, exact: true}));
const idsOf = rows => rows.map(row => Number(row.show_id));
const due = utc('2027-07-02T08:00:00Z');

async function importTour(page, data) {
    await page.goto(base + '/wp-admin/admin.php?page=gigpress-import-export');
    assert.ok(await page.getByRole('radio', {name: 'Import as drafts'}).isChecked());
    assert.equal(await page.getByRole('radio', {name: 'Publish immediately'}).count(), 0);
    const [download] = await Promise.all([page.waitForEvent('download'),
        page.getByRole('button', {name: 'Download 24-column template with timezones'}).press('Enter')]);
    const header = fs.readFileSync(await download.path(), 'utf8').trim();
    const columns = header.replaceAll('"', '').split(',');
    assert.equal(columns.length, 24);
    const lines = dates.map(row => {
        const fields = { Artist: artist, Tour: tour, Venue: row.room, City: row.city, Country: row.country,
            Date: row.date, 'End date': row.expire, Time: '20:00:00', 'Show timezone': row.zone, Status: row.status };
        return columns.map(key => fields[key] || '').join(',');
    });
    await page.locator('#gp-import-file').setInputFiles({
        name: 'summer.csv', mimeType: 'text/csv', buffer: Buffer.from([header, ...lines].join('\r\n'))
    });
    await press(page, 'Validate and preview CSV');
    const review = page.locator('#gp-import-review');
    assert.equal(await review.locator('.gp-csv-total').innerText(), '30');
    assert.match(await review.locator('.gp-import-intent').innerText(), /Import as drafts/);
    await submit(page, review.locator('button[value=import-next]'));
    assert.equal(await review.locator('.gp-csv-total').innerText(), '30');
    await press(page, 'Import selected rows as drafts');
    assert.match(await page.locator('#gp-import-result').innerText(), /30 imported[\s\S]*saved as drafts/);
    const rows = fixture('snapshot').rows.filter(row => Number(row.show_tour_id));
    data.ids = idsOf(rows);
    data.tour = Number(rows[0]?.show_tour_id);
    assert.ok(data.tour > 0);
    assert.equal(new Set(data.ids).size, 30);
    assert.equal(new Set(rows.map(row => row.show_venue_id)).size, 30);
}

function checkRows(data, stage) {
    const state = fixture('snapshot');
    assert.equal(state.cron, true);
    assert.equal(state.rows.length, 33);
    const [control, withdrawn, other, ...rows] = state.rows;
    assert.deepEqual(idsOf([control, withdrawn, other]), [data.public, data.cancel, data.private]);
    assert.deepEqual([control, withdrawn, other].map(row => row.show_publication), ['published', 'draft', 'draft']);
    assert.equal(withdrawn.show_announce_at, '0');
    assert.equal(withdrawn.show_status, 'active');
    assert.deepEqual(idsOf(rows), data.ids);
    const scheduled = !['draft', 'edited'].includes(stage);
    for (const [i, row] of rows.entries()) {
        const ref = performance(i, {changed: scheduled, moved: ['move', 'cancel'].includes(stage), cancelled: stage === 'cancel'});
        assert.deepEqual([row.show_date, row.show_expire, row.show_time, row.show_timezone, row.show_status],
            [ref.date, ref.expire, '20:00:00', ref.zone, ref.status], stage + ' #' + data.ids[i]);
        assert.equal(Number(row.show_tour_id), data.tour);
        assert.equal(Number(row.show_venue_id) === data.change, scheduled && i === 3);
        if (!scheduled || state.clock < due) {
            assert.equal(row.show_publication, scheduled ? 'scheduled' : 'draft');
            assert.equal(Number(row.show_announce_at), scheduled ? due : 0);
            assert.equal(row.show_announcement, rows[0].show_announcement);
            if (scheduled) assert.match(row.show_announcement, /^[0-9a-f]{32}$/);
        }
    }
    return state;
}

async function selectTour(page, data) {
    await page.goto(shows + '&sort=asc&artist_id=' + data.artist + '&limit=10&gp_visibility=draft');
    for (let i = 0; i < 3; i++) {
        const checks = page.locator('.gp-show-row input[name="show_id[]"]');
        assert.deepEqual(await checks.evaluateAll(items => items.map(el => Number(el.value))),
            data.ids.slice(10 * i, 10 * i + 10), 'draft page ' + (i + 1));
        for (let j = 0; j < 10; j++) await checks.nth(j).press('Space');
        if (i < 2) await submit(page, page.locator('[name=gp_action][value="page-' + (i + 2) + '"]').first());
    }
}

async function preview(page, publisher, visitor, data) {
    await selectTour(page, data);
    assert.equal(await page.locator('[value=schedule-announcement]').count(), 0);
    const [response] = await Promise.all([
        page.waitForResponse(item => item.request().isNavigationRequest() && item.request().method() === 'POST'),
        press(page, 'Preview selected drafts')
    ]);
    assert.equal(response.status(), 200);
    assert.match(response.headers()['cache-control'], /private/i);
    assert.match(response.headers()['cache-control'], /no-store/i);
    assert.match(response.headers()['x-robots-tag'], /noindex/);
    const panel = page.locator('.gp-draft-preview');
    const previewIds = await panel.locator('tr.gigpress-row').evaluateAll(rows => rows.map(r => +r.dataset.showId));
    assert.deepEqual(previewIds, data.ids);
    data.previewed = previewIds.length;
    assert.equal(await panel.locator('script, img, form, .gigpress-calendar-actions, .gigpress-table a[href]').count(), 0);
    const text = await panel.innerText();
    for (const row of dates) assert.ok(text.includes(row.room), row.room);
    const request = response.request();
    for (const other of [publisher, visitor]) {
        const denied = await other.request.post(response.url(), {
            maxRedirects: 0, data: request.postData(), headers: {'Content-Type': request.headers()['content-type']}
        });
        if (other === visitor) {
            assert.equal(denied.status(), 302);
            assert.equal(new URL(denied.headers().location, base).pathname, '/wp-login.php');
        }
        assert.doesNotMatch(await denied.text(), /gp-draft-preview|Tour Room 01/);
    }
}

async function editDraft(page, id) {
    await page.goto(shows + '&view_show_id=' + id);
    await submit(page, page.getByRole('link', {name: 'Edit show #' + id, exact: true}));
    await page.locator('.gp-entry-details summary').press('Enter');
    await page.fill('#show_price', '18 EUR');
    await submit(page, page.locator('.gp-entry-savebar [name=gp_publication][value=draft]'));
    assert.equal(fixture('snapshot').rows.find(row => Number(row.show_id) === id).show_price, '18 EUR');
}

async function schedule(page, data) {
    const panel = page.locator('.gp-announcements');
    const choose = async date => {
        await page.fill('[name=gp_announce_date]', date);
        await page.fill('[name=gp_announce_time]', '10:00');
        assert.equal(await page.inputValue('[name=gp_announce_zone]'), 'Europe/Vienna');
    };
    const open = async id => {
        await page.goto(directory);
        const row = panel.locator('.gp-bulk-row').filter({hasText: '#' + id + ' ·'});
        await submit(page, row.getByRole('button', {name: 'View announcement'}));
    };
    await selectTour(page, data);
    await press(page, 'Schedule announcement');
    await choose('2027-07-01');
    await press(page, 'Review announcement');
    assert.deepEqual((await panel.locator('.gp-bulk-row h2').allTextContents()).map(s => Number(s.match(/^#([0-9]+)/)[1])), data.ids);
    assert.match(await panel.innerText(), /Selected 30 · Included 30 · Skipped 0/);
    await press(page, 'Schedule 30 shows');
    assert.equal(await panel.locator('h1').innerText(), 'Announcement scheduled');
    const scheduled = fixture('snapshot').rows.filter(row => row.show_publication === 'scheduled');
    assert.deepEqual(idsOf(scheduled), data.ids);
    assert.ok(scheduled.every(row => Number(row.show_announce_at) === utc('2027-07-01T08:00:00Z')));
    data.scheduled = scheduled.length;
    await open(data.ids[0]);
    await press(page, 'Change show #' + data.ids[3]);
    await page.selectOption('[name="gp_modes[show_venue_id]"]', 'set');
    await page.selectOption('[name="gp_values[show_venue_id]"]', String(data.change));
    await press(page, 'Review changes');
    assert.match(await panel.innerText(), /Replacement Hall/);
    await press(page, 'Confirm changes');
    assert.equal(await panel.locator('h1').innerText(), 'Scheduled show updated');
    await open(data.ids[0]);
    await press(page, 'Postpone announcement');
    await choose('2027-07-02');
    await press(page, 'Review postponement');
    assert.match(await panel.innerText(), /2027-07-01 08:00 UTC[\s\S]*2027-07-02 08:00 UTC/);
    await press(page, 'Confirm postponement');
    assert.equal(await panel.locator('h1').innerText(), 'Announcement postponed');

    await page.goto(shows + '&view_show_id=' + data.cancel);
    await page.locator('#gp-select-show-' + data.cancel).press('Space');
    await press(page, 'Schedule announcement');
    await choose('2027-07-01');
    await press(page, 'Review announcement');
    await press(page, 'Schedule 1 show');
    await open(data.cancel);
    await press(page, 'Cancel announcement');
    await press(page, 'Confirm cancellation');
    assert.equal(await panel.locator('h1').innerText(), 'Announcement cancelled');
}

async function publicChanges(page, data, observe) {
    const select = async id => {
        await page.goto(shows + '&view_show_id=' + id);
        await page.locator('#gp-select-show-' + id).press('Space');
    };
    await select(data.ids[5]);
    await press(page, 'Reschedule selected shows');
    await page.getByLabel('Number of days').fill('1');
    await press(page, 'Preview dates');
    await press(page, 'Move 1 show');
    assert.match(await page.locator('.gp-move').getByRole('status').innerText(), /Moved 1 · Skipped 0 · Failed 0/);
    checkRows(data, 'move');
    await observe('move');

    await select(data.ids[7]);
    await press(page, 'Edit selected shows');
    await page.selectOption('[name="gp_modes[show_status]"]', 'set');
    await page.selectOption('[name="gp_values[show_status]"]', 'cancelled');
    await press(page, 'Review changes');
    await press(page, 'Confirm changes');
    assert.match(await page.locator('.gp-bulk').getByRole('status').innerText(), /Changed 1 · Unchanged 0 · Conflicts 0 · Failed 0/);
    checkRows(data, 'cancel');
    await observe('cancel');
}

function proof(history, data) {
    const target = process.env.GIGPRESS_TARGET || '';
    const candidate = { wordpress: session.wp, commit: session.source_revision, target,
        imported: data.ids.length, previewed: data.previewed, scheduled: data.scheduled, deadline: due, history };
    if (target) {
        assert.match(target, /^\d+\.\d+\.\d+$/);
        const digest = suffix => require('node:crypto').createHash('sha256')
            .update(fs.readFileSync(require('node:path').join(process.env.GIGPRESS_CANDIDATE_DIR,
                'gigpress-' + target + suffix))).digest('hex');
        candidate.sha256 = digest('.zip');
        candidate.manifest_sha256 = digest('.manifest.json');
    }
    return candidate;
}

async function run(browser) {
    const data = fixture('prepare');
    const organizer = await account(browser, 'browser-organizer', true);
    const publisher = await account(browser, session.admin_user, true);
    const visitor = await browser.newPage({javaScriptEnabled: false});
    await visitor.route('**/*', route => route.request().url().startsWith(base + '/') ? route.continue() : route.abort());
    const initial = fixture('snapshot');
    assert.equal(initial.clock, data.at);
    assert.equal(initial.rows.length, 3);
    const clients = require('./calendar/clients.cjs').open({ visitor, publication: true,
        url: base + '/?feed=gigpress-ical-filtered&artist=' + data.artist });
    try {
        const { observe, cross, history } = observer(visitor, data, clients);
        await observe('baseline');
        await importTour(organizer, data);
        checkRows(data, 'draft');
        await observe('draft');
        await preview(organizer, publisher, visitor, data);
        await editDraft(organizer, data.ids[6]);
        checkRows(data, 'edited');
        await observe('edited');
        await schedule(publisher, data);
        checkRows(data, 'pending');
        await observe('pending');
        assert.equal(fixture('old').at, utc('2027-07-01T08:00:00Z'));
        await observe('old');
        assert.equal(checkRows(data, 'old').zone, 'Pacific/Auckland');
        assert.equal(fixture('before').at, due - 1);
        await observe('before');
        await cross();
        assert.equal(checkRows(data, 'due').clock, due);
        fixture('after');
        await observe('after');
        checkRows(data, 'after');
        await publicChanges(publisher, data, observe);
        assert.deepEqual(errors, []);
        assert.deepEqual(await visitor.context().cookies(), []);
        const result = proof(history, data);
        clients?.save(result);
        console.log(JSON.stringify(result));
    } finally { await clients?.close(); }
}

(async () => {
    const browser = await chromium.launch({executablePath: process.env.CHROMIUM_PATH});
    try { await run(browser); } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
