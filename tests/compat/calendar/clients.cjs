'use strict';
// Live readers are opt-in. The installed browser journey always runs on both WordPress lines.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { execFile } = require('node:child_process');
const execute = require('node:util').promisify(execFile);
const zones = ['America/Los_Angeles', 'Pacific/Auckland'];

function khal(python, url, zone) {
    const root = fs.mkdtempSync(path.join(os.tmpdir(), 'tour-'));
    return {
        async refresh(stage, rows) {
            const command = execute(python, ['-B', path.join(__dirname, 'reader.py'), root], { timeout: 150000 });
            command.child.stdin.end(JSON.stringify({ url, zone, stage, rows }));
            const { stdout } = await command;
            return JSON.parse(stdout);
        },
        close() { fs.rmSync(root, { recursive: true }); }
    };
}

function thunderbird(image, visitor, url, zone) {
    // The guest can only reach loopback. A GET from the guest triggers a GET to the single, fixed fixture URL.
    const name = 'gigpress-tour-' + require('node:crypto').randomUUID();
    let child, lines, stopped;
    const send = request => child.stdin.write(JSON.stringify(request) + '\n');
    async function read() {
        let timer;
        try {
            const timeout = new Promise((_, reject) => {
                timer = setTimeout(() => reject(new Error('Thunderbird timed out in ' + zone)), 60000);
            });
            for (;;) {
                const { done, value } = await Promise.race([lines.next(), timeout]);
                if (done) throw new Error('Thunderbird exited early in ' + zone);
                if (value.startsWith('TOUR ')) return JSON.parse(value.slice(5));
            }
        } finally {
            clearTimeout(timer);
        }
    }

    return {
        async refresh(stage, rows) {
            if (!child) {
                assert.equal(stage, 'baseline');
                child = require('node:child_process').spawn('docker', [
                    'run', '--pull=never', '--name', name, '--rm', '-i', '--init', '--network', 'none', '--cap-drop=ALL',
                    '--shm-size=256m', '--mount', 'type=bind,src=' + __dirname + ',dst=/work,readonly',
                    image, 'dbus-run-session', '--', 'xvfb-run', '-a', '-s', '-screen 0 1600x1050x24',
                    'python3', '-B', '-u', '/work/thunderbird.py'
                ], { stdio: ['pipe', 'pipe', 'inherit'] });
                stopped = new Promise(resolve => {
                    child.once('error', () => resolve(1));
                    child.once('close', resolve);
                });
                child.stdin.on('error', () => {}); // An early exit is reported by read() or close().
                lines = require('node:readline').createInterface({ input: child.stdout })[Symbol.asyncIterator]();
                send({ url, zone });
                assert.deepEqual(await read(), { ready: true });
            }
            send({ rows });
            for (let i = 0; i < 2; i++) {
                assert.deepEqual(await read(), { get: true });
                const response = await visitor.request.get(url, { maxRedirects: 0 });
                assert.equal(response.status(), 200);
                assert.equal(response.url(), url);
                assert.match(response.headers()['content-type'], /^text\/calendar/);
                send({ body: await response.text() });
            }
            return read();
        },
        async close() {
            if (!child) return;
            child.stdin.end();
            const timer = setTimeout(() => execFile('docker', ['rm', '-f', name], () => {}), 15000);
            try {
                assert.equal(await stopped, 0, 'Thunderbird did not exit cleanly');
            } finally {
                clearTimeout(timer);
            }
        }
    };
}

function recorder(client, zone, session) {
    const proof = { client, zone, history: [] };
    let previous = new Map();
    return {
        proof,
        async check(stage, rows) {
            const { events, versions, refreshes } = await session.refresh(stage, rows);
            assert.equal(refreshes, 2);
            assert.equal(events.length, rows.length);
            assert.equal(new Set(events.map(event => event[0])).size, rows.length);
            if (!previous.size) proof.versions = versions;
            assert.deepEqual(versions, proof.versions);
            const differences = events.filter(event => JSON.stringify(event) !== previous.get(event[0]));
            const cancelled = events.filter(event => event.at(-1) === 'CANCELLED').length;
            assert.equal(cancelled, Number(stage === 'cancel'));
            // Retain full initial values, then the displayed rows that changed. No URLs or calendar IDs.
            proof.history.push({ stage, refreshes, shows: events.length, cancelled, duplicates: 0, differences });
            previous = new Map(events.map(event => [event[0], JSON.stringify(event)]));
        },
        close: session.close
    };
}

async function all(tasks) {
    // Let every reader finish before removing any profile, including when a peer fails.
    const results = await Promise.allSettled(tasks);
    const failed = results.find(item => item.status === 'rejected');
    if (failed) throw failed.reason;
}

function open({ visitor, url, publication = false }) {
    const { GIGPRESS_TOUR_PYTHON: python, GIGPRESS_TOUR_REPORTS: output, GIGPRESS_TOUR_IMAGE: image } = process.env;
    if (!python && !output && !image) return null;
    assert.ok(python && output && path.isAbsolute(python) && path.isAbsolute(output), 'Set the calendar reader and report paths');
    assert.match(image, /^sha256:[a-f0-9]{64}$/, 'Use the ID of the locally built calendar image');
    assert.match(url, /^http:\/\/127\.0\.0\.1:\d+\/\?feed=gigpress-ical-filtered&artist=[1-9]\d*$/);
    const dir = fs.lstatSync(output);
    assert.ok(dir.isDirectory() && dir.uid === process.getuid() && !(dir.mode & 0o077), 'Use a private report directory');
    const readers = zones.flatMap(zone => [
        recorder('khal', zone, khal(python, url, zone)),
        recorder('Thunderbird', zone, thunderbird(image, visitor, url, zone))
    ]);
    return {
        observe: (stage, rows) => all(readers.map(reader => reader.check(stage, rows))),
        save(candidate) {
            for (const { proof } of readers) {
                assert.deepEqual(proof.history.map(item => item.stage), candidate.history.map(item => item.stage));
                for (const [i, step] of proof.history.entries()) {
                    const count = publication ? candidate.history[i].shows : 12;
                    assert.equal(step.shows, count);
                    const added = i === 0 ? count : count - proof.history[i - 1].shows;
                    assert.equal(step.differences.length, added + candidate.history[i].changes);
                }
            }
            const data = { candidate, image, readers: readers.map(reader => reader.proof) };
            assert.match(candidate.wordpress, /^7\.\d+\.\d+$/);
            const prefix = publication ? 'publication-' : 'clients-';
            fs.writeFileSync(path.join(output, prefix + candidate.wordpress + '.json'),
                JSON.stringify(data, null, 2) + '\n', { flag: 'wx', mode: 0o600 });
        },
        close: () => all(readers.map(async reader => reader.close()))
    };
}

module.exports = { open };
