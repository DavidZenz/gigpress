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

async function selectionLimit(page) {
    const group = page.locator('.gp-shows-picker').first();
    const field = group.getByRole('combobox', { name: 'Search artists' });
    await group.getByText('Type more of the name to narrow the results.').waitFor();
    await field.click();
    await group.getByRole('option').first().waitFor();
    assert.equal(await group.getByRole('option').count(), 25);
    await field.press('Escape');

    // Start one below the limit, then use the real keyboard picker for the last selection.
    await page.evaluate(() => {
        const { clientId } = wp.data.select('core/block-editor').getBlocks()[0];
        const artist = Array.from({ length: 24 }, (_, i) => String(i + 1));
        wp.data.dispatch('core/block-editor').updateBlockAttributes(clientId, { listing: { artist } });
    });
    await button(page, 'Remove Browser Band').waitFor();
    const endpoint = url => decodeURIComponent(url.href).includes('/shows/artist');
    await page.route(endpoint, route => route.fulfill({ status: 503, json: { code: 'offline' } }));
    await field.fill('Štage Duo 29');
    const retry = button(page, 'Retry search');
    await retry.waitFor();
    assert.ok(await button(page, 'Remove Browser Band').isVisible());
    await page.unroute(endpoint);
    await retry.press('Enter');
    await retry.waitFor({ state: 'detached' });

    const name = 'Štage Duo 29 & ' + 'Musikerin'.repeat(8);
    await choose(page, 'artists', 'Štage Duo 29', name);
    await page.getByText('Remove a selection to add another.').waitFor();
    await group.locator('li:last-child button:focus').waitFor();
    assert.equal(await group.locator('.gp-shows-remove').count(), 25);
    assert.ok(await group.evaluate(el => el.scrollWidth <= el.clientWidth + 1));
    assert.ok(await field.isDisabled());
    await sample(page, 26, 26, [1, 2, 3, 4, 5]);
    await page.keyboard.press('Enter');
    await group.locator('input:focus').waitFor();
    assert.ok(await field.isEnabled());
    assert.equal(await group.locator('.gp-shows-remove').count(), 24);
    await page.evaluate(() => {
        const { clientId } = wp.data.select('core/block-editor').getBlocks()[0];
        wp.data.dispatch('core/block-editor').updateBlockAttributes(clientId, { listing: undefined });
    });
    await sample(page, 26, 26, [1, 2, 3, 4, 5]);
}

async function editing(page) {
    await sample(page, 26, 26, [1, 2, 3, 4, 5]);
    assert.match(await preview(page).innerText(), /Cancelled/);
    await selectionLimit(page);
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

async function permissions(browser, writer, post) {
    const endpoint = base + '/?rest_route=/gigpress/v1/posts/' + post + '/shows/';
    const data = { listing: { artist: ['1'] } };
    assert.equal((await writer.request.post(endpoint + 'preview', { data })).status(), 401);
    const subscriber = await login(browser, session.subscriber_user);
    const nonce = await subscriber.request.get(base + '/wp-admin/admin-ajax.php?action=rest-nonce');
    const headers = { 'X-WP-Nonce': await nonce.text() };
    assert.equal((await subscriber.request.post(endpoint + 'preview', { data, headers })).status(), 403);
    assert.equal((await subscriber.request.post(endpoint + 'artist', { data: { search: '' }, headers })).status(), 403);
    await subscriber.close();
}

async function stored(page, post) {
    const nonce = await page.request.get(base + '/wp-admin/admin-ajax.php?action=rest-nonce');
    const response = await page.request.get(base + '/?rest_route=/wp/v2/posts/' + post + '&context=edit', {
        headers: { 'X-WP-Nonce': await nonce.text() }
    });
    assert.equal(response.status(), 200);
    const data = await response.json();
    assert.equal(data.status, 'publish');
    return { content: data.content.raw, link: data.link, modified: data.modified_gmt };
}

async function publish(page, post) {
    const settings = await page.evaluate(() => {
        const { attributes } = wp.data.select('core/block-editor').getBlocks()[0];
        wp.data.dispatch('core/editor').editPost({ title: 'Concerts at Browser Hall' });
        wp.data.dispatch('core/block-editor').insertBlocks([
            wp.blocks.createBlock('gigpress/shows', attributes),
            wp.blocks.createBlock('core/shortcode', {
                text: '[gigpress_shows artist="1,3" tour="1" venue="1" group_artists="no" scope="all" sort="desc" limit="2" show_menu="monthly"]'
            })
        ]);
        return attributes.listing;
    });
    assert.deepEqual(settings, {
        artist: ['1', '3'], tour: ['1'], venue: ['1'], scope: 'all', sort: 'desc', group_artists: 'no',
        limit: '2', show_menu: 'monthly', menu_title: 'Concert month', menu_sort: 'asc', show_menu_count: 'yes'
    });
    await page.locator('.editor-post-publish-panel__toggle').click();
    await page.locator('.editor-post-publish-button').click();
    await page.waitForFunction(() => {
        const editor = wp.data.select('core/editor');
        return !editor.isSavingPost() && editor.getCurrentPost().status === 'publish';
    }, undefined, { timeout: 30000 });
    const saved = await stored(page, post);
    assert.equal(new URL(saved.link).origin, base);
    const comments = [...saved.content.matchAll(/<!-- wp:gigpress\/shows (\{.*?\}) \/-->/g)];
    assert.deepEqual(comments.map(match => JSON.parse(match[1])), [{ listing: settings }, { listing: settings }]);
    assert.doesNotMatch(saved.content, /gigpress-row|Browser Band|matching shows/);
    assert.match(saved.content, /wp:shortcode/);

    assert.equal(await editor(page, post), post);
    await sample(page, 26, 2, [26, 25]);
    await preview(page).click();
    await button(page, 'Remove Browser Band').waitFor();
    assert.ok(await button(page, 'Remove Browser order 72').isVisible());
    assert.deepEqual(await page.evaluate(() => wp.data.select('core/block-editor').getBlocks()[0].attributes.listing), settings);
    await capture(page, 'reopened');
    return saved;
}

async function changeShow(browser) {
    // Change the real show via its admin form while the writer's post stays untouched.
    const owner = await login(browser, session.admin_user);
    await owner.goto(base + '/wp-admin/admin.php?page=gigpress/gigpress.php&gpaction=edit&show_id=26');
    assert.equal(await owner.inputValue('#show_date'), '2033-06-02');
    await owner.fill('#show_date', '2034-07-14');
    await owner.selectOption('#show_status', 'cancelled');
    await Promise.all([owner.waitForNavigation(), owner.locator('.gp-entry-savebar button').click()]);
    assert.match(await owner.locator('body').innerText(), /Your show was successfully updated/);
    await owner.close();
}

async function published(browser, page, post, saved) {
    const visitor = await browser.newPage({ javaScriptEnabled: false });
    visitor.setDefaultTimeout(15000);
    assert.equal((await visitor.goto(saved.link)).status(), 200);
    assert.equal(await visitor.locator('#wpadminbar, [src*="/blocks/shows/editor"], [href*="/blocks/shows/editor"]').count(), 0);
    const blocks = visitor.locator('.wp-block-gigpress-shows');
    const forms = visitor.locator('.gigpress-date-filter');
    const menus = forms.locator('select');
    const ids = parent => parent.locator('tr.gigpress-row').evaluateAll(rows => rows.map(el => Number(el.dataset.showId)));
    assert.equal(await blocks.count(), 2);
    assert.equal(await menus.count(), 3);
    const keys = await menus.evaluateAll(list => list.map(el => el.name));
    assert.equal(new Set(keys).size, 3);
    assert.equal(keys[2], 'gigpress_date');
    assert.equal(await menus.evaluateAll(list => new Set(list.map(el => el.id)).size), 3);
    assert.equal(await forms.first().locator('label').textContent(), 'Concert month');
    assert.deepEqual(await ids(visitor), [26, 25, 26, 25, 26, 25]);
    assert.match(await blocks.first().innerText(), /Sold Out/i);
    assert.ok(await blocks.first().locator('a[href*="gigpress-ical-filtered"]').count() > 0);
    assert.equal(await blocks.locator('script[type="application/ld+json"]').count(), 2);
    async function setMonth(index, month, expected) {
        await menus.nth(index).selectOption(month);
        await Promise.all([visitor.waitForNavigation(), forms.nth(index).getByRole('button').press('Enter')]);
        assert.deepEqual(await menus.evaluateAll(list => list.map(el => el.value)), expected);
    }
    await setMonth(0, '2032-05', ['2032-05', '', '']);
    assert.equal((await ids(blocks.first())).length, 25);
    assert.deepEqual(await ids(blocks.last()), [26, 25]);
    await setMonth(1, '2033-06', ['2032-05', '2033-06', '']);
    assert.deepEqual(await ids(blocks.last()), [26]);
    await setMonth(2, '2033-06', ['2032-05', '2033-06', '2033-06']);
    await setMonth(0, '', ['', '2033-06', '2033-06']);
    assert.deepEqual(await ids(visitor), [26, 25, 26, 26]);
    await changeShow(browser);
    await visitor.goto(saved.link);
    assert.deepEqual(await ids(visitor), [26, 25, 26, 25, 26, 25]);
    assert.equal(await visitor.locator('tr.gigpress-row.cancelled[data-show-id="26"]').count(), 3);
    assert.equal(await visitor.locator('option[value="2034-07"]').count(), 3);
    assert.match(await blocks.first().locator('tr.gigpress-row').first().innerText(), /07\/14\/34/);
    assert.equal(await visitor.locator('option[value="2033-06"]').count(), 0);
    assert.deepEqual(await stored(page, post), saved);
    await capture(visitor, 'published');
    await visitor.close();
}

async function main() {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH });
    let page;
    try {
        page = await login(browser, 'browser-writer');
        assert.equal((await page.request.get(base + '/wp-admin/admin.php?page=gigpress-listing-builder')).status(), 403);
        const post = await editor(page);
        assert.ok(post);
        await permissions(browser, page, post);
        await insert(page);
        await editing(page);
        const saved = await publish(page, post);
        await published(browser, page, post, saved);
        assert.deepEqual(errors, []);
        console.log('PASS: native block insertion, author permissions, live preview, reopening, mixed date menus and show changes');
    } catch (error) {
        if (page) await capture(page, 'failure');
        throw error;
    } finally {
        await browser.close();
    }
}

// The visitor exercise uses the same isolated author, real inserter and saved post checks.
module.exports = { base, errors, login, editor, insert, preview, button, select, choose, sample, stored, changeShow, adminUser: session.admin_user };
if (require.main === module) main().catch(error => { console.error(error); process.exitCode = 1; });
