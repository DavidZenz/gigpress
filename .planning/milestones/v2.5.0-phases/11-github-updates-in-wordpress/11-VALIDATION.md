---
phase: 11
slug: github-updates-in-wordpress
status: passed
nyquist_compliant: true
wave_0_complete: true
created: 2026-12-22
---

# Phase 11 validation strategy

| Plan | Requirements | Required checks |
| --- | --- | --- |
| 01 | UPD-01, UPD-03 | Stable compatible offers, exact identity, no unrelated callbacks, cache and forced refresh, malformed metadata, unavailable hosts and rate limits. |
| 02 | UPD-01, UPD-02, UPD-03 | Native details and updates, altered release, wrong ZIP layout, version and checksum, cleanup and safe retry. |
| 03 | UPD-02, UPD-04, UPD-05 | Manual 2.4.5 upgrade and controlled next release in isolated sites, permission checks, single-site and network activation, database snapshots, public calendars and documentation. |

Use the WordPress updater fixture, existing preservation checks, syntax checks and the public and administration regressions. Use no live release to demonstrate an upgrade.

## Results on December 22, 2026

[Recorded results](11-RESULTS.json) for `1826a80` cover all three plans. The [browser fixture](11-BROWSER.md) used the original 2.4.5 installation ZIP and two synthetic versions. Each synthetic version produced identical ZIP and manifest bytes across two temporary builds. All 107 files matched their recorded hashes.

| Check | Result |
| --- | --- |
| Offline updater checks | 61 passed per runtime on PHP 8.3.38, 8.4.29, 8.5.14 and 8.6.1 |
| Native manual and subsequent upgrades | Four passed across single-site and network administration |
| Upgrade preservation | 11 cases passed on each of two runtime combinations |
| Administration and public publishing | Eight runs each, 1,260 and 224 assertions per run respectively |
| Hardening | Two runs of 278 assertions |
| Large archive | Seven checks passed, 5,783 eligible shows on 58 pages without duplicates |
| Settings and calendar controls | 20 save checks and a separate Chromium run passed |
| Syntax | Six PHP files parsed on four runtimes. Node and Bash parsed the browser and runner scripts. |

The 20 regression jobs account for 12,455 passing assertions with repeated runtime coverage. The offline checks, browser runs and migration cases are separate. The [fixture guide](../../../../tests/compat/ADMIN-BROWSER.md#github-update-acceptance) documents repeatable commands. The release-wide suite belongs to Phase 12.
