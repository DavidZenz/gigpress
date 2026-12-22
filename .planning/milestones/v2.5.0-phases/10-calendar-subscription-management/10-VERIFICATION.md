---
phase: 10-calendar-subscription-management
verified: 2026-12-22T12:26:46Z
status: passed
score: 4/4 must-haves verified
covered_files:
  - .planning/milestones/v2.5.0-phases/10-calendar-subscription-management/10-01-PLAN.md
  - .planning/milestones/v2.5.0-phases/10-calendar-subscription-management/10-01-SUMMARY.md
  - .planning/milestones/v2.5.0-phases/10-calendar-subscription-management/10-02-PLAN.md
  - .planning/milestones/v2.5.0-phases/10-calendar-subscription-management/10-02-SUMMARY.md
  - .planning/milestones/v2.5.0-phases/10-calendar-subscription-management/10-CONTEXT.md
  - .planning/milestones/v2.5.0-phases/10-calendar-subscription-management/10-DISCUSSION-LOG.md
  - .planning/milestones/v2.5.0-phases/10-calendar-subscription-management/10-HANDOFF.md
  - .planning/milestones/v2.5.0-phases/10-calendar-subscription-management/10-PATTERNS.md
  - .planning/milestones/v2.5.0-phases/10-calendar-subscription-management/10-RESEARCH.md
  - .planning/milestones/v2.5.0-phases/10-calendar-subscription-management/10-RESULTS.json
  - .planning/milestones/v2.5.0-phases/10-calendar-subscription-management/10-REVIEW.md
  - .planning/milestones/v2.5.0-phases/10-calendar-subscription-management/10-UI-REVIEW.md
  - .planning/milestones/v2.5.0-phases/10-calendar-subscription-management/10-UI-SPEC.md
  - .planning/milestones/v2.5.0-phases/10-calendar-subscription-management/10-VALIDATION.md
  - .planning/milestones/v2.5.0-phases/10-calendar-subscription-management/10-desktop.png
  - .planning/milestones/v2.5.0-phases/10-calendar-subscription-management/10-mobile.png
  - .planning/milestones/v2.5.0-phases/10-calendar-subscription-management/10-narrow.png
  - .planning/milestones/v2.5.0-phases/11-github-updates-in-wordpress/11-RESULTS.json
  - .planning/milestones/v2.5.0-phases/12-release-automation-and-compatibility-testing/12-RESULTS.json
  - README.md
  - admin/calendar-builder.php
  - admin/settings.php
  - css/gigpress-admin.css
  - gigpress.php
  - lib/update-package.php
  - lib/updates.php
  - output/ical.php
  - readme.txt
  - scripts/gigpress-admin.js
  - tests/compat/ADMIN-BROWSER.md
  - tests/compat/administration-calendar.php
  - tests/compat/administration-settings.php
  - tests/compat/calendar-builder.cjs
  - tools/release/matrix.py
covered_digest: "v2:sha256:d964814397e9e7ca6f078729db1b2b44e4b957a8b02ed4bba401daef989592fc"
behavior_unverified: 0
overrides_applied: 0
decision_coverage:
  honored: 4
  total: 4
  not_honored: []
human_verification: []
---

# Phase 10 verification

**Passed** · 4/4 criteria · 4/4 decisions · Reverified on `3c95baf`

Administrators can generate a public calendar link in **GigPress → Settings → Feeds**. Previewing a selection leaves settings unchanged. The all-dates shortcode points to the same calendar.

| Requirement | Evidence |
| --- | --- |
| FEED-01 · Choose a calendar | All dates is the default. Upcoming shows uses its own limit. The [browser run](10-UI-REVIEW.md) combined artist, tour and venue, searched a longer list and reset it without losing scope. The native GET form also worked with scripts disabled. The UUID route remains separate. |
| FEED-02 · Preview events | Each of eight administration jobs compared 36 previews to anonymous downloads, covering two scopes, two limit configurations and nine selections. The [fixture](../../../../tests/compat/administration-calendar.php) includes multiday shows, sold-out dates, cancellations, deleted rows and an empty calendar. Checks cover counts, saved limits and unchanged settings. |
| FEED-03 · Copy the URL | Chromium exercised keyboard and pointer input, delayed and denied writes, manual selection, retry, reset after a missing artist and rapid changes. The [desktop](10-desktop.png), [phone](10-mobile.png) and [long-name](10-narrow.png) views fit their available widths. |
| FEED-04 · Generate the shortcode | Every administration job rendered 18 all-dates shortcodes and compared each target to its URL. Only selected IDs appear, in artist, tour and venue order. The browser test checked copy success and denial for the shortcode. Upcoming shows offered only a URL. |

## Checks and boundaries

The [results](10-RESULTS.json) record 12,455 assertions in 20 passing jobs, counting repetitions across WordPress 7.0.9 and 7.1.5 and PHP 8.3–8.6. Administration and public publishing covered all eight combinations each. Two hardening jobs, one archive job and one settings save with independent read-back also passed. The archive traversed all 5,783 eligible rows once.

The [browser test](../../../../tests/compat/calendar-builder.cjs) used synthetic data and simulated clipboard responses in Chromium. The phase did not include native calendar refresh or a release rehearsal. See [validation](10-VALIDATION.md), [code review](10-REVIEW.md), [plan 01](10-01-SUMMARY.md) and [plan 02](10-02-SUMMARY.md).

## Phase 11 recheck

The [updater revision](../11-github-updates-in-wordpress/11-RESULTS.json) changed the shared bootstrap and documentation. The administration and public matrices passed on all eight WordPress and PHP combinations, including calendar counts, subscriptions and shortcode links. The archive, hardening, settings save and calendar builder browser checks also passed. The [upgrade tests](../11-github-updates-in-wordpress/11-BROWSER.md) preserved both existing event identity sets through manual and native updates.

## Phase 12 recheck

The [release suite](../12-release-automation-and-compatibility-testing/12-RESULTS.json) passed all 125 jobs on the 2.5.0 candidate, including nine public and nine administration jobs, the two independent first subscriptions, the calendar builder browser test, 61 updater assertions on each supported PHP branch and four actual ZIP upgrades. Both sets of 26 calendar UIDs and all installed file hashes matched. The later 2.5.1 update remained synthetic.
