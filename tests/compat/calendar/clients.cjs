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

function recorder(client, zone, session) {
    const proof = { client, zone, history: [] };
    let previous;
    return {
        proof,
        async check(stage, rows) {
            const { events, versions, refreshes } = await session.refresh(stage, rows);
            assert.equal(refreshes, 2);
            assert.equal(events.length, 12);
            assert.equal(new Set(events.map(event => event[0])).size, 12);
            if (!previous) proof.versions = versions;
            assert.deepEqual(versions, proof.versions);
            const differences = events.filter((event, i) => !previous || JSON.stringify(event) !== JSON.stringify(previous[i]));
            const cancelled = events.filter(event => event.at(-1) === 'CANCELLED').length;
            assert.equal(cancelled, Number(stage === 'cancel'));
            // Retain full initial values, then the displayed rows that changed. No URLs or calendar IDs.
            proof.history.push({ stage, refreshes, shows: events.length, cancelled, duplicates: 0, differences });
            previous = events;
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

function open({ visitor, url }) {
    const { GIGPRESS_TOUR_PYTHON: python, GIGPRESS_TOUR_REPORTS: output } = process.env;
    if (!python && !output) return null;
    assert.ok(python && output && path.isAbsolute(python) && path.isAbsolute(output), 'Set the calendar reader and report paths');
    assert.match(url, /^http:\/\/127\.0\.0\.1:\d+\/\?feed=gigpress-ical-filtered&artist=[1-9]\d*$/);
    const dir = fs.lstatSync(output);
    assert.ok(dir.isDirectory() && dir.uid === process.getuid() && !(dir.mode & 0o077), 'Use a private report directory');
    const readers = zones.map(zone => recorder('khal', zone, khal(python, url, zone)));
    return {
        observe: (stage, rows) => all(readers.map(reader => reader.check(stage, rows))),
        save(candidate) {
            for (const { proof } of readers) {
                assert.deepEqual(proof.history.map(item => item.stage), candidate.history.map(item => item.stage));
                for (const [i, step] of proof.history.entries()) {
                    assert.equal(step.differences.length, i === 0 ? 12 : candidate.history[i].changes);
                }
            }
            const data = { candidate, readers: readers.map(reader => reader.proof) };
            assert.match(candidate.wordpress, /^7\.\d+\.\d+$/);
            fs.writeFileSync(path.join(output, 'clients-' + candidate.wordpress + '.json'),
                JSON.stringify(data, null, 2) + '\n', { flag: 'wx', mode: 0o600 });
        },
        close: () => all(readers.map(async reader => reader.close()))
    };
}

module.exports = { open };
