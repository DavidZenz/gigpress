'use strict';
// Run only against the synthetic, loopback-only browser fixture created by run.sh.
const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const session = JSON.parse(fs.readFileSync(process.argv[2], 'utf8'));
assert.equal(session.schema, 'gigpress-browser-session/v1');
assert.match(session.url, /^http:\/\/127\.0\.0\.1:\d+$/);
const settings = session.url + '/wp-admin/admin.php?page=gigpress-settings#gp-calendar-builder';
const preview = '#gp-calendar-builder';
const output = '#gp-calendar-outputs';
const url = '#gigpress-ical-all-url';
const shortcode = '#gp-calendar-shortcode';
const errors = [];

async function login(browser, js = true) {
    // Five real artist submissions follow in quick succession. Avoid overlapping WordPress view transitions.
    const page = await browser.newPage({ javaScriptEnabled: js, reducedMotion: 'reduce', viewport: { width: 1440, height: 980 } });
    page.setDefaultTimeout(10000);
    page.on('pageerror', err => errors.push(err.message));
    await page.goto(session.url + '/wp-login.php');
    // WordPress sets focus after a delay when scripts are enabled.
    if (js) await page.locator('#user_login:focus').waitFor();
    await page.fill('#user_login', session.admin_user);
    await page.fill('#user_pass', session.password);
    assert.ok(await page.locator('#loginform:valid').isVisible(), 'WordPress login form is incomplete');
    await Promise.all([page.waitForURL(/wp-admin/), page.click('#wp-submit')]);
    await page.goto(settings);
    await page.locator(preview).waitFor();
    return page;
}

async function screenshot(page, name) {
    if (process.argv[3]) await page.locator(preview).screenshot({ path: path.join(process.argv[3], name + '.png') });
}

async function waitForResult(page, expectedURL) {
    await page.waitForFunction(({ field, target }) => document.querySelector(field).value === target,
        { field: url, target: expectedURL });
    assert.ok(await page.isVisible(output));
}

async function checkLayout(page, width, name) {
    await page.setViewportSize({ width, height: 1250 });
    const fits = await page.locator(preview).evaluate(panel =>
        panel.scrollWidth <= panel.clientWidth + 1 && panel.getBoundingClientRect().right <= innerWidth &&
        [...panel.querySelectorAll('input, button, select')].every(control =>
            control.getBoundingClientRect().right <= panel.getBoundingClientRect().right + 1));
    assert.ok(fits, 'Calendar controls fit at ' + width + 'px');
    await screenshot(page, name);
}

async function exerciseCopy(page) {
    await page.evaluate(() => {
        window.copyCalls = [];
        Object.defineProperty(navigator, 'clipboard', { configurable: true, value: {
            writeText(text) {
                window.copyCalls.push(text);
                return new Promise(resolve => { window.confirmCopy = resolve; });
            }
        }});
    });
    const button = page.locator('#gigpress-ical-all-copy');
    const status = page.locator('#gigpress-ical-all-copy-status');
    await page.locator(url).focus();
    await page.keyboard.press('Tab');
    assert.ok(await button.evaluate(el => el === document.activeElement));
    await page.keyboard.press('Enter');
    assert.ok(await button.isDisabled());
    await button.evaluate(el => el.click());
    assert.equal(await status.textContent(), '');
    assert.deepEqual(await page.evaluate(() => window.copyCalls), [await page.inputValue(url)]);
    await page.evaluate(() => window.confirmCopy());
    await page.waitForFunction(() => !document.querySelector('#gigpress-ical-all-copy').disabled);
    assert.match(await status.textContent(), /URL copied/);

    await page.evaluate(() => {
        navigator.clipboard.writeText = () => Promise.reject(new Error('Clipboard unavailable'));
        document.execCommand = () => false;
    });
    for (const [field, id] of [[url, '#gigpress-ical-all-copy'], [shortcode, '#gp-calendar-shortcode-copy']]) {
        await page.click(id);
        await page.waitForFunction(selector => document.querySelector(selector).textContent.includes('manual'), id + '-status');
        assert.ok(await page.locator(field).evaluate(el =>
            document.activeElement === el && el.selectionStart === 0 && el.selectionEnd === el.value.length));
    }
    await page.evaluate(() => { navigator.clipboard.writeText = async text => { window.copyCalls.push(text); }; });
    await page.click('#gp-calendar-shortcode-copy');
    assert.equal(await page.evaluate(() => window.copyCalls.at(-1)), await page.inputValue(shortcode));
    assert.match(await page.textContent('#gp-calendar-shortcode-copy-status'), /Shortcode copied/);
    await page.evaluate(() => {
        Object.defineProperty(navigator, 'clipboard', { value: undefined });
        document.execCommand = command => command === 'copy';
    });
    await button.click();
    assert.match(await status.textContent(), /URL copied/);
}

async function choose(page, group, label) {
    const box = page.locator(group).getByRole('checkbox', { name: label, exact: true });
    await box.press('Space');
    assert.ok(await box.isChecked());
    return box.inputValue();
}

async function preset(page, action) {
    await Promise.all([page.waitForNavigation(), page.locator('button[name=gp_preset_action][value=' + action + ']').press('Enter')]);
    await page.locator(preview).waitFor();
}

async function run(browser) {
    const page = await login(browser);
    const allURL = session.url + '/?feed=gigpress-ical-all';
    const upcomingURL = session.url + '/?feed=gigpress-ical';
    const filteredURL = session.url + '/?feed=gigpress-ical-filtered';
    const artist = '#gp-calendar-artist';
    const tour = '#gp-calendar-tour';
    const venue = '#gp-calendar-venue';
    const scope = value => preview + ' input[value="' + value + '"][type=radio]';
    const initialLimit = await page.inputValue('#gp-setting-rss_limit');
    const initialTitle = await page.inputValue('#gp-setting-ical_all_title');
    assert.equal(await page.inputValue(url), allURL);
    assert.equal(await page.inputValue(shortcode), '[gigpress_ical_all]');
    assert.ok(await page.isChecked(scope('all')));
    assert.match(await page.innerText('#gp-calendar-summary'), /26 events/);
    assert.deepEqual(await page.evaluate(() => Array.from(new FormData(document.querySelector('form[action="options.php"]')).keys())
        .filter(key => /^gp_(calendar|preset|preview|confirm)/.test(key))), []);

    // Grow the disposable artist list through WordPress, as a site owner would.
    const longName = 'Festival ' + 'ChamberOrchestra'.repeat(7);
    if (!await page.locator(artist + ' label').filter({ hasText: longName }).count()) {
        await page.goto(session.url + '/wp-admin/admin.php?page=gigpress-artists');
        for (const name of ['North Ensemble', 'Lakeside Trio', 'Sunset Jazz', 'Winter Choir', longName]) {
            await page.fill('#artist_name', name);
            await Promise.all([page.waitForNavigation(), page.locator('form:has(#artist_name) input[type=submit]').click()]);
        }
        await page.goto(settings);
    }
    const search = page.getByRole('searchbox', { name: 'Search artists' });
    await search.fill('Band');
    assert.equal(await page.locator(artist + ' label:visible').count(), 1);
    await page.fill('#gp-setting-rss_limit', '1');
    await page.fill('#gp-setting-ical_all_title', 'Unsaved title');
    let saves = 0;
    page.on('request', req => { if (req.url().endsWith('/options.php')) saves++; });
    const a = await choose(page, artist, 'Browser Band');
    const t = await choose(page, tour, 'Browser Tour');
    const v = await choose(page, venue, 'Browser Hall — Vienna');
    const filters = '&artist=' + a + '&tour=' + t + '&venue=' + v;
    await waitForResult(page, filteredURL + filters);
    assert.equal(await page.inputValue(shortcode), '[gigpress_ical_all artist="' + a + '" tour="' + t + '" venue="' + v + '"]');
    assert.match(await page.innerText('#gp-calendar-title'), /Browser Band — Browser Tour at Browser Hall/);
    assert.doesNotMatch(await page.innerText('#gp-calendar-title'), /Unsaved title/);
    const anonymous = await browser.newContext();
    const response = await anonymous.request.get(await page.inputValue(url));
    assert.equal(response.status(), 200);
    assert.equal((await response.text()).match(/BEGIN:VEVENT/g).length, 26);
    assert.equal(await page.locator('#gp-calendar-sample li').count(), 3);
    await search.fill('North');
    const second = await choose(page, artist, 'North Ensemble');
    const multi = filteredURL + '&artist=' + a + ',' + second + '&tour=' + t + '&venue=' + v;
    await waitForResult(page, multi);
    assert.ok(await page.locator(artist).getByText('Browser Band').isVisible());
    assert.match(await page.locator('.gp-calendar-selected').first().textContent(), /North Ensemble/);
    assert.equal(await page.inputValue(shortcode), '[gigpress_ical_all artist="' + a + ',' + second + '" tour="' + t + '" venue="' + v + '"]');
    assert.equal(((await (await anonymous.request.get(multi)).text()).match(/BEGIN:VEVENT/g) || []).length, 26);
    await page.check(scope('upcoming'));
    await page.locator('#gp-calendar-summary').filter({ hasText: 'one artist' }).waitFor();
    assert.ok(await page.isHidden(output));
    await page.check(scope('all'));
    await waitForResult(page, multi);
    await page.locator(artist + ' input[value="' + second + '"]').uncheck();
    await waitForResult(page, filteredURL + filters);
    await search.fill('');
    await anonymous.close();
    await checkLayout(page, 1440, 'desktop');
    await exerciseCopy(page);
    await page.check(scope('upcoming'));
    await waitForResult(page, upcomingURL + filters);
    assert.ok(await page.isHidden(shortcode));
    assert.ok(await page.isHidden('#gp-calendar-shortcode-copy'));
    assert.match(await page.innerText('#gp-calendar-summary'), /26 events/);
    assert.match(await page.innerText('#gp-calendar-note'), /100/);
    await page.click('#gp-calendar-reset');
    await waitForResult(page, upcomingURL);
    assert.equal(await search.inputValue(), '');
    assert.ok(await page.locator(artist + ' label:visible').count() >= 8);
    await page.check(scope('all'));
    await waitForResult(page, allURL);
    await checkLayout(page, 375, 'mobile');
    const longID = await choose(page, artist, longName);
    await waitForResult(page, filteredURL + '&artist=' + longID);
    assert.match(await page.innerText('#gp-calendar-summary'), /^0 events/);
    await checkLayout(page, 320, 'narrow');

    // Hold an obsolete response while a new selection completes.
    let release;
    const holding = new Promise(resolve => { release = resolve; });
    const endpoint = '**/wp-admin/admin-ajax.php';
    const isPreview = request => request.url().endsWith('/wp-admin/admin-ajax.php') &&
        new URLSearchParams(request.postData()).get('action') === 'gigpress_calendar_preview';
    const interceptNextPreview = async handle => {
        let consumed = false;
        const intercept = async route => {
            if (consumed || !isPreview(route.request())) return route.continue();
            consumed = true;
            await handle(route);
        };
        await page.route(endpoint, intercept);
    };
    await interceptNextPreview(async route => {
        await holding;
        await route.fulfill({ json: { success: true, data: { title: 'Stale', url: 'old', summary: 'Stale', total: 999, shortcode: 'old' } } });
    });
    await Promise.all([page.waitForRequest(isPreview), page.locator(artist + ' input[value="' + a + '"]').check()]);
    assert.ok(await page.isHidden(output));
    assert.equal(await page.inputValue(url), '');
    await page.click('#gp-calendar-reset');
    await waitForResult(page, allURL);
    release();
    await page.unrouteAll({ behavior: 'wait' });
    assert.equal(await page.inputValue(url), allURL);
    assert.doesNotMatch(await page.innerText('#gp-calendar-summary'), /Stale/);

    await interceptNextPreview(route => route.fulfill({ status: 503, json: { success: false } }));
    await choose(page, artist, 'Browser Band');
    await page.locator('#gp-calendar-update').waitFor();
    assert.ok(await page.isHidden(output));
    await page.click('#gp-calendar-update');
    await waitForResult(page, filteredURL + '&artist=' + a);
    assert.equal(await page.inputValue('#gp-setting-rss_limit'), '1');
    assert.equal(saves, 0);
    await page.reload();
    assert.equal(await page.inputValue('#gp-setting-rss_limit'), initialLimit);
    assert.equal(await page.inputValue('#gp-setting-ical_all_title'), initialTitle);

    // A bookmarked selection can disappear between visits.
    await page.goto(settings.replace('#', '&gp_calendar[scope]=all&gp_calendar[artist]=99999999#'));
    assert.ok(await page.isHidden(output));
    await page.click('#gp-calendar-reset');
    await waitForResult(page, allURL);
    assert.ok(await page.isVisible(url));
    assert.ok(await page.isVisible(shortcode));

    // A public link follows the original filters through the entire private preset lifecycle.
    await choose(page, artist, 'Browser Band');
    await choose(page, artist, 'North Ensemble');
    const original = filteredURL + '&artist=' + a + ',' + second;
    await waitForResult(page, original);
    await page.fill('#gp-preset-name', 'Winter & spring');
    await preset(page, 'save');
    const presetId = await page.inputValue('#gp-preset-id');
    assert.ok(presetId);
    await page.goto(settings);
    await page.selectOption('#gp-preset-id', presetId);
    await preset(page, 'open');
    assert.equal(await page.inputValue(url), original);
    assert.equal(await page.locator(artist + ' input:checked').count(), 2);
    await page.fill('#gp-preset-name', 'Festival');
    await preset(page, 'rename');
    assert.equal(await page.textContent('#gp-preset-id option:checked'), 'Festival');
    assert.equal(await page.inputValue(url), original);
    await page.locator(artist + ' input[value="' + a + '"]').press('Space');
    await waitForResult(page, filteredURL + '&artist=' + second);
    await preset(page, 'update');
    assert.match(await page.innerText('#gp-calendar-summary'), /^0 events/);
    await checkLayout(page, 320, 'preset');
    const native = await login(browser, false);
    await native.selectOption('#gp-preset-id', presetId);
    await preset(native, 'open');
    assert.equal(await native.inputValue(url), filteredURL + '&artist=' + second);
    // After the fragment jump, the fixed toolbar can overlap pointer targets.
    // Use the labeled checkbox and verify its checked state before deletion.
    await choose(native, preview, 'Confirm deletion');
    await preset(native, 'delete');
    assert.equal(await native.locator('#gp-preset-id').count(), 0);
    const subscriber = await browser.newContext();
    const old = await subscriber.request.get(original);
    assert.equal(old.status(), 200);
    assert.equal(((await old.text()).match(/BEGIN:VEVENT/g) || []).length, 26);
    await subscriber.close();
    await Promise.all([native.waitForNavigation(), native.locator('#gp-calendar-reset').press('Enter')]);
    assert.equal(await native.inputValue(url), allURL);
    await choose(native, artist, 'Browser Band');
    await choose(native, artist, 'North Ensemble');
    await choose(native, venue, 'Browser Hall — Vienna');
    await Promise.all([native.waitForNavigation(), native.locator('#gp-calendar-update').press('Enter')]);
    assert.equal(await native.inputValue(url), filteredURL + '&artist=' + a + ',' + second + '&venue=' + v);
    assert.equal(await native.locator(artist + ' input:checked').count(), 2);
    await native.locator(artist + ' input[value="' + second + '"]').press('Space');
    await Promise.all([native.waitForNavigation(), native.locator('#gp-calendar-update').press('Enter')]);
    assert.equal(await native.inputValue(url), filteredURL + '&artist=' + a + '&venue=' + v);
    assert.equal(await native.inputValue(shortcode), '[gigpress_ical_all artist="' + a + '" venue="' + v + '"]');
    assert.ok(await native.isHidden('#gigpress-ical-all-copy'));
    // Exercise native radio navigation after the fragment jump. The fixed admin
    // toolbar can cover a pointer target at the top of the reloaded document.
    const allDates = native.locator(scope('all'));
    assert.ok(await allDates.isChecked());
    await allDates.press('ArrowRight');
    assert.ok(await native.isChecked(scope('upcoming')));
    await Promise.all([native.waitForNavigation(), native.locator('#gp-calendar-update').press('Enter')]);
    assert.equal(await native.inputValue(url), upcomingURL + '&artist=' + a + '&venue=' + v);
    assert.ok(await native.isHidden(shortcode));
    console.log('PASS: calendar builder private presets, multi-selection previews, copying, recovery, responsive layout and native forms in Chromium ' + browser.version());
}

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH, headless: true });
    try {
        await run(browser);
        assert.deepEqual(errors, []);
    } finally {
        await browser.close();
    }
})().catch(err => { console.error(err); process.exitCode = 1; });
