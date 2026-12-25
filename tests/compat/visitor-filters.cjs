'use strict';
// A synthetic writer publishes two blocks and a shortcode on the runner's loopback-only site.
const assert = require('node:assert/strict');
const path = require('node:path');
const { chromium } = require('playwright');
const { base, errors, login, editor, insert, preview, button, select, choose, sample, stored } = require('./shows-block.cjs');
const capture = async (page, name) => {
    if (process.argv[3]) await page.screenshot({ path: path.join(process.argv[3], 'visitor-' + name + '.png') });
};
const listingKeys = page => page.evaluate(() => wp.data.select('core/block-editor').getBlocks()
    .filter(block => block.name === 'gigpress/shows').map(block => block.attributes.listing?.filter_id));

async function publish(page, post) {
    await insert(page);
    await choose(page, 'artists', 'Browser Band', 'Browser Band');
    await choose(page, 'artists', '72', 'Browser order 72');
    await button(page, 'Display').click();
    await select(page, 'Date order', 'desc');
    await select(page, 'Grouping', 'no');
    await page.getByRole('spinbutton', { name: 'Total show limit' }).fill('2');
    await button(page, 'Visitor filters').click();
    for (const label of ['Artist', 'Tour', 'Venue', 'Date']) {
        const toggle = page.getByLabel(label, { exact: true });
        assert.ok(!await toggle.isChecked());
        await toggle.press('Space');
        assert.ok(await toggle.isChecked());
    }
    await button(page, 'Date menu').click();
    assert.equal(await page.getByRole('combobox', { name: 'Show date menu' }).inputValue(), 'monthly');
    await page.getByLabel('Show counts').check();
    await sample(page, 26, 2, [26, 25]);
    await capture(page, 'inspector');
    const [original] = await listingKeys(page);
    assert.match(original, /^shows-[a-f0-9]{12}$/);
    await page.evaluate(() => {
        const block = wp.data.select('core/block-editor').getBlocks()[0];
        wp.data.dispatch('core/editor').editPost({ title: 'Find a show' });
        wp.data.dispatch('core/block-editor').duplicateBlocks([block.clientId]);
    });
    await page.waitForFunction(() => {
        const keys = wp.data.select('core/block-editor').getBlocks().map(b => b.attributes.listing?.filter_id);
        return keys.length === 2 && keys.every(Boolean) && keys[0] !== keys[1];
    });
    const [first, copy] = await listingKeys(page);
    assert.equal(first, original);
    assert.match(copy, /^shows-[a-f0-9]{12}$/);
    await page.evaluate(() => {
        const store = wp.data.select('core/block-editor');
        wp.data.dispatch('core/block-editor').insertBlocks([wp.blocks.createBlock('core/shortcode', {
            text: '[gigpress_shows artist="1,3" group_artists="no" sort="desc" limit="2" visitor_filters="artist,tour,venue,date" filter_id="club"]'
        })], store.getBlockCount());
    });
    await page.locator('.editor-post-publish-panel__toggle').click();
    await page.locator('.editor-post-publish-button').click();
    await page.waitForFunction(() => {
        const edit = wp.data.select('core/editor');
        return !edit.isSavingPost() && edit.getCurrentPost().status === 'publish';
    });
    const saved = await stored(page, post);
    assert.equal(new URL(saved.link).origin, base);
    assert.equal((saved.content.match(/"visitor_filters":"artist,tour,venue,date"/g) || []).length, 2);
    assert.doesNotMatch(saved.content, /gigpress-row|Browser Band|matching shows/);
    await editor(page, post);
    await sample(page, 26, 2, [26, 25]);
    assert.deepEqual(await listingKeys(page), [first, copy]);
    await preview(page).click();
    await button(page, 'Visitor filters').click();
    for (const label of ['Artist', 'Tour', 'Venue', 'Date']) assert.ok(await page.getByLabel(label, { exact: true }).isChecked());
    return { first, copy, link: saved.link };
}

async function reorder(page, post, first, copy) {
    await page.evaluate(async () => {
        const second = wp.data.select('core/block-editor').getBlocks()[1];
        wp.data.dispatch('core/block-editor').moveBlocksUp([second.clientId]);
        await wp.data.dispatch('core/editor').savePost();
    });
    assert.deepEqual(await listingKeys(page), [copy, first]);
    const saved = await stored(page, post);
    assert.ok(saved.content.includes(copy) && saved.content.indexOf(copy) < saved.content.indexOf(first));
}

const form = (page, id) => page.locator('#gpv_' + id);
const field = (page, id, key) => page.locator('#gpv_' + id + '_' + key);
const rows = parent => parent.locator('tr.gigpress-row').evaluateAll(list => list.map(el => Number(el.dataset.showId)));
const apply = (page, id) => Promise.all([page.waitForNavigation(), button(form(page, id), 'Apply filters').press('Enter')]);
const reset = (page, id) => Promise.all([page.waitForNavigation(), form(page, id).getByRole('link', { name: 'Reset filters' }).press('Enter')]);

async function layout(page, id, width, name) {
    await page.setViewportSize({ width, height: 900 });
    const details = await page.evaluate(() => {
        const controls = [...document.querySelectorAll('.gigpress-visitor, .gigpress-visitor :is(label, select, button, a, p), ' +
            '.gigpress-table, .gigpress-event-status, .gigpress-subscribe, .gigpress-subscribe a, .gigpress-empty')];
        return controls.filter(el => {
            const box = el.getBoundingClientRect();
            return box.left < -1 || box.right > innerWidth + 1 || (!el.matches('select') && el.scrollWidth > el.clientWidth + 1);
        }).map(el => [el.tagName, el.className, el.scrollWidth, el.clientWidth]);
    });
    assert.deepEqual(details, [], 'Listings fit at ' + width + ' CSS pixels ' + JSON.stringify(details));
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
    await form(page, id).evaluate(el => el.scrollIntoView());
    if (name) await capture(page, name);
}

async function navigate(page, first, copy) {
    const blocks = page.locator('.wp-block-gigpress-shows');
    const original = blocks.last();
    const duplicate = blocks.first();
    assert.equal(await page.locator('#wpadminbar, [src*="/blocks/shows/editor"], [href*="/blocks/shows/editor"]').count(), 0);
    assert.equal(await page.getByRole('form', { name: /Filter shows, listing/ }).count(), 3);
    const ids = await page.locator('.gigpress-visitor [id], .gigpress-visitor').evaluateAll(list => list.map(el => el.id));
    assert.equal(new Set(ids).size, 15);
    assert.deepEqual(await rows(original), [26]);
    assert.match(await original.locator('.gigpress-event-status').innerText(), /sold out/i);
    assert.deepEqual(await field(page, copy, 'artist').locator('option').evaluateAll(list => list.map(el => el.value)), ['', '1', '3']);
    for (const width of [320, 375, 640, 672, 673, 768, 1024]) await layout(page, copy, width);
    await layout(page, copy, 1280, 'wide');

    await field(page, 'club', 'tour').selectOption('2');
    await apply(page, 'club');
    assert.equal(await field(page, first, 'artist').inputValue(), '3');
    await page.setViewportSize({ width: 320, height: 900 });
    const artist = field(page, copy, 'artist');
    await artist.focus();
    await artist.press('b');
    assert.equal(await artist.inputValue(), '1');
    const controls = [field(page, copy, 'tour'), field(page, copy, 'venue'), field(page, copy, 'date'),
        button(form(page, copy), 'Apply filters'), form(page, copy).getByRole('link', { name: 'Reset filters' })];
    for (const [i, control] of controls.entries()) {
        await page.keyboard.press('Tab');
        assert.ok(await control.evaluate(el => document.activeElement === el && getComputedStyle(el).outlineStyle !== 'none'
            && parseFloat(getComputedStyle(el).outlineWidth) >= 2), 'Keyboard focus at control ' + i);
        if (i === 0) await control.pressSequentially('aut');
        if (i === 1) await control.press('s');
        if (i === 2) await control.selectOption('2032-05');
    }
    assert.deepEqual(await rows(duplicate), [26, 25], 'Changing a select does not submit');
    await page.keyboard.press('Shift+Tab');
    await Promise.all([page.waitForNavigation(), page.keyboard.press('Enter')]);
    assert.deepEqual(await rows(duplicate), [23]);
    assert.match(await form(page, copy).locator('.gigpress-visitor-current').innerText(), /Studio West & Künstlerhaus.*Graz/);
    await layout(page, copy, 320, 'narrow');
    const url = new URL(page.url());
    assert.equal(url.searchParams.get('lang'), 'de');
    assert.equal(url.searchParams.get('view[tab]'), 'music & dates');
    assert.equal(url.searchParams.get('gpv_club_tour'), '2');
    assert.equal(url.searchParams.get('gpv_' + first + '_artist'), '3');
    await page.reload();
    assert.deepEqual(await rows(duplicate), [23]);
    await field(page, first, 'venue').selectOption('2');
    await apply(page, first);
    assert.deepEqual(await rows(original), []);
    assert.match(await original.getByRole('status').innerText(), /No shows match these filters/);
    await layout(page, first, 320, 'empty');
    await page.goBack();
    assert.deepEqual(await rows(original), [26]);
    await page.goForward();
    assert.deepEqual(await rows(original), []);
    await reset(page, first);
    assert.deepEqual(await rows(original), [26, 25]);
    assert.deepEqual(await rows(duplicate), [23]);
    assert.equal(await field(page, 'club', 'tour').inputValue(), '2');
    const after = new URL(page.url());
    assert.ok(![...after.searchParams.keys()].some(key => key.startsWith('gpv_' + first + '_')));
    assert.equal(after.searchParams.get('lang'), 'de');
    assert.equal(after.searchParams.get('view[tab]'), 'music & dates');
    after.searchParams.set('gpv_' + first + '_artist', '2');
    await page.goto(after.href);
    assert.deepEqual(await rows(original), []);
    assert.match(await original.getByRole('status').innerText(), /unavailable/);
    assert.equal(await original.locator('.gigpress-subscribe, script[type="application/ld+json"]').count(), 0);
    await reset(page, first);
    assert.deepEqual(await rows(original), [26, 25]);
    return url;
}

async function main() {
    const browser = await chromium.launch();
    let page, visitor;
    try {
        page = await login(browser, 'browser-writer');
        const post = await editor(page);
        const { first, copy, link } = await publish(page, post);
        visitor = await browser.newPage({ javaScriptEnabled: false });
        const shared = new URL(link);
        shared.searchParams.set('gpv_' + first + '_artist', '3');
        shared.searchParams.set('lang', 'de');
        shared.searchParams.set('view[tab]', 'music & dates');
        visitor.setDefaultTimeout(12000);
        assert.equal((await visitor.goto(shared.href)).status(), 200);
        const blocks = visitor.locator('.wp-block-gigpress-shows');
        const values = () => visitor.locator('.gigpress-visitor select[name$="_artist"]').evaluateAll(list => list.map(el => el.value));
        assert.deepEqual(await values(), ['3', '', '']);
        assert.equal(await blocks.first().locator('tr.gigpress-row').count(), 1);
        await reorder(page, post, first, copy);
        await visitor.reload();
        assert.deepEqual(await values(), ['', '3', '']);
        assert.equal(await blocks.last().locator('tr.gigpress-row').count(), 1);
        const filtered = await navigate(visitor, first, copy);
        const reader = await browser.newPage({ javaScriptEnabled: false });
        await reader.goto(filtered.href);
        assert.deepEqual(await rows(reader.locator('.wp-block-gigpress-shows').first()), [23]);
        assert.equal(await field(reader, 'club', 'tour').inputValue(), '2');
        assert.deepEqual(errors, []);
        console.log('PASS: visitor block identity after duplication, reopening and reordering');
    } catch (error) {
        if (page) await capture(page, 'failure');
        if (visitor) await capture(visitor, 'public-failure');
        throw error;
    } finally {
        await browser.close();
    }
}

main().catch(error => { console.error(error); process.exitCode = 1; });
