# Phase 17 · Multi-selection Show Listings

December 24, 2026 · Discussion open · [Requirements](../../v2.7.0-REQUIREMENTS.md#multi-selection-show-listings) · [Roadmap](../../v2.7.0-ROADMAP.md#phase-17-multi-selection-show-listings)

## Published starting point

The [2.6.0 release](https://github.com/DavidZenz/gigpress/releases/tag/2.6.0) is immutable at `b23efc79c7b5c6d0c6c04c710bcb00f3033dba86`. Its [approved run](https://github.com/DavidZenz/gigpress/actions/runs/51574359016) passed all 125 jobs and both public downloads matched the reviewed artifact. The release includes 114 files.

| File | Bytes | SHA-256 |
| --- | ---: | --- |
| gigpress-2.6.0.zip | 545912 | `880c08b73f561d8a35d5d6c7a55e8d9b98dc7923af8077fdc3a607d4a2a25f59` |
| gigpress-2.6.0.manifest.json | 11597 | `bf03cf43181bef44c088c368dd044eeeba7e24e565132a913092cf3fd3e5cea4` |

Before the first planning commit, the package verifier matched the files against the checkout and the review bundle digest was `61d9ce7150a54a0326d2aa4b8077c55d0ce846edf8e52809484b14f43fdbac3c`. Metadata and all 26 offline release tests passed. A second offline run pointed `release.CONFIG` at a temporary 2.6.0 pin and passed all 26 tests, including two identical temporary 2.7.0 builds. [The checked-in pin](../../../../tools/release/baseline.json) remains at 2.5.0 until Phase 17 implementation. These were preparation checks. The integrated rehearsal and qualification are still ahead.

## Reproduced on a disposable WordPress site

WordPress 7.1.5, PHP 8.3.38, GigPress 2.6.0. Only planning documents had changed since publication. The [browser fixture](../../../../tests/compat/browser-bootstrap.php) seeded 26 shows. Inside a transaction, one show moved to each of two additional artists. The remaining 24 stayed with the original artist. One of those 24 ran from November 30 through December 25, 2026 with the plugin date at December 24. The other 25 dates stayed on May 6, 2032. The check rendered through WordPress `do_shortcode`, counted distinct primary rows by `data-show-id` and inspected monthly options with counts enabled. Detail rows repeat the primary ID. The experiment rolled back its changes and the runner confirmed removal of the services and volumes.

| Case | Observed on 2.6.0 | Phase 17 relevance |
| --- | --- | --- |
| Original artist only | 24 shows | Preserve the valid single-ID path. |
| `[gigpress_shows artist="1,2" group_artists="no"]` | All 26 including the third artist | The first two artists own 25. Check exact member IDs. |
| Upcoming | 26 rows, menu shows May 2032 with 25 | The ongoing show has no corresponding month. |
| Past | Zero rows, menu shows November 2026 with one | This show was still ongoing on the fixture date. |
| Today | One ongoing show, menu shows May 2032 with 25 | The current menu falls back to upcoming for this scope. |
| Limit 2 | Four grouped rows, two flat rows | Grouping historically applies a limit per artist. |
| Select May 2032 in a flat listing with limit 2 | 25 shows | An explicit date selection currently removes the display limit. |

These observations establish the starting behavior on one runtime. Turn them into repeatable assertions using dates relative to the fixture clock. Test both supported WordPress lines with the existing [public layout](../../../../tests/compat/public-layout.php), [migrated data](../../../../tests/compat/public-migrated.php) and [calendar](../../../../tests/compat/public-filtered-calendar.php) cases.

## Decisions for discussion

| Area | Recommendation |
| --- | --- |
| Selection syntax and errors | Follow [Phase 16](../../v2.6.0-phases/16-advanced-calendar-subscriptions/16-CONTEXT.md). Accept up to 25 comma-separated IDs per group, deduplicate, match any within a group and require every populated group. Reject the entire unavailable selection. Distinguish it from a valid empty result. |
| Grouping and limits | Retain per-artist limits when grouped and one overall limit when flat. Keep the original artist column for flat multi-artist results, headings for groups and deterministic order on ties. |
| Dates and counts | Share eligibility based on expiry for upcoming and past. Today spans start through expiry. Group by the start month or year. Keep full period counts and the existing explicit-date limit behavior. |
| Subscriptions and templates | Preserve existing single-ID behavior. A multi-ID listing should offer a clearly labeled all-dates subscription for the entire entity selection when enabled. Keep the existing upcoming and RSS routes and custom template variables compatible. |

## Maintenance and handoff

The [earlier failed release run](https://github.com/DavidZenz/gigpress/actions/runs/51569497822) reached a Linux-only browser timeout after the automatic compatibility checks had passed. Include earlier Linux browser coverage. Advance the installation baseline and add a second checkpoint on 2.6.0 to [the native upgrade test](../../../../tests/compat/updates/browser.cjs) for profiles and presets. Retain the existing manual installation, retry, pending review and calendar identity checks.

See the [integration notes](../../v2.7.0-research/ARCHITECTURE.md) and [acceptance risks](../../v2.7.0-research/PITFALLS.md). Phase 17 covers the public listing behavior and release preparation. The listing builder, editor block and visitor controls follow in Phases 18–20. Keep the published version at 2.6.0 until release preparation.
