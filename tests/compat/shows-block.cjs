'use strict';
// A writer with no Shows permission, on a private WordPress browser fixture only.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');
const session = JSON.parse(fs.readFileSync(process.argv[2], 'utf8'));
assert.equal(session.schema, 'gigpress-browser-session/v1');
assert.match(session.url, /^http:\/\/127\.0\.0\.1:\d+$/);
const base = session.url;
const errors = [];
const canvas = page => page.frameLocator('iframe[name="editor-canvas"]');
const preview = page => canvas(page).locator('.gp-shows-preview').first();
const button = (parent, name) => parent.getByRole('button', { name, exact: true });
const select = (page, name, value) => page.getByRole('combobox', { name, exact: true }).selectOption(value);
const capture = async (page, name) => {
    if (process.argv[3]) await page.screenshot({ path: path.join(process.argv[3], 'block-' + name + '.png') });
};

async function login(browser, username) {
    const page = await browser.newPage({ viewport: { width: 1440, height: 980 } });
    page.setDefaultTimeout(18000);
    page.on('pageerror', err => errors.push(err.message));
    await page.goto(base + '/wp-login.php');
    await page.locator('#user_login:focus').waitFor();
    await page.fill('#user_login', username);
    await page.fill('#user_pass', session.password);
    await Promise.all([page.waitForURL(/wp-admin/), page.click('#wp-submit')]);
    return page;
}

async function editor(page, post) {
    await page.goto(base + '/wp-admin/' + (post ? 'post.php?post=' + post + '&action=edit' : 'post-new.php'),
        { waitUntil: 'domcontentloaded' });
    await page.waitForFunction(() => window.wp?.data?.select('core/editor')?.getCurrentPostId());
    await canvas(page).locator('body').waitFor();
    const close = button(page.getByRole('dialog'), 'Close');
    if (!post) await close.waitFor({ timeout: 3500 }).catch(() => {});
    if (await close.isVisible()) await close.click();
    return page.evaluate(() => wp.data.select('core/editor').getCurrentPostId());
}

async function insert(page) {
    const toggle = button(page, 'Block Inserter');
    await toggle.click();
    const search = page.locator('.block-editor-inserter__search input, .block-editor-inserter__search-input').first();
    await search.fill('GigPress');
    const item = page.locator('.editor-block-list-item-gigpress-shows').first();
    await item.waitFor();
    assert.match(await item.innerText(), /GigPress Shows/);
    await item.click();
    await preview(page).waitFor();
    if (await toggle.getAttribute('aria-expanded') === 'true') await toggle.click();
    await page.getByRole('combobox', { name: 'Search artists' }).waitFor();
}

async function choose(page, kind, query, label) {
    const field = page.getByRole('combobox', { name: 'Search ' + kind });
    await field.fill(query);
    await page.getByRole('option', { name: label, exact: true }).waitFor();
    await field.press('ArrowDown');
    await field.press('Enter');
    await button(page, 'Remove ' + label).waitFor();
    assert.equal(await field.inputValue(), '');
}

async function sample(page, total, displayed, expected) {
    const block = preview(page);
    const count = total + ' matching show' + (total === 1 ? '' : 's') + ' · ' + displayed + ' displayed';
    await block.getByText(count, { exact: true }).waitFor();
    assert.deepEqual(await block.locator('[data-show-id]').evaluateAll(list => list.map(el => Number(el.dataset.showId))), expected);
}

async function editing(page) {
    await sample(page, 26, 26, [1, 2, 3, 4, 5]);
    assert.match(await preview(page).innerText(), /Cancelled/);
    await choose(page, 'artists', 'Browser Band', 'Browser Band');
    await sample(page, 25, 25, [1, 2, 3, 4, 5]);
    await choose(page, 'artists', '72', 'Browser order 72');
    await sample(page, 26, 26, [1, 2, 3, 4, 5]);
    await choose(page, 'tours', 'Autumn', 'Autumn residency');
    await sample(page, 0, 0, []);
    assert.match(await preview(page).innerText(), /No shows match yet/);
    await button(page, 'Remove Autumn residency').press('Enter');
    await page.locator('.gp-shows-picker input:focus').waitFor();
    await choose(page, 'tours', 'Browser Tour', 'Browser Tour');
    await choose(page, 'venues', 'Vienna', 'Browser Hall — Vienna');
    await sample(page, 26, 26, [1, 2, 3, 4, 5]);
    await capture(page, 'selection');
    // Simulate reopening a listing after one of its tours disappeared.
    await page.evaluate(() => {
        const { clientId, attributes } = wp.data.select('core/block-editor').getBlocks()[0];
        wp.data.dispatch('core/block-editor').updateBlockAttributes(clientId, {
            listing: { ...attributes.listing, tour: ['1', '999999'] }
        });
    });
    await preview(page).getByText(/Remove the unavailable/).waitFor();
    assert.equal(await preview(page).locator('[data-show-id]').count(), 0);
    await button(page, 'Remove Unavailable (#999999)').press('Enter');
    await sample(page, 26, 26, [1, 2, 3, 4, 5]);
    assert.ok(await button(page, 'Remove Browser Tour').isVisible());
    await button(page, 'Choose shows').click();
    await button(page, 'Display').click();
    await select(page, 'Scope', 'past');
    await sample(page, 0, 0, []);
    await select(page, 'Scope', 'all');
    const perArtist = page.getByRole('spinbutton', { name: 'Shows per artist' });
    await perArtist.fill('2');
    await sample(page, 26, 3, [25, 24, 26]);
    assert.match(await preview(page).innerText(), /Sold Out/);
    await select(page, 'Date order', 'asc');
    await sample(page, 26, 3, [1, 2, 26]);
    await select(page, 'Grouping', 'no');
    await sample(page, 26, 2, [1, 2]);
    assert.equal(await page.getByRole('combobox', { name: 'Artist order' }).count(), 0);
    const total = page.getByRole('spinbutton', { name: 'Total show limit' });
    await total.fill('0');
    await preview(page).getByText(/positive whole number/).waitFor();
    await total.fill('3');
    await sample(page, 26, 3, [1, 2, 3]);
    await requests(page, total);
    await select(page, 'Date order', 'desc');
    await sample(page, 26, 2, [26, 25]);
    await button(page, 'Date menu').click();
    await select(page, 'Show date menu', 'monthly');
    await page.getByRole('textbox', { name: 'Menu label' }).fill('Concert month');
    await select(page, 'Menu order', 'asc');
    await page.getByLabel('Show counts').check();
    await sample(page, 26, 2, [26, 25]);
    await capture(page, 'display');
    await page.setViewportSize({ width: 375, height: 900 });
    await preview(page).waitFor();
    await page.waitForFunction(() => document.querySelector('iframe[name="editor-canvas"]')?.clientWidth <= 375);
    assert.ok(await preview(page).evaluate(el => el.scrollWidth <= el.clientWidth + 1), 'Narrow preview fits the canvas');
    await capture(page, 'narrow');
    await page.setViewportSize({ width: 1440, height: 980 });
}

async function requests(page, limit) {
    // Resolve an earlier real success after an intervening change, even if cancellation was requested.
    await page.evaluate(() => {
        let hold = true;
        wp.apiFetch.use(async (input, next) => {
            if (!hold || !input.path?.endsWith('/shows/preview')) return next(input);
            hold = false;
            const data = await next({ ...input, signal: undefined });
            return new Promise(resolve => { window.finishOldPreview = () => resolve(data); });
        });
    });
    await limit.fill('4');
    await page.waitForFunction(() => !!window.finishOldPreview);
    await preview(page).getByText('Loading shows…').waitFor();
    assert.equal(await preview(page).locator('[data-show-id]').count(), 0);
    await limit.fill('1');
    await sample(page, 26, 1, [1]);
    await page.evaluate(() => {
        window.finishOldPreview();
        return new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
    });
    await sample(page, 26, 1, [1]);
    const endpoint = url => decodeURIComponent(url.href).includes('/shows/preview');
    await page.route(endpoint, route => route.fulfill({ status: 503, json: { code: 'offline' } }));
    await limit.fill('2');
    const retry = button(preview(page), 'Retry preview');
    await retry.waitFor();
    assert.equal(await preview(page).locator('[data-show-id]').count(), 0);
    await page.unroute(endpoint);
    await retry.press('Enter');
    await sample(page, 26, 2, [1, 2]);
}

async function main() {
    const browser = await chromium.launch();
    let page;
    try {
        page = await login(browser, 'browser-writer');
        assert.equal((await page.request.get(base + '/wp-admin/admin.php?page=gigpress-listing-builder')).status(), 403);
        const post = await editor(page);
        assert.ok(post);
        await insert(page);
        await editing(page);
        assert.deepEqual(errors, []);
        console.log('PASS: native block editor');
    } catch (error) {
        if (page) await capture(page, 'failure');
        throw error;
    } finally {
        await browser.close();
    }
}

main().catch(error => { console.error(error); process.exitCode = 1; });
