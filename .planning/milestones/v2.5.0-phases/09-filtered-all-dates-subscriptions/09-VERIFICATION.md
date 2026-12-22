---
phase: 09-filtered-all-dates-subscriptions
verified: 2026-12-22T12:26:46Z
status: passed
score: 5/5 must-haves verified
covered_files:
  - .planning/milestones/v2.5.0-phases/09-filtered-all-dates-subscriptions/09-01-PLAN.md
  - .planning/milestones/v2.5.0-phases/09-filtered-all-dates-subscriptions/09-01-SUMMARY.md
  - .planning/milestones/v2.5.0-phases/09-filtered-all-dates-subscriptions/09-02-PLAN.md
  - .planning/milestones/v2.5.0-phases/09-filtered-all-dates-subscriptions/09-02-SUMMARY.md
  - .planning/milestones/v2.5.0-phases/09-filtered-all-dates-subscriptions/09-BASELINE.json
  - .planning/milestones/v2.5.0-phases/09-filtered-all-dates-subscriptions/09-BASELINE.md
  - .planning/milestones/v2.5.0-phases/09-filtered-all-dates-subscriptions/09-CONTEXT.md
  - .planning/milestones/v2.5.0-phases/09-filtered-all-dates-subscriptions/09-DISCUSSION-LOG.md
  - .planning/milestones/v2.5.0-phases/09-filtered-all-dates-subscriptions/09-PATTERNS.md
  - .planning/milestones/v2.5.0-phases/09-filtered-all-dates-subscriptions/09-RESEARCH.md
  - .planning/milestones/v2.5.0-phases/09-filtered-all-dates-subscriptions/09-RESULTS.json
  - .planning/milestones/v2.5.0-phases/09-filtered-all-dates-subscriptions/09-REVIEW.md
  - .planning/milestones/v2.5.0-phases/09-filtered-all-dates-subscriptions/09-VALIDATION.md
  - .planning/milestones/v2.5.0-phases/10-calendar-subscription-management/10-RESULTS.json
  - .planning/milestones/v2.5.0-phases/11-github-updates-in-wordpress/11-RESULTS.json
  - .planning/milestones/v2.5.0-phases/12-release-automation-and-compatibility-testing/12-RESULTS.json
  - README.md
  - gigpress.php
  - lib/calendar-selection.php
  - lib/feed-response.php
  - lib/update-package.php
  - lib/updates.php
  - output/ical.php
  - readme.txt
  - tests/compat/hardening-feeds.php
  - tests/compat/public-feeds.php
  - tests/compat/public-filtered-calendar.php
  - tools/release/matrix.py
covered_digest: "v2:sha256:90996c9435bd3cf34b7076985c95c849377f839a38d63567a43ba168272857f7"
behavior_unverified: 0
overrides_applied: 0
decision_coverage:
  honored: 4
  total: 4
  not_honored: []
human_verification: []
---

# Phase 09 verification

**Passed** · 5/5 success criteria · 4/4 decisions · Reverified on `3c95baf`

The [original results](09-RESULTS.json) cover 12 WordPress jobs and 2,632 passing assertions on `adea183`. Phase 10 introduced shared limit readers and updated both readmes and plugin registration. The [December 22 rerun](../10-calendar-subscription-management/10-RESULTS.json) repeated the public matrix, archive, hardening and settings checks against `786c639`. No plugin errors, fatal errors or menu warnings were recorded.

## Goal achievement

| Criterion | Requirement | Evidence |
| --- | --- | --- |
| 1 · Exact selections and unavailable calendars | ICAL-01 | Verified all seven single and combined selections using anonymous HTTP. A valid empty tour yields a named 200 calendar. Invalid input returns 400, an unknown venue or deleted tour returns 404, and a failed lookup or second page returns 503 without calendar bytes. |
| 2 · Matching history and pagination | ICAL-03 | With a cap of two the intersection returns shows 31002 and 31003 plus 31008–31010. Newer nonmatching shows cannot displace them. The 105 cap and zero cap both return the expected IDs once across tied pages. The original archive still returns 5,783 eligible rows on 58 pages without duplicates. |
| 3 · Event identity and status | ICAL-04 | Compared the same event across the site, artist, tour, venue and intersection. A time edit increases its revision and the UID persists through cancellation, reinstatement, sold-out status and transfer. Deleted shows are absent. |
| 4 · Shortcode placement | ICAL-06 | Parsed the rendered link, fetched its exact query and compared event IDs. Verified custom text, default names, renamed records, title overrides, omitted invalid links, unmodified templates and footer behavior. |
| 5 · Compatibility | ICAL-05 | Public checks passed on WordPress 7.0.9 and 7.1.5 with PHP 8.3.38, 8.4.29, 8.5.14 and 8.6.1. The original all-dates and UUID feeds stay site-wide. Upcoming filters, discovery, theme overrides, pretty permalink settings, conditional reads and HEAD requests passed. |

## Evidence

- [Public calendar checks](../../../../tests/compat/public-filtered-calendar.php) extend the [existing all-dates case](../../../../tests/compat/public-feeds.php). Each of the eight public jobs ran ten cases and 224 checks.
- [Feed response checks](../../../../tests/compat/hardening-feeds.php) ran inside both 278-check hardening jobs. [Settings tests](../../../../tests/compat/administration-settings.php) passed all 366 checks on each of eight runtimes, including the original settings coverage. The separate archive run passed seven checks.
- [Plan 01](09-01-SUMMARY.md), [plan 02](09-02-SUMMARY.md), [validation instructions](09-VALIDATION.md) and [code review](09-REVIEW.md) document the sequence.

## Scope

This verifies the plugin and its public output. Native calendar refresh, client-side deduplication and the full release compatibility suite were outside this phase. The [Phase 10 browser report](../10-calendar-subscription-management/10-UI-REVIEW.md) covers the link generator and preview.

## Phase 11 recheck

The [updater revision](../11-github-updates-in-wordpress/11-RESULTS.json) changed the shared bootstrap and documentation. The administration and public matrices passed on all eight WordPress and PHP combinations, including calendar counts, subscriptions and shortcode links. The archive, hardening, settings save and calendar builder browser checks also passed. The [upgrade tests](../11-github-updates-in-wordpress/11-BROWSER.md) preserved both existing event identity sets through manual and native updates.

## Phase 12 recheck

The [release suite](../12-release-automation-and-compatibility-testing/12-RESULTS.json) passed all 125 jobs on the 2.5.0 candidate, including nine public and nine administration jobs, the two independent first subscriptions, the calendar builder browser test, 61 updater assertions on each supported PHP branch and four actual ZIP upgrades. Both sets of 26 calendar UIDs and all installed file hashes matched. The later 2.5.1 update remained synthetic.
