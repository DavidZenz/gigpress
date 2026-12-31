'use strict';
const assert = require('node:assert/strict');
const {chromium} = require('playwright');
const {base, session, account, fixture, feed, errors, submit} = require('./announcement-browser.cjs');
const early = id => 'https://tickets.example.org/early-' + id;
const general = id => 'https://tickets.example.org/regular-' + id;
const panel = (p, id) => p.locator('[data-sale-id="' + id + '"]').first();

function check(text, ids, step, view, indices = [29, 30, 31, 32]) {
    const body = text.replace(/\r?\n[ \t]/g, '');
    for (const index of indices) {
        const id = ids[index];
        const active = index >= 31;
        const pre = active && (step === 'old' || (step === 'gap' && index === 31));
        const open = active && step === 'due';
        for (const [marker, expected] of [[early(id), pre], [general(id), open], ['787650' + id, open]]) {
            assert.equal(body.includes(marker), expected, [step, view, marker].join(' '));
        }
    }
}

async function outputs(v, {artist, ids, pages}) {
    const queries = ['gigpress&artist=' + artist, 'gigpress-ical&artist=' + artist,
        'gigpress-ical-filtered&artist=' + artist, 'gigpress-ical&show_id=' + ids[32]];
    const tags = {}, identities = {};
    for (const step of ['pre-before', 'old', 'gap', 'due', 'closed']) {
        fixture(step);
        const views = fixture('ticket-views');
        assert.ok(views.override.includes('ticket-fixture'));
        for (const [name, url] of Object.entries(pages)) views[name] = await (await v.request.get(url)).text();
        for (const [name, body] of Object.entries(views)) {
            check(body, ids, step, name);
            assert.ok(body.includes('Sold Out') && body.includes('Cancelled'), name + ' status');
            if (name !== 'override') assert.ok(body.includes('42 EUR'), name + ' price');
            const notice = {'pre-before': 'Presale opens', old: 'Presale ends', gap: 'General sale opens',
                due: 'Ticket sales end ', closed: 'Ticket sales ended'}[step];
            assert.ok(body.includes(notice), name + ' ' + notice);
            if (['shortcode', 'block'].includes(name)) {
                const scripts = [...body.matchAll(/<script type="application\/ld\+json">([^]*?)<\/script>/g)];
                const events = scripts.flatMap(match => JSON.parse(match[1])).filter(e => e?.['@type'] === 'Event');
                assert.equal(events.length, 5);
                check(JSON.stringify(events), ids, step, name + ' structured');
                assert.equal(events.filter(e => e.offers?.availability === 'SoldOut').length, 1);
                assert.equal(events.filter(e => e.eventStatus === 'EventCancelled' && !e.offers).length, 1);
            }
        }
        for (const query of queries) {
            const result = await feed(v, query, tags[query]);
            assert.notEqual(result.etag, tags[query]);
            tags[query] = result.etag;
            await feed(v, query, result.etag, 304);
            check(result.text, ids, step, query, query.includes('show_id') ? [32] : undefined);
            if (query.startsWith('gigpress-ical')) {
                const uids = result.text.match(/^UID:.+/gm).sort();
                assert.deepEqual(uids, identities[query] ??= uids);
            }
        }
    }
}

async function live(browser, {pages, ids}, scripts) {
    const p = await browser.newPage({javaScriptEnabled: scripts, timezoneId: 'America/New_York',
        locale: 'en-US', viewport: {width: 320, height: 720}});
    p.setDefaultTimeout(8000);
    p.on('pageerror', e => errors.push(e.stack));
    await p.route('**/*', route => route.request().url().startsWith(base + '/') ? route.continue() : route.abort());
    try {
        fixture('pre-before');
        if (scripts) {
            await p.clock.install({time: new Date('2027-07-01T07:59:50Z')});
            await p.clock.pauseAt(new Date('2027-07-01T07:59:59Z'));
            await p.addInitScript(() => {
                // A fresh document has not fired DOMContentLoaded yet. Playwright's fake
                // performance omits this field, which WordPress reads during startup.
                const entries = performance.getEntriesByType.bind(performance);
                performance.getEntriesByType = type => type === 'navigation' && !entries(type).length
                    ? [{domContentLoadedEventStart: document.readyState === 'complete' ? 1 : 0}] : entries(type);
            });
        }
        await p.goto(pages.shortcode);
        const action = panel(p, ids[32]);
        assert.match(await action.innerText(), /Presale opens .*Europe\/Vienna/);
        assert.equal(await action.locator('a').count(), 0);
        const button = action.locator('button');
        if (scripts) {
            await button.press('Enter');
            assert.match(await action.locator('time').innerText(), /4:00 AM/);
            assert.equal(await button.getAttribute('aria-expanded'), 'true');
            assert.equal(await action.getAttribute('role'), 'status');
        } else assert.equal(await button.count(), 0);
        assert.ok(await action.evaluate(el => el.getBoundingClientRect().right <= innerWidth + 1));
        for (const [step, seconds, expected] of [['old', 1, early(ids[32])], ['gap', 14400, ''],
            ['due', 72000, general(ids[32])], ['closed', 86400, '']]) {
            fixture(step);
            if (scripts) {
                const loaded = p.waitForResponse(r => r.url() === pages.shortcode && r.request().resourceType() === 'fetch');
                await p.clock.fastForward(seconds * 1000 + 100);
                await loaded;
            } else await p.reload();
            await action.filter({hasText: {old: 'Presale tickets', gap: 'General sale opens',
                due: 'Ticket sales end ', closed: 'Ticket sales ended'}[step]}).waitFor();
            if (expected) {
                const link = action.locator('a');
                assert.equal(await link.getAttribute('href'), expected);
                if (scripts) assert.ok(await link.evaluate(el => el === document.activeElement));
                await link.focus();
                assert.ok(await link.evaluate(el => el === document.activeElement && !!el.textContent.trim()));
            } else assert.equal(await action.locator('a').count(), 0);
            check(await p.content(), ids, step, 'live');
            await p.setViewportSize({width: 1280, height: 800});
        }
        if (scripts) {
            fixture('closing');
            await p.reload();
            await p.clock.runFor(50);
            await button.waitFor();
            const link = action.locator('a.gigpress-tickets-link');
            assert.equal(await link.getAttribute('href'), general(ids[32]));
            await link.focus();
            await p.route(pages.shortcode, route => route.abort());
            await p.clock.fastForward(1100);
            await action.getByRole('link', {name: 'Refresh for ticket availability'}).waitFor();
            assert.equal(await link.count(), 0);
            check(await p.content(), ids, 'closed', 'offline');
        }
    } finally { await p.context().close(); }
}

async function exportsPreview(browser, data, scripts) {
    const p = await account(browser, session.admin_user, scripts);
    try {
        await p.goto(base + '/wp-admin/admin.php?page=gigpress-import-export');
        await p.selectOption('#gp-export-artist', String(data.artist));
        if (!scripts) await submit(p, p.locator('.gp-csv-export-apply'));
        await p.locator('#gp-export-summary').filter({hasText: 'restricted ticket links and phone numbers for 4 shows'}).waitFor();
    } finally { await p.context().close(); }
}

(async () => {
    const browser = await chromium.launch({executablePath: process.env.CHROMIUM_PATH});
    try {
        const data = fixture('public-tickets');
        for (const scripts of [true, false]) await live(browser, data, scripts);
        const visitor = await browser.newPage();
        await outputs(visitor, data);
        for (const scripts of [true, false]) await exportsPreview(browser, data, scripts);
        assert.deepEqual(fixture('ticket-transfer'), {classic: 5, zones: 5, profile: 5});
        assert.deepEqual(errors, []);
        console.log('PASS public tickets, live boundaries, feeds and three transfer paths');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
