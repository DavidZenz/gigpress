'use strict';
// A separate browser context stays signed out across the complete publication lifecycle.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');
const session = JSON.parse(fs.readFileSync(process.argv[2], 'utf8'));
assert.equal(session.schema, 'gigpress-browser-session/v1');
assert.match(session.url, /^http:\/\/127\.0\.0\.1:\d+$/);
const base = session.url;
const editor = base + '/wp-admin/admin.php?page=gigpress/gigpress.php';
const shows = base + '/wp-admin/admin.php?page=gigpress-shows&scope=all&view_show_id=';
const capture = process.env.GIGPRESS_PUBLICATION_CAPTURE;
const errors = [];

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

const widths = process.env.GIGPRESS_PUBLICATION_LAYOUT === '1'
    ? [320, 375, 414, 480, 481, 520, 600, 782, 783, 842, 960, 1024, 1041, 1280, 1440] : [320, 1280];

async function layout(page, name, scripts) {
    const scan = scripts && process.env.GIGPRESS_PUBLICATION_AXE === '1';
    if (scan) await page.addScriptTag({path: require.resolve('axe-core/axe.min.js')});
    for (const width of widths) {
        await page.setViewportSize({width, height: 980});
        const problem = await page.locator('#show_form').evaluate(form => {
            const size = document.documentElement.clientWidth;
            return [...form.querySelectorAll('button, input, select, textarea, .gp-entry-visibility')]
                .filter(el => el.offsetWidth && (el.getBoundingClientRect().right > size + 1 || el.getBoundingClientRect().left < -1))
                .map(el => el.id || el.name || el.className);
        });
        assert.deepEqual(problem, [], name + ' at ' + width + 'px, ' + JSON.stringify(problem));
        if (name === 'draft') {
            const bar = page.locator('.gp-entry-savebar');
            await bar.locator('button[value=draft]').focus();
            await page.keyboard.press('Tab');
            assert.equal(await bar.locator('button[value=publish]:focus').count(), 1);
        }
        if (width !== 320 && width !== 1280) continue;
        if (scan) {
            const issues = await page.evaluate(async () => {
                const report = await window.axe.run('.gigpress-entry', {
                    runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']
                });
                return report.violations.map(item => [item.id, item.nodes.map(node => node.target)]);
            });
            assert.deepEqual(issues, [], name + ' accessibility at ' + width + 'px, ' + JSON.stringify(issues));
        }
        if (capture) {
            await page.evaluate(() => window.scrollTo(0, 0));
            await page.screenshot({path: path.join(capture, name + '-' + width + (scripts ? '-js' : '-native') + '.png')});
        }
    }
}

async function read(visitor, query, status = 200) {
    const response = await visitor.request.get(base + '/?' + query);
    assert.equal(response.status(), status, query);
    return (await response.text()).replace(/\r\n[ \t]/g, '');
}

async function listing(visitor, type, marker, postTitle, count) {
    const response = await visitor.goto(base + '/?pagename=tour-' + type);
    assert.equal(response.status(), 200);
    const rows = visitor.locator('tr.gigpress-row');
    const ids = await rows.evaluateAll(items => items.map(row => row.dataset.showId));
    assert.ok(ids.length, 'No public controls on ' + type);
    const html = await visitor.content();
    const json = (await visitor.locator('script[type="application/ld+json"]').allTextContents()).join(' ');
    assert.ok(json.length > 10, 'Public event metadata on ' + type);
    assert.equal(html.includes(postTitle), false, 'A draft post remains private');
    assert.equal(html.includes(marker), !!count, 'Public ' + type + ' visibility');
    assert.equal(json.includes(marker), !!count, 'Public ' + type + ' JSON-LD');
    return ids;
}

async function feeds(visitor, id, artist, marker, postTitle, visible) {
    const events = {};
    for (const query of ['gigpress-ical', 'gigpress-ical&show_id=' + id, 'gigpress-ical-all', 'gigpress-ical-stable',
        'gigpress-ical-filtered&artist=' + artist]) {
        const hidden = query.startsWith('gigpress-ical-filtered') && !visible;
        const text = await read(visitor, 'feed=' + query, hidden ? 404 : 200);
        assert.equal(text.includes(postTitle), false);
        const matches = text.split('BEGIN:VEVENT').slice(1).map(s => s.split('END:VEVENT')[0]).filter(s => s.includes(marker));
        assert.equal(matches.length, Number(visible), 'Membership in ' + query);
        if (visible) {
            const uid = matches[0].match(/^UID:([^\r\n]+)/m);
            assert.ok(uid, query + ' must carry a calendar identity');
            events[query] = {uid: uid[1], cancelled: matches[0].includes('STATUS:CANCELLED')};
        }
    }
    const rss = await read(visitor, 'feed=gigpress&artist=' + artist);
    assert.equal(rss.split('#show-' + id + '</guid>').length - 1, Number(visible), 'RSS membership');
    assert.equal(rss.includes(postTitle), false);
    return events;
}

// A private save cannot invalidate a subscriber's last public response.
async function validators(visitor, previous = {}, expected = 200) {
    const current = {};
    for (const feed of ['gigpress', 'gigpress-ical', 'gigpress-ical-all', 'gigpress-ical-stable']) {
        // Ask for the origin validator. Apache appends a suffix to the compressed RSS tag.
        const headers = {'Accept-Encoding': 'identity'};
        if (previous[feed]) headers['If-None-Match'] = previous[feed];
        const response = await visitor.request.get(base + '/?feed=' + feed, {headers});
        assert.equal(response.status(), expected, feed + ' conditional response');
        current[feed] = response.headers().etag;
        assert.ok(current[feed], feed + ' validator');
        if (previous[feed]) assert.equal(current[feed] === previous[feed], expected === 304);
        if (expected === 304) assert.equal((await response.body()).length, 0);
    }
    // Also compare the usual compressed response, independently of server-specific validators.
    const rss = await visitor.request.get(base + '/?feed=gigpress', {headers: {'Accept-Encoding': 'gzip'}});
    assert.equal(rss.status(), 200);
    current.rss = await rss.body();
    if (previous.rss) assert.equal(current.rss.equals(previous.rss), expected === 304, 'RSS content changed');
    return current;
}

async function privatePreview(page, publisher, visitor, id, marker, scripts) {
    await page.goto(base + '/wp-admin/admin.php?page=gigpress-shows&scope=all');
    await page.selectOption('#gp-list-gp_visibility', 'draft');
    await page.locator('#gp-status-soldout').press('Space');
    await page.fill('#gp-list-search', '#' + id);
    await submit(page, page.locator('[name=gp_action][value=apply]'));
    assert.equal(await page.locator('.gp-show-row').count(), 1);
    assert.equal(await page.locator('.gp-show-publication').innerText(), 'Draft');
    await page.locator('#gp-select-show-' + id).press('Space');
    const [response] = await Promise.all([
        page.waitForResponse(item => item.request().isNavigationRequest() && item.request().method() === 'POST'),
        submit(page, page.getByRole('button', {name: 'Preview selected drafts'}))
    ]);
    assert.equal(response.status(), 200);
    assert.match(response.headers()['cache-control'], /private/i);
    assert.match(response.headers()['cache-control'], /no-store/i);
    assert.match(response.headers()['x-robots-tag'], /noindex/);
    const preview = page.locator('.gp-draft-preview');
    assert.equal(await preview.locator('h1').innerText(), 'Private preview');
    assert.ok((await preview.innerText()).includes(marker));
    assert.deepEqual(await preview.locator('tr.gigpress-row').evaluateAll(rows => rows.map(row => row.dataset.showId)), [id]);
    assert.equal(await preview.locator('script, img, form, .gigpress-calendar-actions, .gigpress-artist-subscriptions, .gigpress-table a[href]').count(), 0);
    const request = response.request();
    const replay = {data: request.postData(), headers: {'Content-Type': request.headers()['content-type']}};
    const second = await account(page.context().browser(), 'browser-organizer', scripts);
    for (const other of [visitor, publisher, second]) {
        const denied = await other.request.post(response.url(), replay);
        const html = await denied.text();
        assert.equal(html.includes('class="wrap gigpress gp-draft-preview"'), false);
        if (other === visitor) assert.equal(html.includes(marker), false);
    }
    await second.close();
    const get = await page.request.get(response.url());
    assert.equal((await get.text()).includes('class="wrap gigpress gp-draft-preview"'), false);
    await draftLayout(page, '.gp-draft-preview', 'private-preview', scripts);
    await submit(page, preview.getByRole('link', {name: 'Back to Shows'}));
    assert.ok(await page.locator('#gp-select-show-' + id).isChecked());
    assert.equal(await page.inputValue('#gp-list-gp_visibility'), 'draft');
}

async function draftLayout(page, selector, name, scripts) {
    const scan = scripts && process.env.GIGPRESS_PUBLICATION_AXE === '1';
    if (scan) await page.addScriptTag({path: require.resolve('axe-core/axe.min.js')});
    for (const width of widths) {
        await page.setViewportSize({width, height: 980});
        const panel = page.locator(selector);
        assert.ok(await panel.evaluate(el => el.scrollWidth <= el.clientWidth + 1), name + ' overflow at ' + width);
        if (width !== 320 && width !== 1280) continue;
        if (scan) {
            const issues = await panel.evaluate(async el => (await window.axe.run(el, {
                runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']
            })).violations.map(item => [item.id, item.nodes.map(node => node.target)]));
            assert.deepEqual(issues, [], name + ' accessibility at ' + width + 'px, ' + JSON.stringify(issues));
        }
        if (capture) await panel.screenshot({path: path.join(capture, name + '-' + width + (scripts ? '-js' : '-native') + '.png')});
    }
}

async function publishCopies(organizer, publisher, visitor, original, marker, scripts) {
    const copies = [];
    for (const days of [5, 6]) {
        await organizer.goto(shows + original);
        assert.equal(await organizer.locator('[value="publish-drafts"]').count(), 0);
        await submit(organizer, organizer.getByRole('link', {name: 'Copy as draft for show #' + original, exact: true}));
        if (!copies.length) {
            await layout(organizer, 'copy', scripts);
            await organizer.fill('#show_date', '');
            await submit(organizer, organizer.locator('.gp-entry-savebar [value=draft]'));
            assert.equal(await organizer.inputValue('[name=gp_copy]'), '1');
            assert.equal(await organizer.locator('[name=show_related], button[value=publish]').count(), 0);
            await layout(organizer, 'invalid-copy', scripts);
        }
        assert.equal(await organizer.inputValue('#show_status'), 'cancelled');
        assert.equal(await organizer.inputValue('#show_timezone'), 'America/New_York');
        assert.equal(await organizer.inputValue('#gp_sec'), '18');
        assert.equal(await organizer.locator('#show_related, #show_id, button[value=publish]').count(), 0);
        const date = new Date(Date.now() + days * 86400000).toISOString().slice(0, 10);
        await organizer.fill('#show_date', date);
        await organizer.selectOption('#show_status', 'active');
        await submit(organizer, organizer.locator('[name=gp_preview_time]'));
        await submit(organizer, organizer.locator('.gp-entry-savebar [value=draft]'));
        const url = new URL(await organizer.getByRole('link', {name: 'Edit saved show'}).getAttribute('href'), base);
        const id = url.searchParams.get('show_id');
        assert.notEqual(id, original);
        await organizer.goto(url.href);
        assert.equal(await organizer.inputValue('#show_related'), '0');
        assert.equal(await organizer.inputValue('#show_date'), date);
        assert.equal(await organizer.inputValue('#gp_sec'), '18');
        copies.push({date, id});
    }
    const [ready, changed] = copies;
    await publisher.goto(base + '/wp-admin/admin.php?page=gigpress-shows&scope=all&gp_visibility=draft&gp_search=' + marker);
    assert.equal(await publisher.locator('.gp-show-row').count(), 2);
    for (const {id} of copies) await publisher.locator('#gp-select-show-' + id).press('Space');
    await submit(publisher, publisher.getByRole('button', {name: 'Publish selected drafts'}));
    const panel = publisher.locator('.gp-publish');
    const review = await panel.innerText();
    for (const {id, date} of copies) {
        assert.ok(review.includes('#' + id) && review.includes(date + ' 19:30:18') && review.includes('America/New_York'));
        assert.equal((await read(visitor, 'feed=gigpress-ical&show_id=' + id)).includes('BEGIN:VEVENT'), false);
    }
    await draftLayout(publisher, '.gp-publish', 'review-publication', scripts);
    await organizer.selectOption('#show_status', 'soldout');
    await submit(organizer, organizer.locator('.gp-entry-savebar [value=draft]'));
    assert.match(await organizer.locator('#message').innerText(), /Draft saved/);
    await submit(publisher, panel.getByRole('button', {name: 'Publish 2 drafts now'}));
    assert.match(await panel.innerText(), /Published 1 · Skipped 1 · Failed 0/);
    assert.match(await panel.locator('.gp-bulk-row').filter({hasText: '#' + changed.id}).innerText(), /Skipped.*changed/);
    assert.equal(await panel.locator('[name="gp_command[undo]"], [name="gp_command[retry]"]').count(), 0);
    await draftLayout(publisher, '.gp-publish', 'publication-results', scripts);
    await submit(publisher, panel.getByRole('link', {name: 'Publication history'}));
    await draftLayout(publisher, '.gp-bulk', 'release-history', scripts);
    await submit(publisher, publisher.locator('.gp-bulk-row').filter({hasText: marker}).getByRole('button', {name: 'View results'}));
    assert.match(await panel.innerText(), /Published 1 · Skipped 1 · Failed 0/);
    const event = async id => (await read(visitor, 'feed=gigpress-ical&show_id=' + id)).match(/^UID:([^\r\n]+)/m)?.[1];
    const copyUID = await event(ready.id);
    assert.ok(copyUID && copyUID !== await event(original));
    assert.equal(await event(changed.id), undefined);
}

// An organizer prepares a tour, corrects a bad row, then hands off two dates from different pages.
async function draftImports(organizer, publisher, visitor, marker, scripts) {
    const url = base + '/wp-admin/admin.php?page=gigpress-import-export';
    const button = name => organizer.getByRole('button', {name, exact: true});
    const upload = text => organizer.locator('#gp-import-file').setInputFiles({
        name: 'tour.csv', mimeType: 'text/csv', buffer: Buffer.from(text)
    });
    const checkDefaults = async () => {
        assert.ok(await organizer.getByRole('radio', {name: 'Import as drafts'}).isChecked());
        assert.equal(await organizer.getByRole('radio', {name: 'Publish immediately'}).count(), 0);
    };
    const download = async name => {
        const [file] = await Promise.all([organizer.waitForEvent('download'), button(name).press('Enter')]);
        return fs.readFileSync(await file.path(), 'utf8');
    };
    const review = organizer.locator('#gp-import-review');
    const result = organizer.locator('#gp-import-result');
    const artist = 'Tour' + marker;
    const venue = 'Hall' + marker + 'CommunityCentre'.repeat(4);
    // A long unbroken name must wrap even when no public rows match.
    const tour = 'Leg' + marker + 'WorldTour'.repeat(7);
    const date = day => '2038-05-' + String(day).padStart(2, '0');
    await organizer.goto(url);
    await publisher.goto(url);
    await draftLayout(publisher, '.gp-import-publication', 'publisher-choice', scripts);
    await checkDefaults();
    await draftLayout(organizer, '.gp-import-publication', 'draft-import-choice', scripts);
    const header = (await download('Download 24-column template with timezones')).trimEnd();
    const columns = header.replace(/"/g, '').split(',');
    assert.equal(columns.length, 24);
    const row = day => ({
        Artist: artist, Venue: venue, Tour: tour, City: 'Graz', Country: 'AT',
        Date: date(day), Time: '21:00:23', 'Show timezone': 'Europe/Vienna'
    });
    const lines = [header];
    for (let i = 1; i <= 27; i++) {
        const values = row(i === 27 ? 32 : i);
        lines.push(columns.map(column => values[column] || '').join(','));
    }
    await upload(lines.join('\r\n'));
    await submit(organizer, button('Validate and preview CSV'));
    assert.equal(await review.locator('.gp-csv-total').innerText(), '26');
    assert.match(await review.locator('.gp-import-intent').innerText(), /Import as drafts/);
    await organizer.getByLabel('Select row 3', {exact: true}).press('Space');
    await submit(organizer, review.locator('button[value=import-next]'));
    assert.equal(await review.locator('.gp-csv-total').innerText(), '25');
    assert.match(await review.locator('.gp-import-intent').innerText(), /Import as drafts/);
    await draftLayout(organizer, '#gp-import-review', 'draft-import-review', scripts);
    await submit(organizer, button('Import selected rows as drafts'));
    assert.match(await result.innerText(), /25 imported/);
    assert.match(await result.innerText(), /saved as drafts/);
    await result.locator('.gp-csv-result-group summary').first().press('Enter');
    await draftLayout(organizer, '#gp-import-result', 'draft-csv-result', scripts);
    const report = await download('Download correction CSV');
    assert.match(report, /\r\n28,Invalid,Date,/);
    assert.equal(report.trimEnd().split('\r\n').length, 2);
    assert.ok(!report.includes(marker));
    await checkDefaults();
    const fields = Object.keys(row(1));
    await upload([fields.join(','), ...[1, 27].map(day => Object.values(row(day)).join(','))].join('\n'));
    await submit(organizer, button('Map custom CSV'));
    assert.match(await review.locator('.gp-import-intent').innerText(), /Import as drafts/);
    await organizer.selectOption('#gp-date-format', 'YYYY-MM-DD');
    await submit(organizer, button('Review mapped shows'));
    assert.match(await review.innerText(), /1 ready · 1 skipped/);
    assert.match(await review.innerText(), /Already exists/);
    await submit(organizer, button('Import selected rows as drafts'));
    assert.match(await result.innerText(), /1 imported/);
    assert.match(await result.innerText(), /saved as drafts/);

    const exportCounts = async (count, drafts) => {
        await organizer.goto(url);
        await organizer.selectOption('#gp-export-artist', {label: artist});
        await organizer.selectOption('#gp-export-tour', {label: tour});
        if (!scripts) await submit(organizer, button('Apply filters'));
        const expected = 'matching shows: ' + count + '. This export omits ' + drafts + ' matching drafts.';
        const summary = organizer.locator('#gp-export-summary');
        await summary.filter({hasText: expected}).waitFor();
        const text = await summary.innerText();
        assert.ok(text.includes(artist) && text.includes(tour));
        if (!count) {
            assert.equal(await organizer.locator('#gp-export-warning').innerText(), '');
            await draftLayout(organizer, '.gp-export-panel', 'draft-export', scripts);
        }
    };
    await exportCounts(0, 26);
    const list = base + '/wp-admin/admin.php?page=gigpress-shows&scope=all&limit=25&gp_visibility=draft&sort=asc&gp_search=' + artist;
    await organizer.goto(list);
    const rows = organizer.locator('input[name="show_id[]"]');
    assert.equal(await rows.count(), 25);
    const ids = [await rows.first().inputValue()];
    await rows.first().press('Space');
    await submit(organizer, organizer.locator('button[value=page-2]').first());
    assert.equal(await rows.count(), 1);
    ids.push(await rows.first().inputValue());
    await rows.first().press('Space');
    await submit(organizer, button('Preview selected drafts'));
    const preview = organizer.locator('.gp-draft-preview');
    assert.deepEqual(await preview.locator('tr.gigpress-row').evaluateAll(items => items.map(el => el.dataset.showId)), ids);
    assert.ok((await preview.innerText()).includes(artist));
    for (const id of ids) assert.doesNotMatch(await read(visitor, 'feed=gigpress-ical&show_id=' + id), /BEGIN:VEVENT/);
    for (const type of ['shortcode', 'block']) {
        await visitor.goto(base + '/?pagename=tour-' + type);
        assert.ok(!(await visitor.content()).includes(artist));
    }
    await publisher.goto(list);
    await publisher.locator('#gp-select-show-' + ids[0]).press('Space');
    await submit(publisher, publisher.locator('button[value=page-2]').first());
    await publisher.locator('#gp-select-show-' + ids[1]).press('Space');
    await submit(publisher, publisher.getByRole('button', {name: 'Publish selected drafts'}));
    const panel = publisher.locator('.gp-publish');
    const summary = await panel.innerText();
    for (const expected of [date(1), date(27), artist, venue, '21:00:23', 'Europe/Vienna']) assert.ok(summary.includes(expected), expected);
    await submit(publisher, panel.getByRole('button', {name: 'Publish 2 drafts now'}));
    for (const id of ids) assert.match(await read(visitor, 'feed=gigpress-ical&show_id=' + id), /BEGIN:VEVENT/);
    await publisher.goto(list);
    assert.equal(await publisher.locator('.gp-show-row').count(), 24);
    await exportCounts(2, 24);
    assert.match(await organizer.locator('#gp-export-warning').innerText(), /from 2 shows/);
    const csv = await download('Download CSV with timezones');
    assert.equal(csv.trimEnd().split('\r\n').length, 3);
    assert.ok(csv.includes(date(1)) && csv.includes(date(27)));
    assert.equal(csv.match(/"Europe\/Vienna"/g).length, 2);
    await organizer.locator('[name=confirm_loss]').press('Space');
    const classic = await download('Download CSV');
    assert.equal(classic, csv.replace(/,"(?:Show timezone|Europe\/Vienna)"\r\n/g, '\r\n'));
}

async function lifecycle(browser, scripts) {
    const organizer = await account(browser, 'browser-organizer', scripts);
    const publisher = await account(browser, session.admin_user, scripts);
    const visitor = await browser.newPage({javaScriptEnabled: false});
    await visitor.route('**/*', route => route.request().url().startsWith(base + '/') ? route.continue() : route.abort());
    visitor.setDefaultTimeout(15000);
    const marker = 'PrivateHall' + (scripts ? 'Js' : 'Native') + Date.now();
    const postTitle = 'UnpublishedArticle' + Date.now();
    const date = new Date(Date.now() + (scripts ? 2 : 3) * 86400000).toISOString().slice(0, 10);
    const surfaces = ['shortcode', 'block'];
    const baseline = {};
    const action = (page, value) => page.locator('.gp-entry-savebar [name="gp_publication"][value="' + value + '"]');
    try {
        for (const type of surfaces) baseline[type] = await listing(visitor, type, marker, postTitle, 0);
        const original = await validators(visitor);
        // Use fresh HTTP requests. CLI probes have already loaded the show handlers.
        for (const kind of ['artist', 'venue', 'tour']) {
            const directory = base + '/wp-admin/admin.php?page=gigpress-' + kind + 's';
            assert.equal((await organizer.goto(directory)).status(), 200);
            assert.equal(await organizer.locator('#' + kind + '_name').count(), 1);
            assert.match(await organizer.locator('#wpbody-content').innerText(), /You can add and edit private entries/);
            await organizer.goto(directory + '&gpaction=edit&' + kind + '_id=1');
            assert.equal(await organizer.locator('#' + kind + '_name').count(), 0, 'Public ' + kind + ' is read only');
            assert.match(await organizer.locator('#wpbody-content').innerText(), /Only publishers can change public entries/);
        }
        await organizer.goto(editor);
        assert.equal(await organizer.locator('[name="gp_publication"][value="publish"]').count(), 0);
        assert.equal(await organizer.locator('[name="gp_publication"][value="draft"]').count(), 2);
        await organizer.fill('#show_date', date);
        await organizer.selectOption('#gp_hh', '19');
        await organizer.selectOption('#gp_min', '30');
        await organizer.fill('#gp_sec', '18');
        await organizer.selectOption('#show_timezone', 'America/New_York');
        await organizer.selectOption('#show_artist_id', 'new');
        await organizer.fill('#artist_name', 'StudioBand' + Date.now());
        await organizer.selectOption('#show_venue_id', 'new');
        await organizer.fill('#venue_name', marker);
        await organizer.fill('#venue_city', 'Brooklyn');
        await organizer.selectOption('#venue_country', 'US');
        await organizer.selectOption('#show_related', 'new');
        await organizer.fill('#show_related_title', postTitle);
        await organizer.check('#show_related_date_show');
        await organizer.selectOption('#show_status', 'soldout');
        await submit(organizer, organizer.locator('[name="gp_preview_time"]'));
        assert.ok(await organizer.inputValue('[name="gp_time_confirm"]'), 'Clock review');
        await layout(organizer, 'new', scripts);
        await submit(organizer, action(organizer, 'draft'));
        assert.match(await organizer.locator('#message').innerText(), /Draft saved/);
        const edit = new URL(await organizer.getByRole('link', {name: 'Edit saved show'}).getAttribute('href'), base);
        const id = edit.searchParams.get('show_id');
        assert.match(id, /^[1-9]\d*$/);
        await organizer.goto(edit.href);
        const artist = await organizer.inputValue('#show_artist_id');
        const post = await organizer.inputValue('#show_related');
        assert.match(artist, /^[1-9]\d*$/);
        assert.match(post, /^[1-9]\d*$/);
        assert.equal(await organizer.inputValue('#show_status'), 'soldout');
        assert.equal(await organizer.inputValue('#show_timezone'), 'America/New_York');
        assert.equal(await organizer.inputValue('#gp_sec'), '18');
        await organizer.locator('.gp-entry-details summary').press('Enter');
        await organizer.fill('#show_price', '18 USD');
        await submit(organizer, action(organizer, 'draft'));
        assert.match(await organizer.locator('#message').innerText(), /Draft saved/);
        await privatePreview(organizer, publisher, visitor, id, marker, scripts);
        // Keep the organizer's original revision open while the publisher releases this show.
        await organizer.goto(edit.href);
        for (const type of surfaces) assert.deepEqual(await listing(visitor, type, marker, postTitle, 0), baseline[type]);
        await feeds(visitor, id, artist, marker, postTitle, false);
        await read(visitor, 'p=' + post, 404);
        await publisher.goto(edit.href);
        assert.equal(await publisher.inputValue('#show_price'), '18 USD');
        assert.equal(await publisher.locator('#show_form button[type=submit]').first().getAttribute('value'), 'draft');
        assert.equal(await publisher.locator('button[value=publish]').count(), 2);
        await layout(publisher, 'draft', scripts);
        // Enter in an ordinary field must choose the first button even for a publisher.
        await submit(publisher, publisher.locator('#gp_sec'));
        assert.match(await publisher.locator('#message').innerText(), /Draft saved/);
        assert.equal(await publisher.inputValue('#show_id'), id);
        for (const type of surfaces) assert.deepEqual(await listing(visitor, type, marker, postTitle, 0), baseline[type]);
        await validators(visitor, original, 304);
        await submit(publisher, action(publisher, 'publish'));
        assert.match(await publisher.locator('#message').innerText(), /Show published/);
        assert.equal(await publisher.inputValue('#show_id'), id);
        assert.equal(await publisher.inputValue('#show_status'), 'soldout');
        assert.equal(await publisher.inputValue('#show_date'), date);
        assert.equal(await publisher.inputValue('#show_related'), post);
        assert.equal(await publisher.inputValue('#gp_sec'), '18');
        assert.equal(await publisher.locator('button[value=draft]').count(), 0);
        assert.equal(await publisher.locator('button[value=update][name=gp_publication]').count(), 2);
        await layout(publisher, 'published', scripts);
        await submit(organizer, action(organizer, 'draft'));
        assert.ok(await organizer.locator('#gigpress-errors').isVisible(), 'Expired draft edit is refused');
        await organizer.goto(shows + id);
        assert.equal(await organizer.locator('.gp-show-row .gp-show-publication').innerText(), 'Published');
        assert.equal(await organizer.locator('.gp-show-row .gp-show-status').innerText(), 'Sold Out');
        assert.equal(await organizer.locator('button[name=trash_single_id]').count(), 0);
        for (const type of surfaces) {
            const ids = await listing(visitor, type, marker, postTitle, 1);
            assert.equal(ids.filter(n => n === id).length, 1);
            assert.deepEqual(ids.filter(n => n !== id), baseline[type]);
        }
        await read(visitor, 'p=' + post, 404);
        await validators(visitor, original, 200);
        const released = await feeds(visitor, id, artist, marker, postTitle, true);
        await submit(publisher, publisher.locator('[name="gp_preview_time"]'));
        assert.match(await publisher.locator('a[href="#gp-time-preview"]').innerText(), /Time preview ready/);
        assert.equal(await publisher.inputValue('#show_id'), id);
        await publisher.selectOption('#show_status', 'cancelled');
        await submit(publisher, action(publisher, 'update'));
        assert.match(await publisher.locator('#message').innerText(), /Changes are public/);
        const cancelled = await feeds(visitor, id, artist, marker, postTitle, true);
        for (const [key, event] of Object.entries(cancelled)) {
            assert.equal(event.uid, released[key].uid, key + ' immutable UID');
            if (!key.startsWith('gigpress-ical&') && key !== 'gigpress-ical') assert.ok(event.cancelled, key + ' cancellation');
        }
        await publisher.goto(shows + id);
        await submit(publisher, publisher.locator('button[name=trash_single_id][value="' + id + '"]'));
        await submit(publisher, publisher.locator('button[name=trash_stage][value=confirm]'));
        await feeds(visitor, id, artist, marker, postTitle, false);
        await submit(publisher, publisher.getByRole('link', {name: 'Undo', exact: true}));
        assert.deepEqual(await feeds(visitor, id, artist, marker, postTitle, true), cancelled);
        await publisher.goto(edit.href);
        assert.equal(await publisher.inputValue('#show_status'), 'cancelled');
        assert.equal(await publisher.inputValue('#show_related'), post);
        await publishCopies(organizer, publisher, visitor, id, marker, scripts);
        await draftImports(organizer, publisher, visitor, marker, scripts);
        assert.deepEqual(errors, []);
    } finally {
        await Promise.all([organizer.close(), publisher.close(), visitor.close()]);
    }
}

(async () => {
    const browser = await chromium.launch({executablePath: process.env.CHROMIUM_PATH});
    try {
        for (const scripts of [true, false]) await lifecycle(browser, scripts);
    } finally { await browser.close(); }
    console.log('PASS: shared drafts, public visibility, independent posts, cancellation and Undo with and without scripts');
    console.log('PASS: private copies, preview, publication, CSV correction and filtered exports with and without scripts');
})().catch(error => { console.error(error); process.exitCode = 1; });
