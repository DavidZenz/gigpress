'use strict';
// Consume the two tours created by multiple-date-scheduling.cjs on the owned visitor fixture.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const { chromium } = require('playwright');
const { observeCalendars } = require('./tour-calendars.cjs');
const session = JSON.parse(fs.readFileSync(process.argv[2], 'utf8'));
assert.equal(session.schema, 'gigpress-browser-session/v1');
assert.match(session.url, /^http:\/\/127\.0\.0\.1:\d+$/);
const snapshot = () => JSON.parse(execFileSync('bash', ['tests/compat/run.sh', 'browser-fixture',
    '--action', 'tour-snapshot', '--session', process.argv[2]], { encoding: 'utf8' }));
const root = page => page.locator('.gp-move');
const named = (page, name, role = 'button') => page.getByRole(role, { name, exact: true }).first();
const errors = [];

async function go(page, name, role) {
    const [response] = await Promise.all([page.waitForNavigation(), named(page, name, role).press('Enter')]);
    assert.equal(response.status(), 200, name);
    assert.doesNotMatch(page.url(), /gp_move=|gp_command|gp_days|gp_direction|_wpnonce/);
}

async function screen(page, heading, step, js) {
    const panel = root(page);
    assert.equal(await panel.locator('h1').innerText(), heading);
    const original = page.viewportSize();
    const widths = process.env.GIGPRESS_MOVE_LAYOUT === '1' ? [320,375,414,520,600,782,783,842,960,1024,1041,1280,1440] : [original.width];
    for (const width of widths) {
        if (widths.length > 1) await page.setViewportSize({ width, height: 960 });
        const issues = await panel.evaluate(el => {
            const found = [];
            const ids = [...el.querySelectorAll('[id]')].map(e => e.id);
            if (new Set(ids).size !== ids.length) found.push('duplicate ID');
            if (el.scrollWidth > el.clientWidth + 1 || el.getBoundingClientRect().right > innerWidth + 1) found.push('panel');
            for (const control of el.querySelectorAll('input:not([type=hidden]), select, a, button, .gp-move-dates div')) {
                const r = control.getBoundingClientRect();
                if (r.height && (r.right > innerWidth + 1 || r.left < -1)) found.push(control.name || control.textContent);
                if (control.matches('input, select') && !control.labels.length) found.push('missing label ' + control.name);
            }
            return found;
        });
        assert.deepEqual(issues, [], step + ' at ' + width + ' ' + JSON.stringify(issues));
        if (js && process.env.GIGPRESS_MOVE_AXE === '1' && [320,1280].includes(width)) {
            if (!await page.evaluate(() => Boolean(window.axe))) await page.addScriptTag({ path: require.resolve('axe-core/axe.min.js') });
            const issues = await page.evaluate(async () => {
                const results = await window.axe.run('.gp-move', { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] });
                return results.violations.map(v => [v.id, v.nodes.map(n => n.target)]);
            });
            assert.deepEqual(issues, [], step + ' ' + JSON.stringify(issues));
        }
    }
    await page.setViewportSize(original);
    if (process.argv[3]) await panel.screenshot({ path: path.join(process.argv[3], 'move-' + step + (js ? '-js' : '-native') + '.png') });
}

async function select(page, url, ids) {
    assert.equal((await page.goto(url)).status(), 200);
    const left = new Set(ids);
    let count = 0;
    for (let n = 1; left.size; n++) {
        const onPage = await page.locator('.gp-show-row input[type=checkbox]').evaluateAll(list => list.map(el => el.value));
        const needed = onPage.filter(id => left.has(id));
        if (needed.length) count++;
        for (const id of needed) {
            await page.locator('#gp-select-show-' + id).press('Space');
            left.delete(id);
        }
        if (left.size) {
            const label = 'Page ' + (n + 1);
            assert.ok(await named(page, label).isVisible(), 'Missing shows ' + [...left].join(','));
            await go(page, label);
        }
    }
    return count;
}

async function editStatus(page, url, ids, status) {
    await select(page, url, ids);
    await go(page, 'Edit selected shows');
    await page.locator('[name="gp_modes[show_status]"]').selectOption('set');
    await page.locator('[name="gp_values[show_status]"]').selectOption(status);
    await go(page, 'Review changes');
    await go(page, 'Confirm changes');
    assert.match(await page.locator('.gp-bulk [role=status]').innerText(),
        new RegExp('Changed ' + ids.length + ' · Unchanged 0 · Conflicts 0 · Failed 0'));
}

async function move(page, url, moved, js, first) {
    assert.equal(await select(page, url, moved), 2);
    await go(page, 'Review selection');
    const chosen = () => page.locator('.gp-show-row input:checked').evaluateAll(nodes => nodes.map(n => n.value));
    assert.deepEqual(await chosen(), moved);
    await go(page, 'Reschedule selected shows');
    const days = page.getByLabel('Number of days');
    if (first) {
        await screen(page, 'Reschedule selected shows', 'entry', js);
        await days.fill('-2');
        await go(page, 'Preview dates');
        assert.match(await root(page).getByRole('alert').innerText(), /positive whole number/);
        assert.equal(await days.getAttribute('aria-invalid'), 'true');
        assert.equal(await days.getAttribute('aria-describedby'), await root(page).getByRole('alert').getAttribute('id'));
        await screen(page, 'Reschedule selected shows', 'invalid', js);
        await page.getByLabel('Direction').selectOption('earlier');
        await days.fill('2');
        await go(page, 'Preview dates');
        await go(page, 'Change dates');
        assert.equal(await days.inputValue(), '2');
        assert.equal(await page.getByLabel('Direction').inputValue(), 'earlier');
        await go(page, 'Cancel');
        assert.deepEqual(await chosen(), moved);
        await go(page, 'Reschedule selected shows');
    }
    await days.fill('10');
    await go(page, 'Preview dates');
    if (first) await screen(page, 'Review new dates', 'review', js);
    assert.match(await root(page).innerText(), /Will move 3 · Will skip 0/);
    assert.match(await root(page).innerText(), /Time not specified/);
    assert.equal(await root(page).locator('.gp-move-dates').count(), 3);
    await named(page, 'Jump to actions', 'link').press('Enter');
    await page.locator('#gp-move-actions:focus').waitFor();
    await page.keyboard.press('Tab');
    assert.ok(await named(page, 'Move 3 shows').evaluate(el => el === document.activeElement));
    await go(page, 'Move 3 shows');
    if (first) await screen(page, 'Rescheduling results', 'moved', js);
    assert.match(await root(page).getByRole('status').innerText(), /Moved 3 · Skipped 0 · Failed 0/);
}

function shift(date) {
    const value = new Date(date + 'T00:00:00Z');
    value.setUTCDate(value.getUTCDate() + 10);
    return value.toISOString().slice(0, 10);
}

async function listings(page, pages, shows) {
    for (const [type, url] of Object.entries(pages)) {
        assert.equal(new URL(url).origin, session.url);
        assert.equal((await page.goto(url)).status(), 200);
        assert.equal(page.url(), url);
        assert.equal(await page.locator('.wp-block-gigpress-shows').count(), type === 'block' ? 1 : 0);
        const actual = await page.locator('tr.gigpress-row').evaluateAll(list => list.map(el => ({
            id: el.dataset.showId, date: el.querySelector('.gigpress-date').textContent.trim().replace(/\s+[–-]\s+/g, ' - '),
            label: el.querySelector('.gigpress-event-status')?.textContent.trim() || ''
        })));
        assert.deepEqual(actual.map(r => r.id).sort(), shows.filter(r => r.show_status !== 'deleted').map(r => r.show_id).sort());
        const times = await page.locator('tr.gigpress-info').evaluateAll(list => Object.fromEntries(list.map(el => {
            const time = [...el.querySelectorAll('.gigpress-info-item')].find(item =>
                item.querySelector('.gigpress-info-label')?.textContent.trim() === 'Time:');
            return [el.dataset.showId, time?.textContent.trim() || ''];
        })));
        for (const row of shows.filter(r => r.show_notes === 'Tour — twelve independent performances')) {
            const visible = actual.find(r => r.id === row.show_id);
            assert.ok(visible.date.includes(row.show_date + ' - ' + row.show_expire), type + ' #' + row.show_id + ' ' + visible.date);
            assert.equal(visible.label, { cancelled: 'Cancelled', soldout: 'Sold Out', active: '' }[row.show_status]);
            assert.equal(times[row.show_id], row.show_time === '00:00:01' ? '' : 'Time: ' + row.show_time + '.');
        }
    }
}

async function workflow(browser, js) {
    const context = await browser.newContext({ javaScriptEnabled: js, reducedMotion: 'reduce', viewport: { width: js ? 1280 : 320, height: 960 } });
    context.setDefaultTimeout(18000);
    context.on('page', p => p.on('pageerror', e => errors.push(e.message)));
    const page = await context.newPage();
    await page.goto(session.url + '/wp-login.php');
    if (js) await page.locator('#user_login:focus').waitFor();
    await page.fill('#user_login', session.admin_user);
    await page.fill('#user_pass', session.password);
    await Promise.all([page.waitForURL(/wp-admin/), page.click('#wp-submit')]);
    const visitor = await browser.newPage({ javaScriptEnabled: false });
    const artist = js ? '3' : '1';
    // The block theme can create its default Navigation post on the first public request.
    assert.equal((await visitor.goto(session.url + '/')).status(), 200);
    const { snapshot: original, pages } = snapshot();
    const tour = original.shows.filter(row => row.show_artist_id === artist && row.show_notes === 'Tour — twelve independent performances');
    assert.equal(tour.length, 12);
    const ids = tour.map(row => row.show_id);
    const moved = [ids[2], ids[3], ids[11]];
    const cancelled = ids[5];
    const sold = [ids[6], ids[8]];
    const year = tour[0].show_date.slice(0, 4);
    const url = session.url + '/wp-admin/admin.php?page=gigpress-shows&scope=all&sort=asc&limit=10&artist_id=' + artist
        + '&gp_from=' + year + '-03-01&gp_through=' + year + '-06-30';
    const performer = original.artists.find(row => row.artist_id === artist).artist_name;
    const refresh = observeCalendars(visitor, session.url, artist, ids, snapshot, { wp: session.wp, js, performer });
    async function verify(stage) {
        const expected = structuredClone(original);
        const changed = [];
        for (const row of expected.shows) {
            const id = row.show_id;
            if (stage !== 'original' && stage !== 'restored' && moved.includes(id)) {
                row.show_date = shift(row.show_date);
                row.show_expire = shift(row.show_expire);
                changed.push(id);
            }
            if (stage === 'final' && (id === cancelled || sold.includes(id))) {
                row.show_status = id === cancelled ? 'cancelled' : 'soldout';
                changed.push(id);
            }
        }
        if (stage === 'final') {
            assert.equal(changed.length, 6);
            assert.equal(ids.filter(id => !changed.includes(id)).length, 6);
        }
        const current = snapshot();
        assert.deepEqual(current.snapshot, expected, 'Only the reviewed dates or statuses may change at ' + stage);
        assert.deepEqual(current.pages, pages);
        await listings(visitor, pages, expected.shows);
        await refresh(stage, expected.shows);
    }
    await verify('original');
    await select(page, url, [ids[0]]);
    await go(page, 'Reschedule selected shows');
    await page.getByLabel('Number of days').fill('7');
    await go(page, 'Preview dates');
    await screen(page, 'Review new dates', 'conflict', js);
    assert.ok((await root(page).innerText()).includes('Show #' + ids[1] + ' matched'));
    assert.match(await root(page).innerText(), /No shows can move/);
    assert.doesNotMatch(await root(page).innerText(), /Confirm within/);
    assert.equal(await root(page).locator('[name="gp_command[confirm]"]').count(), 0);
    await go(page, 'Cancel');
    await move(page, url, moved, js, true);
    await verify('moved');
    await go(page, 'Back to Shows', 'link');
    await go(page, 'Rescheduling history', 'link');
    await screen(page, 'Rescheduling history', 'history', js);
    const descriptions = await root(page).getByRole('button', { name: 'View results' }).evaluateAll(buttons =>
        buttons.map(button => button.getAttribute('aria-describedby').split(' ')
            .map(id => button.form.querySelector('#' + id).textContent.trim()).join(' ')));
    assert.ok(descriptions[0].includes('#' + moved[0]) && descriptions[0].includes('10 days later'));
    await go(page, 'View results');
    await go(page, 'Undo rescheduling');
    await screen(page, 'Rescheduling results', 'restored', js);
    assert.match(await root(page).getByRole('status').innerText(), /Restored 3 · Undo skipped 0 · Undo failed 0/);
    assert.equal(await root(page).getByText('Restored dates', { exact: true }).count(), 3);
    assert.equal(await root(page).getByText('Moved', { exact: true }).count(), 0);
    assert.equal(await named(page, 'Undo rescheduling').count(), 0);
    await verify('restored');
    await move(page, url, moved, js, false);
    await editStatus(page, url, [cancelled], 'cancelled');
    await editStatus(page, url, sold, 'soldout');
    await verify('final');
    await visitor.close();
    await context.close();
}

async function main() {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH });
    try {
        for (const js of [false, true]) await workflow(browser, js);
        assert.deepEqual(errors, []);
        snapshot(); // Reject PHP diagnostics from the last public requests too.
        console.log('PASS: twelve-show rescheduling, Undo, published listings and repeated calendar refreshes with and without scripts');
    } finally { await browser.close(); }
}

main().catch(error => {
    console.error(String(error.stack || error).replace(/(gp_move|gp_selection|_wpnonce)=[^&\s]+/g, '$1=[redacted]'));
    process.exitCode = 1;
});
