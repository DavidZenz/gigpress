'use strict';
// A fresh disposable site and two independent login contexts. Only the CLI fixture controls the request clock.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const { execFileSync } = require('node:child_process');
const session = JSON.parse(fs.readFileSync(process.argv[2], 'utf8'));
assert.equal(session.schema, 'gigpress-browser-session/v1');
assert.match(session.url, /^http:\/\/127\.0\.0\.1:\d+$/);
const base = session.url;
const shows = base + '/wp-admin/admin.php?page=gigpress-shows&scope=all';
const directory = shows + '&gp_announcements=1';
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

const utc = value => Math.floor(Date.parse(value) / 1000);
const sorted = items => [...items].sort((a, b) => a - b);
const entries = text => text.replace(/\r\n[ \t]/g, '').split('BEGIN:VEVENT').slice(1).map(entry => entry.split('END:VEVENT')[0]);
const feed = async (visitor, query, previous, status = 200, method = 'GET') => {
    const headers = {'Accept-Encoding': 'identity'};
    if (previous) headers['If-None-Match'] = previous;
    const response = await visitor.request.fetch(base + '/?feed=' + query, {headers, method});
    assert.equal(response.status(), status, method + ' ' + query);
    const etag = response.headers().etag;
    if (status === 200) assert.ok(etag, query + ' ETag');
    const text = await response.text();
    if (method === 'HEAD' || status === 304) assert.equal(text, '');
    return {text, etag, cache: response.headers()['cache-control']};
};

module.exports = { session, base, shows, directory, errors, fixture, submit, account, utc, sorted, entries, feed };
