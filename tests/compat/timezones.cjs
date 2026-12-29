'use strict';
// Run after the listing counts on the disposable visitor site. These shows change listing and calendar counts.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const { chromium } = require('playwright');

async function submit(page, button) {
    const [response] = await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), button.press('Enter')]);
    assert.equal(response.status(), 200);
    assert.doesNotMatch(page.url(), /gp_time_confirm|_wpnonce|show_timezone/);
}

async function layout(page, root, scope) {
    const issues = await page.locator(root).first().evaluate(panel => {
        const issues = [];
        if (document.documentElement.scrollWidth > innerWidth + 1) issues.push('page');
        if (panel.scrollWidth > panel.clientWidth + 1 || panel.getBoundingClientRect().right > innerWidth + 1) {
            const edge = panel.getBoundingClientRect().right;
            const outside = Array.from(panel.querySelectorAll('*')).filter(el => el.getBoundingClientRect().right > edge + 1);
            issues.push('form ' + panel.scrollWidth + '/' + panel.clientWidth + ' ' + outside.map(el => el.id || el.tagName));
        }
        for (const el of panel.querySelectorAll('select.gp-timezone, #gp-time-preview, [name="gp_preview_time"]')) {
            const rect = el.getBoundingClientRect();
            if (rect.height && (rect.left < -1 || rect.right > innerWidth + 1 || el.scrollWidth > el.clientWidth + 1)) issues.push(el.id || el.name);
            if (el.matches('select')) {
                if (!el.labels.length || !el.getAttribute('aria-describedby').split(' ').every(id => document.getElementById(id))) issues.push('label ' + el.name);
                if (el.querySelectorAll('option[value="UTC"]').length !== 1) issues.push('UTC');
            }
        }
        return issues;
    });
    assert.deepEqual(issues, [], scope + ' at ' + page.viewportSize().width + 'px: ' + issues);
}

async function venueForm(page, url, expected, choice) {
    await page.goto(url);
    const zone = page.getByLabel('Default timezone', { exact: true });
    assert.equal(await zone.inputValue(), expected);
    await zone.selectOption(choice);
    await submit(page, page.getByRole('button', { name: 'Update venue', exact: true }));
    assert.match(await page.locator('#message').innerText(), /successfully updated/);
}

async function addVenue(page, base, title, city = 'New York', country = 'US') {
    const url = base + '/wp-admin/admin.php?page=gigpress-venues';
    await page.goto(url);
    await layout(page, '.gp-venues form', 'Venue');
    await page.fill('#venue_name', title);
    await page.fill('#venue_city', city);
    await page.selectOption('#venue_country', country);
    const zone = page.getByLabel('Default timezone', { exact: true });
    assert.equal(await zone.inputValue(), '');
    await zone.selectOption('America/New_York');
    await submit(page, page.getByRole('button', { name: 'Add venue', exact: true }));
    assert.match(await page.locator('#message').innerText(), /successfully added/);
    const link = page.locator('.gp-venues tr').filter({ hasText: title }).locator('a.edit');
    const next = page.locator('.gp-venues .tablenav-pages a.next').first();
    while (!await link.count() && await next.count()) {
        const previous = page.url();
        await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), next.press('Enter')]);
        assert.notEqual(page.url(), previous);
    }
    assert.equal(await link.count(), 1, 'Expected one edit link for the new venue');
    const edit = new URL(await link.getAttribute('href'), base);
    assert.equal(edit.origin, base);
    assert.match(edit.searchParams.get('venue_id'), /^\d+$/);
    return edit;
}

// Reuse the standalone venue lifecycle on both native update paths after preservation checks.
async function upgradedVenue(page, base) {
    const edit = await addVenue(page, base, 'A1 Upgrade Hall');
    await venueForm(page, edit.href, 'America/New_York', 'Europe/London');
    await venueForm(page, edit.href, 'Europe/London', '');
    await page.goto(edit.href);
    assert.equal(await page.inputValue('#venue_timezone'), '');
}
module.exports = { upgradedVenue, addVenue, venueForm };

async function workflow(browser, session, scripts) {
    const context = await browser.newContext({ javaScriptEnabled: scripts, reducedMotion: 'reduce',
        timezoneId: 'Pacific/Auckland', viewport: { width: scripts ? 1280 : 320, height: 980 } });
    context.setDefaultTimeout(12000);
    const errors = [];
    const base = session.url;
    const add = base + '/wp-admin/admin.php?page=gigpress/gigpress.php';
    await context.route('**/*', route => route.request().url().startsWith(base + '/') ? route.continue() : route.abort());
    const page = await context.newPage();
    page.on('pageerror', error => errors.push(error.message));
    const refreshes = [];
    page.on('request', request => {
        if (!request.url().endsWith('/admin-ajax.php')) return;
        const data = new URLSearchParams(request.postData());
        if (data.get('action') === 'gigpress_preview_time') refreshes.push([...data.keys()]);
    });
    const preview = page.locator('#gp-time-preview');
    const zone = page.getByLabel('Show timezone', { exact: true });
    const save = page.locator('#show_form .gp-entry-savebar button[value="draft"]');
    const manual = page.getByRole('button', { name: 'Preview time', exact: true });
    const notes = 'Preserve this draft & its clock';
    const title = (scripts ? 'A1 Hudson Hall ' : 'A1 Brooklyn Hall ') + Date.now();
    try {
        await page.goto(base + '/wp-login.php');
        if (scripts) await page.locator('#user_login:focus').waitFor();
        await page.fill('#user_login', session.admin_user);
        await page.fill('#user_pass', session.password);
        await Promise.all([page.waitForURL(/wp-admin/), page.locator('#wp-submit').press('Enter')]);
        const edit = await addVenue(page, base, title);
        await page.goto(add);
        assert.equal(await zone.inputValue(), 'venue');
        await page.selectOption('#show_artist_id', '1');
        await page.selectOption('#show_venue_id', edit.searchParams.get('venue_id'));
        await page.selectOption('#show_related', '0');
        await page.fill('#show_date', '2027-07-15');
        await page.selectOption('#gp_hh', '20');
        await page.selectOption('#gp_min', '00');
        await page.fill('#gp_sec', '00');
        await page.locator('.gp-entry-details summary').press('Enter');
        await page.fill('#show_notes', notes);
        if (scripts) {
            await page.getByText('America/New_York (UTC-04:00)', { exact: false }).waitFor();
            assert.ok(refreshes.length > 0);
            assert.ok(refreshes.every(fields => !fields.includes('show_notes') && !fields.includes('venue_city')));
            const denied = await page.request.post(base + '/wp-admin/admin-ajax.php', {
                form: { action: 'gigpress_preview_time', _wpnonce: 'invalid' }
            });
            assert.equal(denied.status(), 403);
        } else {
            await zone.focus();
            await page.keyboard.press('Tab');
            assert.ok(await manual.evaluate(el => document.activeElement === el));
            await submit(page, manual);
            assert.match(await page.locator('a[href="#gp-time-preview"]').innerText(), /No records have been saved/);
            assert.equal(await page.inputValue('#show_notes'), notes);
        }
        const text = await preview.innerText();
        assert.match(text, /America\/New_York \(UTC-04:00\)\s+Local 2027-07-15 20:00:00/);
        assert.match(text, /2027-07-16 00:00:00 UTC\s+Site 2027-07-16 02:00:00/);
        assert.ok(await page.inputValue('[name="gp_time_confirm"]'));
        assert.equal(await preview.getAttribute('role'), 'status');
        await layout(page, '#show_form', 'Show preview');
        await submit(page, save);
        const saved = new URL(await page.getByRole('link', { name: 'Edit saved show' }).getAttribute('href'), base);
        assert.equal(saved.origin, base);
        assert.match(saved.searchParams.get('show_id'), /^\d+$/);
        await venueForm(page, edit.href, 'America/New_York', 'Europe/London');
        await page.goto(saved.href);
        assert.equal(await zone.inputValue(), 'America/New_York');
        // Saved notes retain the HTML entity normalization performed by wp_kses_post.
        assert.equal(await page.inputValue('#show_notes'), notes.replace('&', '&amp;'));
        assert.equal(await page.inputValue('#show_date'), '2027-07-15');
        assert.equal(await page.inputValue('#gp_hh'), '20');
        await page.fill('#show_notes', 'Updated notes');
        await submit(page, save);
        assert.match(await page.locator('#message').innerText(), /successfully updated/);
        assert.equal(await zone.inputValue(), 'America/New_York');
        assert.equal(await page.inputValue('#show_notes'), 'Updated notes');
        const copy = new URL(saved);
        copy.searchParams.set('gpaction', 'copy');
        await page.goto(copy.href);
        assert.equal(await page.inputValue('#gpaction'), 'add');
        assert.equal(await page.locator('#show_form [name="gp_copy"]').inputValue(), '1');
        assert.equal(await page.locator('#show_form [name="show_related"], #show_form button[value="publish"]').count(), 0);
        assert.equal(await zone.inputValue(), 'America/New_York');
        await page.selectOption('#show_venue_id', '1');
        assert.equal(await zone.inputValue(), 'America/New_York');
        await zone.selectOption('Europe/Vienna');
        await page.fill('#show_date', '2027-03-28');
        await page.selectOption('#gp_hh', '02');
        await page.selectOption('#gp_min', '30');
        await submit(page, save);
        assert.match(await page.locator('#gp_hh-error').innerText(), /does not exist on 2027-03-28 in Europe\/Vienna/);
        assert.equal(await page.inputValue('#show_notes'), 'Updated notes');
        assert.equal(await zone.inputValue(), 'Europe/Vienna');
        assert.match(await page.locator('#gp_hh').getAttribute('aria-describedby'), /gp_hh-error/);
        await page.locator('#gigpress-errors a[href="#gp_hh"]').press('Enter');
        assert.ok(await page.locator('#gp_hh').evaluate(el => el === document.activeElement));
        assert.ok(await page.locator('#gp_hh').evaluate(el => el.getBoundingClientRect().top >=
            document.querySelector('.gp-entry-savebar').getBoundingClientRect().bottom), 'Correction must be visible below Save');
        await layout(page, '#show_form', 'Gap correction');
        await page.fill('#show_date', '2027-10-30');
        await page.locator('#show_multi').press('Space');
        await page.fill('#show_end_date', '2027-10-31');
        await submit(page, manual);
        assert.match(await page.locator('#gp_hh-error').innerText(), /occurs twice on 2027-10-31/);
        const hour = page.locator('#gp_hh');
        await hour.focus();
        const correction = await hour.locator('option[value="03"]').textContent();
        await hour.pressSequentially(correction.split(' ')[0]);
        assert.equal(await page.inputValue('#gp_hh'), '03');
        await page.fill('#gp_sec', '17');
        await submit(page, manual);
        assert.match(await preview.innerText(), /UTC\+02:00\)\s+Local 2027-10-30 03:30:17[\s\S]+UTC\+01:00\)\s+Local 2027-10-31 03:30:17/);
        await submit(page, save);
        await page.getByRole('link', { name: 'Edit saved show' }).click();
        assert.equal(await zone.inputValue(), 'Europe/Vienna');
        assert.equal(await page.inputValue('#gp_sec'), '17');
        assert.equal(await page.inputValue('#show_end_date'), '2027-10-31');
        await page.goto(saved.href);
        await zone.selectOption('venue');
        await submit(page, manual);
        assert.match(await preview.innerText(), /Europe\/London \(UTC\+01:00\)\s+Local 2027-07-15 20:00:00/);
        assert.match(await preview.innerText(), /2027-07-15 19:00:00 UTC/);
        await submit(page, save);
        assert.equal(await zone.inputValue(), 'Europe/London');
        await venueForm(page, edit.href, 'Europe/London', '');
        await page.goto(saved.href);
        assert.equal(await zone.inputValue(), 'Europe/London');
        await zone.selectOption('');
        await submit(page, manual);
        assert.match(await preview.innerText(), /2027-07-15 18:00:00 UTC/);
        await submit(page, save);
        assert.match(await page.locator('#message').innerText(), /successfully updated/);
        assert.equal(await zone.inputValue(), '');
        await page.setViewportSize({ width: 320, height: 980 });
        await page.selectOption('#show_venue_id', 'new');
        await page.selectOption('#venue_timezone', 'Australia/Lord_Howe');
        await layout(page, '#show_form', 'Inline venue');
        assert.deepEqual(errors, []);
    } finally {
        await context.close();
    }
}

async function main() {
    const session = JSON.parse(fs.readFileSync(process.argv[2], 'utf8'));
    assert.equal(session.schema, 'gigpress-browser-session/v1');
    assert.match(session.url, /^http:\/\/127\.0\.0\.1:\d+$/);
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH });
    try {
        for (const scripts of [false, true]) await workflow(browser, session, scripts);
        console.log('PASS: venue defaults, show timezones, local clock preview and recovery with and without scripts');
    } finally {
        await browser.close();
    }
}
if (require.main === module) main().catch(error => { console.error(error); process.exitCode = 1; });
