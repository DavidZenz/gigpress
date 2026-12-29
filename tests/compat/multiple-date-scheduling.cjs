'use strict';
// Run after the visitor counts and before rescheduling. Each script mode creates its own tour.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');
const session = JSON.parse(fs.readFileSync(process.argv[2], 'utf8'));
assert.equal(session.schema, 'gigpress-browser-session/v1');
assert.match(session.url, /^http:\/\/127\.0\.0\.1:\d+$/);
const add = session.url + '/wp-admin/admin.php?page=gigpress/gigpress.php';
const errors = [];
const panel = page => page.locator('.gp-dates');
const field = (page, name) => page.locator('#gp-dates-' + name);
const rows = page => panel(page).locator('.gp-dates-rows li');
const names = (page, name, role = 'button') => page.getByRole(role, { name, exact: true });
// Keep the twelve Fridays in the upcoming calendar when this fixture runs in a later year.
let tourYear = Math.max(2027, new Date().getUTCFullYear() + 1);
while (new Date(Date.UTC(tourYear, 2, 5)).getUTCDay() !== 5) tourYear++;
const weekly = ['03-05', '03-12', '03-19', '03-26', '04-09', '04-16', '04-23', '04-30', '05-07', '05-14', '05-21', '05-28']
    .map(d => tourYear + '-' + d);

async function go(page, name, role = 'button') {
    const control = names(page, name, role).first();
    const [response] = await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), control.press('Enter')]);
    assert.equal(response.status(), 200, name);
    assert.doesNotMatch(page.url(), /gp_record|gp_input|gp_dates|2039-|_wpnonce/);
}

async function screen(page, heading, step, js) {
    const root = panel(page);
    assert.equal(await root.locator('h1').innerText(), heading);
    const original = page.viewportSize();
    const widths = process.env.GIGPRESS_DATES_LAYOUT === '1' ? [320,375,414,520,600,782,783,842,960,1024,1041,1280,1440] : [original.width];
    for (const width of widths) {
        if (widths.length > 1) await page.setViewportSize({ width, height: 960 });
        const issues = await root.evaluate(el => {
            const found = [];
            const ids = [...el.querySelectorAll('[id]')].map(e => e.id);
            if (new Set(ids).size !== ids.length) found.push('duplicate ID');
            if (el.scrollWidth > el.clientWidth + 1 || el.getBoundingClientRect().right > innerWidth + 1) found.push('panel');
            for (const radio of el.querySelectorAll('input[type=radio]')) {
                const label = radio.labels[0].getBoundingClientRect();
                const r = radio.getBoundingClientRect();
                if (r.bottom < label.top || r.top > label.bottom || r.left > label.left) found.push('misplaced ' + radio.id);
            }
            for (const control of el.querySelectorAll('input:not([type=hidden]), select, textarea, a, button, summary')) {
                const r = control.getBoundingClientRect();
                if (r.height && (r.right > innerWidth + 1 || r.left < -1)) found.push(control.id || control.textContent);
                if (control.matches('input, select, textarea') && !control.labels.length) found.push('missing label ' + control.name);
            }
            return found;
        });
        assert.deepEqual(issues, [], step + ' at ' + width + ': ' + JSON.stringify(issues));
        if (js && process.env.GIGPRESS_DATES_AXE === '1' && [320,1280].includes(width)) {
            if (!await page.evaluate(() => Boolean(window.axe))) await page.addScriptTag({ path: require.resolve('axe-core/axe.min.js') });
            const violations = await page.evaluate(async () => {
                const result = await window.axe.run('.gp-dates', { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] });
                return result.violations.map(v => [v.id, v.nodes.map(n => n.target)]);
            });
            assert.deepEqual(violations, [], step + ' ' + JSON.stringify(violations));
        }
    }
    await page.setViewportSize(original);
    if (process.argv[3]) await root.screenshot({ path: path.join(process.argv[3], 'schedule-' + step + (js ? '-js' : '-native') + '.png') });
}

async function enter(page, artist) {
    assert.equal((await page.goto(add)).status(), 200);
    await go(page, 'Multiple dates', 'link');
    await field(page, 'show_artist_id').selectOption(artist);
    await field(page, 'show_venue_id').selectOption('1');
    await field(page, 'show_tour_id').selectOption('1');
    await field(page, 'clock').fill('19:30:00');
}

async function competing(page, artist) {
    const other = await page.context().newPage();
    await enter(page, artist);
    await field(page, 'dates').fill('2039-01-03\n2039-01-04');
    await go(page, 'Review dates');
    await enter(other, artist);
    await field(other, 'dates').fill('2039-01-03');
    await go(other, 'Review dates');
    await go(other, 'Create 1 show');
    const link = await rows(other).locator('a').getAttribute('href');
    await go(page, 'Create 2 shows');
    assert.match(await panel(page).innerText(), /Saved 1 · Skipped 1 · Failed 0/);
    assert.equal(await rows(page).first().locator('a').getAttribute('href'), link);
    assert.equal(await rows(page).last().getAttribute('data-state'), 'saved');
    await other.close();
}

async function jumpToActions(page, expected) {
    await names(page, 'Jump to review actions', 'link').press('Enter');
    await page.locator('#gp-dates-actions:focus').waitFor();
    await page.keyboard.press('Tab');
    assert.equal(await names(page, expected).evaluate(el => el === document.activeElement), true);
}

async function workflow(browser, js) {
    const context = await browser.newContext({ javaScriptEnabled: js, reducedMotion: 'reduce', viewport: { width: js ? 1280 : 320, height: 960 } });
    context.setDefaultTimeout(12000);
    context.on('page', p => p.on('pageerror', e => errors.push(e.message)));
    const page = await context.newPage();
    await page.goto(session.url + '/wp-login.php');
    if (js) await page.locator('#user_login:focus').waitFor();
    await page.fill('#user_login', session.admin_user);
    await page.fill('#user_pass', session.password);
    await Promise.all([page.waitForURL(/wp-admin/), page.click('#wp-submit')]);
    const artist = js ? '3' : '1';
    await enter(page, artist);
    await screen(page, 'Multiple dates', 'entry', js);
    await field(page, 'dates').fill('2027-02-29');
    await go(page, 'Review dates');
    assert.match(await panel(page).getByRole('alert').innerText(), /valid date/);
    assert.equal(await field(page, 'dates').inputValue(), '2027-02-29');
    await field(page, 'dates').fill('2027-03-05\n2027-03-05');
    await go(page, 'Review dates');
    assert.match(await panel(page).innerText(), /Ready 1 · Skipped 1/);
    await screen(page, 'Review dates', 'duplicates', js);
    await go(page, 'Change #2');
    await field(page, 'clock').fill('14:30:00');
    await go(page, 'Update review');
    assert.match(await rows(page).first().innerText(), /14:30/);
    assert.equal(await names(page, 'Create 2 shows').count(), 1);
    await go(page, 'Cancel');
    assert.match(await panel(page).innerText(), /No shows were saved/);
    const hundred = Array.from({ length: 100 }, (_, i) => new Date(Date.UTC(2031, 0, i + 1)).toISOString().slice(0, 10));
    await field(page, 'dates').fill(hundred.join('\n'));
    await go(page, 'Review dates');
    assert.equal(await rows(page).count(), 100);
    assert.equal(await names(page, 'Change #100').getAttribute('aria-describedby'), 'gp-dates-performance-99');
    await jumpToActions(page, 'Create 100 shows');
    await go(page, 'Cancel');
    await field(page, 'individual').press('ArrowRight');
    assert.ok(await field(page, 'weekly').isChecked());
    await field(page, 'from').fill(weekly[0]);
    await field(page, 'through').fill(weekly.at(-1));
    await names(page, 'Friday', 'checkbox').press('Space');
    await field(page, 'exclude').fill(tourYear + '-04-02');
    await field(page, 'length').fill('2');
    await panel(page).locator('summary').press('Enter');
    await field(page, 'show_price').fill('€35');
    await field(page, 'show_tix_url').fill('https://tickets.example.org/buy/' + 'a'.repeat(169));
    await field(page, 'show_notes').fill('Tour — twelve independent performances');
    await screen(page, 'Multiple dates', 'weekly', js);
    await go(page, 'Review dates');
    assert.equal(await rows(page).count(), 12);
    assert.deepEqual((await rows(page).locator('strong').allTextContents()).map(s => s.slice(0, 10)), weekly);
    await go(page, 'Change #4');
    await screen(page, 'Change performance', 'change', js);
    await field(page, 'venue').pressSequentially('studio');
    await page.keyboard.press('Tab');
    assert.equal(await field(page, 'venue').inputValue(), '2');
    await field(page, 'clock').fill('');
    await go(page, 'Update review');
    await go(page, 'Edit schedule');
    assert.equal(await field(page, 'show_price').inputValue(), '€35');
    await go(page, 'Review dates');
    assert.match(await rows(page).nth(3).innerText(), /Time not specified[\s\S]*Studio West/);
    assert.equal(await panel(page).locator('input').count(), 2);
    await screen(page, 'Review dates', 'review', js);
    await jumpToActions(page, 'Create 12 shows');
    await go(page, 'Create 12 shows');
    await screen(page, 'Schedule results', 'result', js);
    assert.match(await panel(page).innerText(), /Saved 12 · Skipped 0 · Failed 0/);
    const links = await rows(page).locator('a').evaluateAll(list => list.map(a => a.href));
    assert.equal(new Set(links).size, 12);
    assert.ok(links.every(link => /gpaction=edit&show_id=[1-9]\d*/.test(link)));
    await go(page, 'Schedule history', 'link');
    await screen(page, 'Schedule history', 'history', js);
    await go(page, 'View results');
    assert.deepEqual(await rows(page).locator('a').evaluateAll(list => list.map(a => a.href)), links);
    await page.goto(links[3]);
    assert.equal(await page.locator('#gp_hh').inputValue(), 'na');
    assert.equal(await page.locator('#show_venue_id').inputValue(), '2');
    await page.locator('#show_price').fill('€42');
    await go(page, 'Update public show');
    assert.match(await page.locator('#message').innerText(), /successfully updated/);
    assert.equal(await page.locator('#show_price').inputValue(), '€42');
    await page.goto(links[4]);
    assert.equal(await page.locator('#show_price').inputValue(), '€35');
    assert.equal(await page.locator('#show_date').inputValue(), weekly[4]);
    assert.equal(await page.locator('#show_end_date').inputValue(), tourYear + '-04-10');
    assert.equal(await page.locator('#gp_hh').inputValue(), '19');
    assert.equal(await page.locator('#gp_min').inputValue(), '30');
    await competing(page, artist);
    await context.close();
}

async function main() {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH });
    try {
        for (const js of [false, true]) await workflow(browser, js);
        assert.deepEqual(errors, []);
        console.log('PASS: independent twelve-date tour, overrides, conflicts and history with and without scripts');
    } finally { await browser.close(); }
}

main().catch(error => {
    console.error(String(error.stack || error).replace(/(gp_record|_wpnonce|gp_dates)=[^&\s]+/g, '$1=[redacted]'));
    process.exitCode = 1;
});
