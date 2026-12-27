---
phase: 27
slug: public-listings-and-calendar-accuracy
status: draft
nyquist_compliant: false
wave_0_complete: false
created: "2026-12-27"
---

# Phase 27 validation strategy

| Plan | Requirements | Initial test and expectation |
| --- | --- | --- |
| 01 | PUB-09 | Time and calendar case. Compare fixed July midnight and date-line decisions, the old cutoff, ongoing shows, ticket links, menus, real queries and limits. |
| 02 | PUB-08 | Same case. Check all public views, time and date-only formats, previews and owner compatibility. |
| 03 | FEED-10, FEED-12, PUB-10 | Inspect rendered Google links and JSON-LD and parse RSS and iCalendar from HTTP. Compare both offsets, unknown clocks and scoped/capped results. |
| 04 | FEED-11 | Calendar identities case. Observe each original URL and ID through edits, moves, cancellation and Undo. Repeat reads and verify tied pages. |
| 05 | All six | Test the installed ZIP in Chromium with both script modes, test the release validator and run the complete local compatibility rehearsal. |

## Feedback loop

Use `rtk proxy bash tests/compat/run.sh cell --wp 7.1.5 --php 8.3 --scenario hardening --case time-calendar` during implementation. Use `--case calendar-identities` for revisions, `--case archive-bench` for the 50,000-row archive, and `--scenario public-publishing --case ical-query-evidence` for the 6,100-row test. Record failures before fixes and rerun after changes. Use pinned archives and images and isolated disposable sites. Preserve every existing release check. Verify the final ZIP, manifest, source commit and report.

## Manual scope

Inspect rendered pages for wrapping, date readability and cancelled actions. Phase 28 covers additional calendar client interoperability.
