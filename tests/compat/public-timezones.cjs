'use strict';
// Four real WordPress pages, visited anonymously after the installed tour checks.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const { chromium } = require('playwright');
const session = JSON.parse(fs.readFileSync(process.argv[2], 'utf8'));
assert.equal(session.schema, 'gigpress-browser-session/v1');
assert.match(session.url, /^http:\/\/127\.0\.0\.1:\d+$/);
const fixture = () => JSON.parse(execFileSync('bash', ['tests/compat/run.sh', 'browser-fixture',
    '--action', 'public-clocks', '--session', process.argv[2]], { encoding: 'utf8' }));
const { pages, ids, year } = fixture();
const clocks = {
    span: '20:00:17 New York time (start UTC−05:00, end UTC−04:00)',
    vienna: '20:00:00 Vienna time (UTC+02:00)',
    london: '20:00:00 London time (UTC+01:00)',
    newyork: '20:00:00 New York time (UTC−04:00)',
    midnight: '00:00:00 New York time (UTC−04:00)',
    cancel: '20:00:00 UTC+00:00',
    dates: '',
    site: '20:00:00',
    sold: '20:00:00 Kathmandu time (UTC+05:45)'
};

async function downloadCancellation(page, item) {
    const link = item.getByRole('link', { name: 'Download cancellation (iCalendar)', exact: true });
    assert.ok(await link.isVisible(), 'Missing cancellation download');
    const url = new URL(await link.getAttribute('href'));
    assert.equal(url.origin, session.url);
    assert.equal(url.searchParams.get('feed'), 'gigpress-ical');
    assert.equal(url.searchParams.get('show_id'), String(ids.cancel));
    // Approach via the preceding focusable control so tab order is checked too.
    await link.focus();
    await page.keyboard.press('Shift+Tab');
    assert.ok(!await link.evaluate(el => el === document.activeElement));
    await page.keyboard.press('Tab');
    assert.ok(await link.evaluate(el => el === document.activeElement));
    const [download] = await Promise.all([page.waitForEvent('download'), page.keyboard.press('Enter')]);
    assert.equal(await download.failure(), null);
    const text = fs.readFileSync(await download.path(), 'utf8');
    assert.equal(text.match(/^BEGIN:VEVENT$/gm)?.length, 1);
    assert.ok(text.includes('\r\nSTATUS:CANCELLED\r\n'));
    assert.ok(text.includes('\r\nDTSTART;VALUE=DATE-TIME:' + year + '0717T200000Z\r\n'));
}

async function verify(page, surface) {
    const sidebar = surface === 'sidebar';
    const related = surface === 'related';
    const table = !sidebar && !related;
    const target = sidebar ? '.gigpress-listing > li' : related ? '.gigpress-related-show' : '.gigpress-table tbody:has(.gigpress-row)';
    const rows = page.locator(target);
    assert.equal(await rows.count(), Object.keys(clocks).length, surface + ' show count');
    if (surface === 'block') assert.equal(await page.locator('.wp-block-gigpress-shows .gigpress-table').count(), 1);
    for (const [index, name] of Object.keys(clocks).entries()) {
        const row = rows.nth(index);
        assert.ok(await row.isVisible());
        const visible = (await row.innerText()).replace(/\s+/g, ' ');
        if (table) assert.equal(await row.locator('.gigpress-row').getAttribute('data-show-id'), String(ids[name]));
        if (name === 'dates' || name === 'site') {
            assert.doesNotMatch(visible, /UTC|00:00:01|Tokyo time/);
            if (name === 'dates' || sidebar) assert.doesNotMatch(visible, /\d\d:\d\d/);
        }
        if (clocks[name] && !(sidebar && name === 'site')) assert.ok(visible.includes(clocks[name]), surface + ' ' + name + ' • ' + visible);
        if (name === 'cancel' || name === 'sold') {
            assert.match(visible, name === 'cancel' ? /cancelled/i : /sold out/i);
            assert.equal(await row.locator('a[href*="tickets.example"]').count(), 0);
        } else {
            assert.equal(await row.locator('a.gigpress-tickets-link').getAttribute('href'), 'https://tickets.example/' + name);
        }
        const google = row.locator('a[href*="google.com/calendar/event"]');
        assert.equal(await google.count(), sidebar || name === 'cancel' ? 0 : 1);
        if (!sidebar && name === 'cancel') await downloadCancellation(page, row);
        if (!sidebar && ['newyork', 'dates'].includes(name)) {
            const dates = new URL(await google.getAttribute('href')).searchParams.get('dates');
            assert.equal(dates, name === 'dates' ? year + '0719/' + year + '0721' : year + '0716T000000Z/' + year + '0716T000000Z');
        }
    }
    return target;
}

async function layout(page, target, surface, scripts) {
    const widths = process.env.GIGPRESS_CLOCK_LAYOUT ? [320, 375, 600, 672, 673, 1024, 1280] : [page.viewportSize().width];
    for (const width of widths) {
        await page.setViewportSize({ width, height: 980 });
        const overflow = await page.locator(target).evaluateAll(rows => rows.some(row => {
            const rect = row.getBoundingClientRect();
            return rect.left < -1 || rect.right > innerWidth + 1 || row.scrollWidth > row.clientWidth + 1;
        }));
        assert.equal(overflow, false, surface + ' overflow at ' + width + 'px');
        const ends = await page.locator('.gigpress-end-date').evaluateAll(nodes => nodes.map(node => {
            const range = document.createRange();
            range.selectNodeContents(node);
            return [node.textContent, range.getClientRects().length];
        }));
        assert.deepEqual(ends, [[year + '-03-14', 1], [year + '-07-20', 1]], surface + ' end dates at ' + width + 'px');
        if (scripts && process.env.GIGPRESS_CLOCK_AXE && [320, 1280].includes(width)) {
            if (!await page.evaluate(() => Boolean(window.axe))) await page.addScriptTag({ path: require.resolve('axe-core/axe.min.js') });
            const issues = await page.evaluate(async () => {
                const roots = document.querySelectorAll('.gigpress-table, .gigpress-listing, .gigpress-related-show');
                const result = await window.axe.run([...roots], { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] });
                return result.violations.map(v => [v.id, v.nodes.slice(0, 3).map(n => n.target)]);
            });
            assert.deepEqual(issues, [], surface + ' at ' + width + 'px ' + JSON.stringify(issues));
        }
        if (process.argv[3] && [320, 1280].includes(width)) {
            await page.locator('.wp-block-post-content').first().screenshot({ path: path.join(process.argv[3], surface + '-' + width + '.png') });
        }
    }
}

async function visit(browser, scripts) {
    const context = await browser.newContext({ javaScriptEnabled: scripts, acceptDownloads: true, reducedMotion: 'reduce',
        timezoneId: scripts ? 'Pacific/Auckland' : 'America/Los_Angeles', viewport: { width: scripts ? 1280 : 320, height: 980 } });
    try {
        context.setDefaultTimeout(15000);
        await context.route('**/*', route => route.request().url().startsWith(session.url + '/') ? route.continue() : route.abort());
        const page = await context.newPage();
        const errors = [];
        page.on('pageerror', e => errors.push(e.message));
        for (const surface of ['shortcode', 'block', 'sidebar', 'related']) {
            assert.equal(new URL(pages[surface]).origin, session.url);
            assert.equal((await page.goto(pages[surface])).status(), 200);
            const target = await verify(page, surface);
            await layout(page, target, surface, scripts);
        }
        assert.deepEqual(errors, []);
    } finally { await context.close(); }
}

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH });
    try {
        for (const scripts of [false, true]) await visit(browser, scripts);
        assert.deepEqual(fixture(), { pages, ids, year });
        console.log('PASS: public show clocks, statuses and keyboard calendar downloads in four views with and without scripts');
    } finally { await browser.close(); }
})().catch(error => { console.error(error.stack || error); process.exitCode = 1; });
