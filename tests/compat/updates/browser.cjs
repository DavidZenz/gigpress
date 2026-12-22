'use strict';
const assert = require('node:assert/strict');
const path = require('node:path');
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
    const page = await browser.newPage();
    page.setDefaultTimeout(45000);
    await page.route('**/*', route => route.request().url().startsWith(base + '/') ? route.continue() : route.abort());
    await page.goto(base + '/wp-login.php');
    await page.fill('#user_login', username);
    await page.fill('#user_pass', process.env.COMPAT_BROWSER_PASSWORD);
    await page.click('#wp-submit');
    await page.waitForURL(/\/wp-admin\//, { waitUntil: 'domcontentloaded' });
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
    assert.equal(state.version, '2.4.5');
    assert.equal(state.network, network);
    assert.equal(state.active, true);
    const preserved = async version => {
        assert.deepEqual(snapshot(), { ...state, version });
        assert.deepEqual(await calendar(page, 'all'), original);
        assert.deepEqual(await calendar(page, 'stable'), stable);
    };
    console.error('Testing manual ZIP replacement on ' + process.argv[2]);
    await page.goto(admin + 'plugin-install.php?tab=upload');
    await page.setInputFiles('#pluginzip', path.join(process.env.UPDATES_WORK, 'gigpress-2.5.0.zip'));
    await Promise.all([page.waitForNavigation(), page.click('#install-plugin-submit')]);
    await Promise.all([page.waitForNavigation(), page.click('.update-from-upload-overwrite')]);
    await preserved('2.5.0');

    // A standard visit must discover the update without a forced check.
    site('cold');
    await page.goto(admin + 'plugins.php');
    await page.locator(row + ' .update-link').waitFor();
    const subscriber = await login(browser, 'browser-subscriber');
    await subscriber.goto(admin + 'plugins.php');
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
    await modal.getByText('Synthetic calendar release 2.5.1', { exact: false }).first().waitFor();
    const details = await modal.locator('body').innerText();
    assert.match(details, /7\.0/);
    assert.match(details, /8\.3/);
    await page.click('#TB_closeWindowButton');

    console.error('Checking failure before replacement and retry from Plugins');
    site('bad-zip');
    const failed = await update(page);
    assert.equal(failed.success, false);
    assert.match(failed.data.errorMessage, /verify the installation ZIP/);
    await preserved('2.5.0');
    site('ok');
    await page.goto(admin + 'update-core.php?force-check=1');
    await page.goto(admin + 'plugins.php');
    const result = await update(page);
    assert.equal(result.success, true, result.data?.errorMessage);
    await preserved('2.5.1');
    await page.goto(admin + 'plugins.php');
    assert.equal(await page.locator(row).count(), 0);
    site('deactivate');
    site('inactive');
    execFileSync('docker', ['compose','exec','-T','wordpress','test','!','-s','/tmp/gigpress-browser-errors.log']);
    console.log(JSON.stringify({ status: 'PASS', mode: process.argv[2], wordpress: state.wordpress, php: state.php,
        chromium: browser.version(), manual: '2.4.5 -> 2.5.0', native: '2.5.0 -> 2.5.1', preserved: true,
        sha256: require('node:crypto').createHash('sha256').update(require('node:fs').readFileSync(
            path.join(process.env.UPDATES_WORK, 'gigpress-2.5.0.zip'))).digest('hex'),
        subscriber: 'no update action', unavailable: true, retry: true, inactive: true, calendarIDs: original.length + stable.length }));
}
(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH, headless: true });
    try { await run(browser); } finally { await browser.close(); }
})().catch(err => { console.error(err.message); process.exitCode = 1; });
