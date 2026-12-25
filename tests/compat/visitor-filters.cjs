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

async function main() {
    const browser = await chromium.launch();
    let page;
    try {
        page = await login(browser, 'browser-writer');
        const post = await editor(page);
        const { first, copy, link } = await publish(page, post);
        const visitor = await browser.newPage({ javaScriptEnabled: false });
        const shared = new URL(link);
        shared.searchParams.set('gpv_' + first + '_artist', '3');
        assert.equal((await visitor.goto(shared.href)).status(), 200);
        const blocks = visitor.locator('.wp-block-gigpress-shows');
        const values = () => visitor.locator('.gigpress-visitor select[name$="_artist"]').evaluateAll(list => list.map(el => el.value));
        assert.deepEqual(await values(), ['3', '', '']);
        assert.equal(await blocks.first().locator('tr.gigpress-row').count(), 1);
        await reorder(page, post, first, copy);
        await visitor.reload();
        assert.deepEqual(await values(), ['', '3', '']);
        assert.equal(await blocks.last().locator('tr.gigpress-row').count(), 1);
        assert.deepEqual(errors, []);
        console.log('PASS: visitor block identity after duplication, reopening and reordering');
    } catch (error) {
        if (page) await capture(page, 'failure');
        throw error;
    } finally {
        await browser.close();
    }
}

main().catch(error => { console.error(error); process.exitCode = 1; });
