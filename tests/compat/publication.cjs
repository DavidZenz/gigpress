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

async function layout(page, name, scripts) {
    for (const width of [320, 1280]) {
        await page.setViewportSize({width, height: 980});
        const problem = await page.locator('#show_form').evaluate(form => {
            const size = document.documentElement.clientWidth;
            return [...form.querySelectorAll('button, input, select, textarea, .gp-entry-visibility')]
                .filter(el => el.offsetWidth && (el.getBoundingClientRect().right > size + 1 || el.getBoundingClientRect().left < -1))
                .map(el => el.id || el.name || el.className);
        });
        assert.deepEqual(problem, [], name + ' at ' + width + 'px, ' + JSON.stringify(problem));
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
        for (const type of surfaces) assert.deepEqual(await listing(visitor, type, marker, postTitle, 0), baseline[type]);
        await feeds(visitor, id, artist, marker, postTitle, false);
        await read(visitor, 'p=' + post, 404);
        await publisher.goto(edit.href);
        assert.equal(await publisher.inputValue('#show_price'), '18 USD');
        assert.equal(await publisher.locator('#show_form button[type=submit]').first().getAttribute('value'), 'draft');
        assert.equal(await publisher.locator('button[value=publish]').count(), 2);
        await layout(publisher, 'draft', scripts);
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
        assert.match(await organizer.locator('.gp-show-row').innerText(), /Published/);
        assert.equal(await organizer.locator('button[name=trash_single_id]').count(), 0);
        for (const type of surfaces) {
            const ids = await listing(visitor, type, marker, postTitle, 1);
            assert.equal(ids.filter(n => n === id).length, 1);
            assert.deepEqual(ids.filter(n => n !== id), baseline[type]);
        }
        await read(visitor, 'p=' + post, 404);
        const released = await feeds(visitor, id, artist, marker, postTitle, true);
        await publisher.selectOption('#show_status', 'cancelled');
        await submit(publisher, action(publisher, 'update'));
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
})().catch(error => { console.error(error); process.exitCode = 1; });
