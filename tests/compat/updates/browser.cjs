'use strict';
const assert = require('node:assert/strict');
const path = require('node:path');
const { isDeepStrictEqual } = require('node:util');
const fs = require('node:fs');
const { createHash } = require('node:crypto');
const file = name => path.join(process.env.UPDATES_WORK, name);
const { legacy, previous, target } = JSON.parse(fs.readFileSync(file('transition.json'), 'utf8'));
const digest = name => createHash('sha256').update(fs.readFileSync(file(name))).digest('hex');
const { execFileSync } = require('node:child_process');
const { chromium } = require('playwright');
const base = process.env.COMPAT_BROWSER_URL;
assert.match(base, /^http:\/\/127\.0\.0\.1:\d+$/);
const network = process.argv[2] === 'network';
const admin = base + '/wp-admin/' + (network ? 'network/' : '');
const row = 'tr.plugin-update-tr[data-plugin="gigpress/gigpress.php"]';
const site = task => execFileSync('docker', ['compose', 'exec', '-T', '-e', 'COMPAT_BROWSER_URL',
    'wordpress', 'php', '/compat/updates/site.php', task], { encoding: 'utf8' });
const snapshot = () => JSON.parse(site('snapshot'));
async function login(browser, username) {
    // Keep successive admin navigations stable while exercising the real upload and overwrite controls.
    const page = await browser.newPage({ reducedMotion: 'reduce' });
    page.setDefaultTimeout(45000);
    await page.route('**/*', route => route.request().url().startsWith(base + '/') ? route.continue() : route.abort());
    await page.goto(base + '/wp-login.php');
    // Wait for WordPress's delayed autofocus before Playwright starts filling the form.
    await page.locator('#user_login:focus').waitFor();
    await page.fill('#user_login', username);
    await page.fill('#user_pass', process.env.COMPAT_BROWSER_PASSWORD);
    assert.ok(await page.locator('#loginform:valid').isVisible(), 'WordPress login form is incomplete');
    await Promise.all([
        page.waitForURL(url => url.origin === base && url.pathname.startsWith('/wp-admin/')),
        page.locator('#wp-submit').press('Enter')
    ]);
    return page;
}
async function calendar(page, name) {
    const response = await page.request.get(base + '/?feed=gigpress-ical-' + name);
    assert.equal(response.status(), 200);
    const ids = (await response.text()).replace(/\r?\n[ \t]/g, '').match(/^UID:.+$/gm);
    assert.equal(ids?.length, 26);
    return ids.sort();
}
async function update(page) {
    const [response] = await Promise.all([
        page.waitForResponse(resp => resp.url().endsWith('/admin-ajax.php') &&
            new URLSearchParams(resp.request().postData()).get('action') === 'update-plugin'),
        page.locator(row + ' .update-link').click()
    ]);
    return response.json();
}
// Run after the original snapshots, subscriptions and tour transfer have all been verified.
async function publication(page, visitor, preferences) {
    const editor = base + '/wp-admin/admin.php?page=gigpress/gigpress.php';
    const action = value => page.locator('.gp-entry-savebar [name=gp_publication][value=' + value + ']');
    const save = async value => {
        await Promise.all([page.waitForNavigation(), action(value).press('Enter')]);
    };
    const listings = async () => {
        const ids = {};
        for (const [type, url] of Object.entries(preferences.pages)) {
            assert.equal((await visitor.goto(url)).status(), 200);
            ids[type] = await visitor.locator('tr.gigpress-row[data-upgrade-theme=retained]')
                .evaluateAll(rows => rows.map(row => Number(row.dataset.showId)));
            assert.ok(preferences.ids.every(id => ids[type].includes(id)), 'Original shows remain public on ' + type);
        }
        return ids;
    };
    const before = await listings();
    await page.goto(editor + '&gpaction=edit&show_id=' + preferences.ids[0]);
    assert.equal(await action('update').count(), 1);
    assert.equal(await action('draft').count(), 0);
    const artist = await page.inputValue('#show_artist_id');
    const venue = await page.inputValue('#show_venue_id');
    await page.goto(editor);
    assert.equal(await page.locator('#show_form button[type=submit]').first().getAttribute('value'), 'draft');
    await page.fill('#show_date', '2036-09-11');
    await page.selectOption('#show_artist_id', artist);
    await page.selectOption('#show_venue_id', venue);
    await page.selectOption('#gp_hh', '19');
    await page.selectOption('#gp_min', '30');
    await page.fill('#gp_sec', '18');
    await page.selectOption('#show_timezone', 'Europe/Vienna');
    await Promise.all([page.waitForNavigation(), page.locator('[name=gp_preview_time]').press('Enter')]);
    assert.ok(await page.inputValue('[name=gp_time_confirm]'));
    await save('draft');
    assert.match(await page.locator('#message').innerText(), /Draft saved/);
    const edit = new URL(await page.getByRole('link', {name: 'Edit saved show'}).getAttribute('href'), base);
    const id = Number(edit.searchParams.get('show_id'));
    assert.ok(id > 0 && !preferences.ids.includes(id));
    await page.goto(edit.href);
    await page.selectOption('#show_status', 'soldout');
    await save('draft');
    assert.match(await page.locator('#message').innerText(), /Draft saved/);
    assert.deepEqual(await listings(), before);
    await save('publish');
    assert.match(await page.locator('#message').innerText(), /Show published/);
    assert.equal(Number(await page.inputValue('#show_id')), id);
    assert.equal(await page.inputValue('#show_status'), 'soldout');
    assert.equal(await page.inputValue('#show_date'), '2036-09-11');
    assert.equal(await page.inputValue('#show_timezone'), 'Europe/Vienna');
    assert.equal(await page.inputValue('#gp_hh'), '19');
    assert.equal(await page.inputValue('#gp_min'), '30');
    assert.equal(await page.inputValue('#gp_sec'), '18');
    for (const [type, rows] of Object.entries(await listings())) {
        assert.equal(rows.filter(n => n === id).length, 1, 'Expected one published ' + type + ' row');
        assert.deepEqual(rows.filter(n => n !== id), before[type]);
    }

    const list = base + '/wp-admin/admin.php?page=gigpress-shows&scope=all&view_show_id=';
    const follow = async control => Promise.all([page.waitForNavigation(), control.press('Enter')]);
    await page.goto(list + id);
    await follow(page.getByRole('link', {name: 'Copy as draft for show #' + id, exact: true}));
    assert.equal(await page.inputValue('#show_timezone'), 'Europe/Vienna');
    assert.equal(await page.inputValue('#gp_sec'), '18');
    assert.equal(await action('publish').count(), 0);
    await page.fill('#show_date', '2036-09-12');
    await follow(page.locator('[name=gp_preview_time]'));
    await save('draft');
    const copy = new URL(await page.getByRole('link', {name: 'Edit saved show'}).getAttribute('href'), base);
    const copyId = Number(copy.searchParams.get('show_id'));
    assert.ok(copyId > 0 && copyId !== id && !preferences.ids.includes(copyId));
    const select = async () => {
        await page.goto(list + copyId + '&gp_visibility=draft');
        assert.equal(await page.locator('.gp-show-publication').innerText(), 'Draft');
        await page.locator('#gp-select-show-' + copyId).press('Space');
    };
    const published = await listings();
    await select();
    await follow(page.getByRole('button', {name: 'Preview selected drafts'}));
    assert.deepEqual(await page.locator('.gp-draft-preview tr.gigpress-row')
        .evaluateAll(rows => rows.map(row => Number(row.dataset.showId))), [copyId]);
    assert.deepEqual(await listings(), published);
    await select();
    await follow(page.getByRole('button', {name: 'Publish selected drafts'}));
    const review = await page.locator('.gp-publish').innerText();
    assert.ok(review.includes('2036-09-12 19:30:18') && review.includes('Europe/Vienna'));
    await follow(page.getByRole('button', {name: 'Publish 1 draft now'}));
    assert.ok((await page.locator('.gp-publish').innerText()).includes('Published 1 · Skipped 0 · Failed 0'));
    for (const [type, rows] of Object.entries(await listings())) {
        assert.equal(rows.filter(n => n === copyId).length, 1);
        assert.deepEqual(rows.filter(n => n !== copyId), published[type]);
    }
}
async function run(browser) {
    if (network) site('network');
    site('prepare');
    const page = await login(browser, 'browser-admin');
    const original = await calendar(page, 'all');
    const stable = await calendar(page, 'stable');
    const state = snapshot();
    assert.equal(state.version, legacy);
    assert.equal(state.network, network);
    assert.equal(state.active, true);
    const preserved = async version => {
        assert.deepEqual(snapshot(), { ...state, version });
        // Never print historical UID values, which can include a site administrator's email.
        assert.ok(isDeepStrictEqual(await calendar(page, 'all'), original), 'All-dates identities changed');
        assert.ok(isDeepStrictEqual(await calendar(page, 'stable'), stable), 'Stable identities changed');
    };
    console.error('Testing manual ZIP replacement on ' + process.argv[2]);
    await page.goto(admin + 'plugin-install.php?tab=upload');
    await page.setInputFiles('#pluginzip', file(`gigpress-${previous}.zip`));
    await Promise.all([page.waitForNavigation(), page.click('#install-plugin-submit')]);
    await Promise.all([page.waitForNavigation(), page.click('.update-from-upload-overwrite')]);
    // Let WordPress finish loading the pinned release before the CLI inspects its upgrade journal.
    await page.waitForLoadState('networkidle');
    const landing = await page.goto(admin + 'plugins.php', {waitUntil: 'networkidle'});
    assert.equal(landing.status(), 200);
    await preserved(previous);

    const candidate = { wordpress: state.wordpress, php: state.php, source: previous, target,
        sha256: digest(`gigpress-${target}.zip`), manifest_sha256: digest(`gigpress-${target}.manifest.json`) };
    if (process.argv[2] === 'tour') {
        const upgrade = async () => {
            site('cold');
            await page.goto(admin + 'plugins.php');
            await page.locator(row + ' .update-link').waitFor();
            const result = await update(page);
            assert.equal(result.success, true, 'Tour site update failed');
        };
        const visitor = await browser.newPage({ javaScriptEnabled: false });
        await visitor.route('**/*', route => route.request().url().startsWith(base + '/') ? route.continue() : route.abort());
        const tour = await require('./journey.cjs').journey({ page, visitor, base, site, upgrade, candidate, file });
        execFileSync('docker', ['compose', 'exec', '-T', 'wordpress', 'test', '!', '-s', '/tmp/gigpress-browser-errors.log']);
        console.log(JSON.stringify(tour));
        return;
    }
    const privateIDs = JSON.parse(site('seed-ticket-upgrade'));
    assert.equal(new Set(privateIDs).size, 2);
    const ticketRecovery = {source: previous, checked: 0, legacy: 1, draft: 1, scheduled: 1};
    const preferences = JSON.parse(site('save-preferences'));
    assert.equal(preferences.version, previous);
    assert.equal(preferences.events, 26);
    assert.equal(preferences.date, '2036-05-04');
    assert.match(preferences.digest, /^[0-9a-f]{64}$/);
    assert.equal(preferences.ids.length, 26);
    assert.deepEqual(Object.keys(preferences.reviews), ['destination', 'schedule', ...preferences.ids.map(id => 'show-' + id)]);
    for (const digest of Object.values(preferences.reviews)) assert.match(digest, /^[0-9a-f]{64}$/);
    assert.deepEqual(Object.keys(preferences.pages), ['block', 'shortcode']);
    const visitor = await browser.newPage({ javaScriptEnabled: false });
    await visitor.route('**/*', route => route.request().url().startsWith(base + '/') ? route.continue() : route.abort());
    const checkRoutes = require('./subscriptions.cjs').subscriptions(visitor, base, site);
    const pending = site('begin-pending');
    assert.match(pending, /^[0-9a-f]{64}$/);
    let subscriptionRoutes;
    const publicPages = async () => {
        for (const [type, url] of Object.entries(preferences.pages)) {
            assert.equal(new URL(url).origin, base);
            assert.equal((await visitor.goto(url)).status(), 200);
            assert.equal(visitor.url(), url);
            assert.equal(await visitor.locator('.wp-block-gigpress-shows').count(), type === 'block' ? 1 : 0);
            const rows = visitor.locator('tr.gigpress-row');
            assert.equal(await rows.count(), 26);
            assert.equal(await visitor.locator('a.gigpress-tickets-link[href="https://tickets.example.org/legacy"]').count(), 1);
            assert.ok((await visitor.innerText('body')).includes('67699199'));
            assert.ok(!/private-(draft|scheduled)|6769910[01]/.test(await visitor.content()));
            const ids = await rows.evaluateAll(items => items.filter(item => item.dataset.upgradeTheme === 'retained')
                .map(item => Number(item.dataset.showId)));
            assert.deepEqual(ids, preferences.ids, 'Published ' + type + ' must use the original theme override for all shows');
        }
    };
    const reuse = async version => {
        assert.deepEqual(JSON.parse(site('reuse-preferences')), { ...preferences, version });
        assert.equal(site('check-pending'), pending, 'pinned review changed during the native update');
        await publicPages();
        await preserved(version);
        for (const id of privateIDs) {
            assert.ok(id > 0 && !preferences.ids.includes(id));
            const response = await visitor.request.get(base + '/?feed=gigpress-ical&show_id=' + id);
            assert.equal(response.status(), 200);
            assert.ok(!/BEGIN:VEVENT|private-(draft|scheduled)|6769910[01]/.test(await response.text()));
        }
        ticketRecovery.checked++;
        subscriptionRoutes = await checkRoutes();
    };
    await reuse(previous);

    // A standard visit must discover the update without a forced check.
    site('cold');
    await page.goto(admin + 'plugins.php');
    await page.locator(row + ' .update-link').waitFor();
    const subscriber = await login(browser, 'browser-subscriber');
    // WordPress initializes the profile form in a jQuery ready handler used by beforeunload.
    await subscriber.evaluate(() => new Promise(resolve => window.jQuery(() => resolve())));
    const denied = await subscriber.goto(admin + 'plugins.php');
    assert.equal(denied.status(), 403);
    assert.equal(await subscriber.locator(row + ' .update-link').count(), 0);
    await subscriber.close();
    site('offline');
    await page.goto(admin + 'update-core.php?force-check=1');
    assert.match(await page.innerText('body'), /GigPress could not verify the GitHub release/);
    await page.goto(admin + 'plugins.php');
    assert.equal(await page.locator(row).count(), 0);
    site('core-offline');
    site('cold');
    await page.goto(admin + 'update-core.php?force-check=1');
    await page.goto(admin + 'plugins.php');
    await page.locator(row + ' .update-link').waitFor();
    site('ok');
    await page.locator(row + ' .open-plugin-details-modal').click();
    const modal = page.frameLocator('#TB_iframeContent');
    await modal.getByText(`GigPress upgrade to ${target}`, { exact: false }).first().waitFor();
    const details = await modal.locator('body').innerText();
    assert.match(details, /7\.0/);
    assert.match(details, /8\.3/);
    await page.click('#TB_closeWindowButton');

    console.error('Checking failure before replacement and retry from Plugins');
    site('bad-zip');
    const failed = await update(page);
    assert.equal(failed.success, false);
    assert.match(failed.data.errorMessage, /verify the installation ZIP/);
    await page.locator(row + ' .update-message.notice-error').getByText(/verify the installation ZIP/).waitFor();
    await reuse(previous);
    site('ok');
    await page.goto(admin + 'update-core.php?force-check=1');
    await page.goto(admin + 'plugins.php');
    const result = await update(page);
    assert.equal(result.success, true, result.data?.errorMessage);
    await reuse(target);
    const legacyDraft = JSON.parse(site('legacy-review'));
    const pinnedDraft = JSON.parse(site('finish-pending'));
    assert.notEqual(legacyDraft.id, pinnedDraft.id);
    for (const id of [legacyDraft.id, pinnedDraft.id]) {
        assert.ok(id > 0 && !preferences.ids.includes(id));
        const download = await visitor.request.get(base + '/?feed=gigpress-ical&show_id=' + id);
        assert.equal(download.status(), 200);
        assert.doesNotMatch(await download.text(), /BEGIN:VEVENT/);
    }
    await publicPages();
    const refreshed = await checkRoutes();
    assert.deepEqual(refreshed, {...subscriptionRoutes, reads: subscriptionRoutes.reads + 8});
    const reviewRecovery = { source: previous, published: pinnedDraft.published, private: pinnedDraft.private,
        reads: refreshed.reads - subscriptionRoutes.reads };
    assert.deepEqual(reviewRecovery, {source: previous, published: 26, private: 2, reads: 8});
    assert.deepEqual(await visitor.context().cookies(), []);
    await require('../timezones.cjs').upgradedVenue(page, base);
    const tour = process.argv[3] === 'both' && !network ? await require('./transfer.cjs').receive({
        page, visitor, base, site, file, candidate
    }) : undefined;
    await publication(page, visitor, preferences);
    await visitor.close();
    await page.goto(admin + 'plugins.php');
    assert.equal(await page.locator(row).count(), 0);
    site('deactivate');
    site('inactive');
    execFileSync('docker', ['compose','exec','-T','wordpress','test','!','-s','/tmp/gigpress-browser-errors.log']);
    console.log(JSON.stringify({ status: 'PASS', mode: process.argv[2], wordpress: state.wordpress, php: state.php,
        chromium: browser.version(), manual: `${legacy} -> ${previous}`, native: `${previous} -> ${target}`, preserved: true, subscriptionRoutes, tour,
        csvProfileReused: true, calendarPresetReused: true, listingPresetReused: true,
        publicationWorkflow: true, draftManagement: true, legacyReviewPrivate: true, reviewRecovery, ticketRecovery,
        timezoneUpgradePreserved: true, venueTimezoneWorkflow: true, reviewFingerprintsPreserved: true,
        showPreferencesPreserved: true, publishedListingsPreserved: true, themeOverridePreserved: true,
        baseline: { version: previous, sha256: digest(`gigpress-${previous}.zip`),
            manifest_sha256: digest(`gigpress-${previous}.manifest.json`) },
        sha256: digest(`gigpress-${target}.zip`), manifest_sha256: digest(`gigpress-${target}.manifest.json`),
        subscriber: 'no update action', unavailable: true, retry: true, inactive: true, calendarIDs: original.length + stable.length }));
}
(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH, headless: true });
    try { await run(browser); } finally { await browser.close(); }
})().catch(err => { console.error(err.message); process.exitCode = 1; });
