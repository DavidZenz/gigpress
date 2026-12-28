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
    let subscriptionRoutes;
    const reuse = async version => {
        assert.deepEqual(JSON.parse(site('reuse-preferences')), { ...preferences, version });
        for (const [type, url] of Object.entries(preferences.pages)) {
            assert.equal(new URL(url).origin, base);
            assert.equal((await visitor.goto(url)).status(), 200);
            assert.equal(visitor.url(), url);
            assert.equal(await visitor.locator('.wp-block-gigpress-shows').count(), type === 'block' ? 1 : 0);
            const rows = visitor.locator('tr.gigpress-row');
            assert.equal(await rows.count(), 26);
            const ids = await rows.evaluateAll(items => items.filter(item => item.dataset.upgradeTheme === 'retained')
                .map(item => Number(item.dataset.showId)));
            assert.deepEqual(ids, preferences.ids, 'Published ' + type + ' must use the original theme override for all shows');
        }
        await preserved(version);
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
    await require('../timezones.cjs').upgradedVenue(page, base);
    const tour = process.argv[3] === 'both' && !network ? await require('./transfer.cjs').receive({
        page, visitor, base, site, file, candidate
    }) : undefined;
    await visitor.close();
    await page.goto(admin + 'plugins.php');
    assert.equal(await page.locator(row).count(), 0);
    site('deactivate');
    site('inactive');
    execFileSync('docker', ['compose','exec','-T','wordpress','test','!','-s','/tmp/gigpress-browser-errors.log']);
    console.log(JSON.stringify({ status: 'PASS', mode: process.argv[2], wordpress: state.wordpress, php: state.php,
        chromium: browser.version(), manual: `${legacy} -> ${previous}`, native: `${previous} -> ${target}`, preserved: true, subscriptionRoutes, tour,
        csvProfileReused: true, calendarPresetReused: true, listingPresetReused: true,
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
