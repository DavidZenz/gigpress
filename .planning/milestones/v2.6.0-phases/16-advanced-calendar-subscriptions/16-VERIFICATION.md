---
phase: 16-advanced-calendar-subscriptions
verified: "2026-12-24T10:36:52Z"
status: passed
score: 5/5 must-haves verified
covered_files:
  - .planning/milestones/v2.6.0-phases/16-advanced-calendar-subscriptions/16-01-PLAN.md
  - .planning/milestones/v2.6.0-phases/16-advanced-calendar-subscriptions/16-01-SUMMARY.md
  - .planning/milestones/v2.6.0-phases/16-advanced-calendar-subscriptions/16-02-PLAN.md
  - .planning/milestones/v2.6.0-phases/16-advanced-calendar-subscriptions/16-02-SUMMARY.md
  - .planning/milestones/v2.6.0-phases/16-advanced-calendar-subscriptions/16-03-PLAN.md
  - .planning/milestones/v2.6.0-phases/16-advanced-calendar-subscriptions/16-03-SUMMARY.md
  - .planning/milestones/v2.6.0-phases/16-advanced-calendar-subscriptions/16-CONTEXT.md
  - .planning/milestones/v2.6.0-phases/16-advanced-calendar-subscriptions/16-DISCUSSION-LOG.md
  - .planning/milestones/v2.6.0-phases/16-advanced-calendar-subscriptions/16-HANDOFF.md
  - .planning/milestones/v2.6.0-phases/16-advanced-calendar-subscriptions/16-RESEARCH.md
  - .planning/milestones/v2.6.0-phases/16-advanced-calendar-subscriptions/16-RESULTS.json
  - .planning/milestones/v2.6.0-phases/16-advanced-calendar-subscriptions/16-REVIEW.md
  - .planning/milestones/v2.6.0-phases/16-advanced-calendar-subscriptions/16-SECURITY.md
  - .planning/milestones/v2.6.0-phases/16-advanced-calendar-subscriptions/16-UI-REVIEW.md
  - .planning/milestones/v2.6.0-phases/16-advanced-calendar-subscriptions/16-UI-SPEC.md
  - .planning/milestones/v2.6.0-phases/16-advanced-calendar-subscriptions/16-VALIDATION.md
  - README.md
  - admin/calendar-builder.php
  - admin/calendar-presets.php
  - admin/db.php
  - admin/settings.php
  - css/gigpress-admin.css
  - gigpress.php
  - lib/calendar-selection.php
  - output/ical.php
  - scripts/gigpress-admin.js
  - tests/compat/ADMIN-BROWSER.md
  - tests/compat/CSV-BROWSER.md
  - tests/compat/administration-calendar.php
  - tests/compat/administration-settings.php
  - tests/compat/calendar-builder.cjs
  - tests/compat/hardening-csv.php
  - tests/compat/hardening-uninstall.php
  - tests/compat/public-filtered-calendar.php
  - tools/release/matrix.py
  - tools/release/spreadsheet.py
  - tools/release/test_release.py
covered_digest: "v2:sha256:7030a11fe341cf227614303ad6d5aaace73ec9c34fc0b17f11d9eb64cdc6206e"
behavior_unverified: 0
overrides_applied: 0
decision_coverage:
  honored: 4
  total: 4
  not_honored: []
human_verification: []
---

# Phase 16 verification

**Passed** · 5/5 roadmap criteria · 5/5 requirements · 4/4 [decisions](16-CONTEXT.md)

| Requirement | Evidence |
| --- | --- |
| ICAL-07 | [Anonymous calendar tests](../../../../tests/compat/public-filtered-calendar.php) verified the exact shows for combined selections, multiple populated tours, repeated IDs, named empty calendars, rejected malformed lists and unavailable entities. |
| ICAL-08 | The same tests verified ongoing and upcoming shows, a history cap spanning tied pages, unchanged IDs and revisions across overlapping calendars, cancellations and old single-ID URLs. The four [upgrade scenarios](16-RESULTS.json) each preserved 52 calendar identifiers. |
| FEED-05 | [Settings tests](../../../../tests/compat/administration-calendar.php) covered private ownership, site isolation, incomplete submissions and deletion. [Chromium](../../../../tests/compat/calendar-builder.cjs) reopened, renamed, edited and deleted a preset. After changing it to match zero shows and then deleting it, the old public URL still returned the 26 original shows. |
| FEED-06 | The settings tests compared counts with independent anonymous downloads under capped and uncapped history, checked the sample order and confirmed that a valid empty selection has no sample. |
| FEED-07 | The rendered shortcode produced the same URL as the preview. [Browser acceptance](16-UI-REVIEW.md) covered keyboard navigation, disabled JavaScript, clipboard fallback, narrow layouts and recovery after failed or stale previews. |

## Decisions honored

- **D-01:** Match any value in a populated category and require all populated categories. Upcoming stays single-select.
- **D-02:** Links carry canonical decimal IDs. Previously shared filters remain independent of private presets.
- **D-03:** Site-specific user metadata stores only a preset name and selection. Changes are explicit. The default uninstall retains data, and deliberate cleanup removes only the current site's presets.
- **D-04:** Settings → Feeds provides searchable checkboxes, selected names, counts, samples and copyable outputs. Native forms work without JavaScript.

## Integrated rehearsal

The [complete report](16-RESULTS.json) covers all 125 jobs at `d2f56d89e99046a26e7505e92480525ce8c04278`. It includes a three-site comparison of 23 CSV columns with identical re-exported bytes, zero formulas and a separate 5,000-row script-disabled import. WordPress 7.0.9 and 7.1.5 each passed single-site and network upgrades from published 2.5.0 to the temporary 2.6.0 candidate.

The two clean builds agreed. Independent verification matched the release inventory, baseline, source files and both SHA-256 digests.

| Temporary artifact | SHA-256 |
| --- | --- |
| ZIP | `11f4952350e06b7bd941011e6aacc2b2572a5b7d457eb9a2bfa10dc1d5ac73b6` |
| Manifest | `6c93a83d85ebd27357b9b48d4f8b7f3b85005f557b0c06bbed9368d1f424c87f` |

See the [validation record](16-VALIDATION.md) for WordPress core notices, the [review](16-REVIEW.md) for resolved issues and the [control checks](16-SECURITY.md) for the planned boundaries. The source version remains 2.5.0. The milestone audit, version bump and approval-gated release are separate steps.
