'use strict';
// Check each feed against its own public UIDs and the dates saved by WordPress.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');

async function read(page, url) {
    const response = await page.request.get(url);
    assert.equal(response.status(), 200);
    assert.equal(response.url(), url);
    assert.match(response.headers()['content-type'], /^text\/calendar/);
    return parseCalendar(await response.text());
}

function parseCalendar(body) {
    const text = body.replace(/\r\n[ \t]/g, '');
    assert.match(text, /^BEGIN:VCALENDAR\r\n/);
    assert.ok(text.endsWith('END:VCALENDAR\r\n'));
    const events = new Map();
    for (const [, body] of text.matchAll(/BEGIN:VEVENT\r\n([\s\S]*?)END:VEVENT\r\n/g)) {
        const get = name => body.match(new RegExp('^' + name + '(?:;[^:]*)?:(.+)$', 'm'))?.[1];
        const uid = get('UID');
        assert.ok(uid && !events.has(uid), 'Missing or duplicate event UID');
        assert.match(get('SEQUENCE'), /^\d+$/);
        events.set(uid, { summary: get('SUMMARY'), start: get('DTSTART'), end: get('DTEND'), status: get('STATUS'),
            sequence: Number(get('SEQUENCE')), modified: get('LAST-MODIFIED'), description: get('DESCRIPTION') });
    }
    assert.equal(events.size, text.match(/^BEGIN:VEVENT$/gm)?.length ?? 0);
    assert.equal(events.size, text.match(/^END:VEVENT$/gm)?.length ?? 0);
    return events;
}

const vienna = new Intl.DateTimeFormat('sv-SE', { timeZone: 'Europe/Vienna', year: 'numeric', month: '2-digit',
    day: '2-digit', hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23' });

function local(utc) {
    assert.match(utc, /^\d{8}T\d{6}Z$/);
    const iso = utc.replace(/^(\d{4})(\d\d)(\d\d)T(\d\d)(\d\d)(\d\d)Z$/, '$1-$2-$3T$4:$5:$6Z');
    return vienna.format(new Date(iso));
}

function checkDates(event, row) {
    assert.equal(event.status, row.show_status === 'cancelled' ? 'CANCELLED' : 'CONFIRMED');
    if (row.show_time === '00:00:01') {
        const end = new Date(row.show_expire + 'T00:00:00Z');
        end.setUTCDate(end.getUTCDate() + 1);
        assert.equal(event.start, row.show_date.replaceAll('-', ''));
        assert.equal(event.end, end.toISOString().slice(0, 10).replaceAll('-', ''));
    } else {
        assert.equal(local(event.start), row.show_date + ' ' + row.show_time);
        assert.equal(local(event.end), row.show_expire + ' ' + row.show_time);
    }
}

function eligible(shows, name, artist) {
    const today = new Date(Date.now() - 11 * 3600000).toISOString().slice(0, 10);
    const live = shows.filter(r => r.show_status !== 'deleted' && (name !== 'filtered' || r.show_artist_id === artist));
    const upcoming = live.filter(r => r.show_expire >= today);
    if (name === 'regular') return upcoming;
    const past = live.filter(r => r.show_expire < today).sort((a, b) => b.show_expire.localeCompare(a.show_expire)
        || b.show_date.localeCompare(a.show_date) || b.show_time.localeCompare(a.show_time) || Number(b.show_id) - Number(a.show_id));
    return upcoming.concat(past.slice(0, 2));
}

function candidateIdentity({wp, source_revision}) {
    const target = process.env.GIGPRESS_TARGET || '';
    const candidate = { wordpress: wp, commit: source_revision, target };
    if (target) {
        assert.match(target, /^\d+\.\d+\.\d+$/);
        const digest = suffix => require('node:crypto').createHash('sha256')
            .update(fs.readFileSync(path.join(process.env.GIGPRESS_CANDIDATE_DIR,
                'gigpress-' + target + suffix))).digest('hex');
        candidate.sha256 = digest('.zip');
        candidate.manifest_sha256 = digest('.manifest.json');
    }
    return candidate;
}

function observeCalendars(page, base, artist, ids, snapshot, { session, js, performer }) {
    const { wp } = session;
    const urls = { regular: base + '/?feed=gigpress-ical', all: base + '/?feed=gigpress-ical-all',
        stable: base + '/?feed=gigpress-ical-stable', filtered: base + '/?feed=gigpress-ical-filtered&artist=' + artist };
    const previous = {};
    let identities;
    const python = process.env.GIGPRESS_CALENDAR_PYTHON;
    const clients = {};
    if (python) {
        assert.match(wp, /^\d+\.\d+\.\d+$/);
        assert.ok(process.env.GIGPRESS_CALENDAR_DIR, 'Provide a private folder for the isolated calendar profiles');
        for (const name of Object.keys(urls)) {
            const prefix = 'tour-' + wp + '-' + (js ? 'js' : 'native') + '-' + name + '-';
            clients[name] = fs.mkdtempSync(path.join(process.env.GIGPRESS_CALENDAR_DIR, prefix));
        }
    }
    return async (stage, shows) => {
        for (const [name, url] of Object.entries(urls)) {
            const events = await read(page, url);
            if (!identities && name === 'regular') {
                // Capture all three identities, including shows outside the upcoming window.
                await read(page, urls.all);
                identities = snapshot().events;
            }
            const key = name === 'filtered' ? 'all_uid' : name + '_uid';
            assert.deepEqual([...events.keys()].sort(), eligible(shows, name, artist)
                .map(r => identities[r.show_id][key]).sort(), name + ' membership and original UIDs');
            let changed = 0;
            for (const id of ids) {
                const uid = identities[id][key];
                const current = events.get(uid);
                assert.ok(current, name + ' missing #' + id);
                checkDates(current, shows.find(r => r.show_id === id));
                const before = previous[name]?.get(uid);
                if (before && (before.start !== current.start || before.end !== current.end || before.status !== current.status)) {
                    assert.equal(current.sequence, before.sequence + 1);
                    changed++;
                } else if (before) assert.deepEqual(current, before);
            }
            assert.equal(changed, { original: 0, moved: 3, restored: 3, final: 4 }[stage], name + ' revision count');
            if (previous[name]) {
                const tour = new Set(ids.map(id => identities[id][key]));
                for (const [uid, event] of events) if (!tour.has(uid)) assert.deepEqual(event, previous[name].get(uid));
            }
            assert.deepEqual(await read(page, url), events, name + ' unchanged refresh at ' + stage);
            previous[name] = events;
            if (python) {
                const rows = shows.filter(r => ids.includes(r.show_id)).map(row => ({
                    date: row.show_date, end: row.show_expire, time: row.show_time === '00:00:01' ? '' : row.show_time.slice(0, 5),
                    status: row.show_status === 'cancelled' ? 'CANCELLED' : 'CONFIRMED',
                    sequence: events.get(identities[row.show_id][key]).sequence
                }));
                execFileSync(python, [path.join(__dirname, 'tour-client.py'), clients[name]], { encoding: 'utf8',
                    input: JSON.stringify({ url, performer, stage, rows }), timeout: 90000 });
                if (stage === 'final' && process.env.GIGPRESS_TARGET) {
                    const profile = { candidate: candidateIdentity(session), mode: js ? 'js' : 'native', route: name };
                    fs.writeFileSync(path.join(clients[name], 'profile.json'), JSON.stringify(profile),
                        {flag: 'wx', mode: 0o600});
                }
            }
        }
    };
}

module.exports = { observeCalendars, readCalendar: read, parseCalendar, candidateIdentity };
