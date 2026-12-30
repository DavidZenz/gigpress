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
})().catch(error => { console.error(error); process.exitCode = 1; });
