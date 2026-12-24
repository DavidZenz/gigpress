---
phase: 16
slug: advanced-calendar-subscriptions
status: validated
nyquist_compliant: true
wave_0_complete: true
---

# Phase 16 validation

All six tasks passed. See the [verification report](16-VERIFICATION.md) and [machine-readable results](16-RESULTS.json). The rehearsal started from a clean checkout of d2f56d8 with the pinned 2.5.0 baseline.

| Task | Requirement | Verified behavior |
| --- | --- | --- |
| 01-01 | ICAL-07 | Combined HTTP and shortcode selection, canonical IDs, malformed and empty results |
| 01-02 | ICAL-08 | Identical events, cancellations, history ranking across tied pages, legacy feeds |
| 02-01 | FEED-06 | Sample and count parity with independently parsed anonymous responses |
| 02-02 | FEED-07 | Scripted, keyboard and native multi-selection with matching URL, shortcode and fallback |
| 03-01 | FEED-05 | Ownership, explicit actions, reloading settings, edits and deletion with old URL |
| 03-02 | All five | Results from both browser modes, capacity, spreadsheet, upgrade and integrated release checks |

## Validation record

- On December 24, 2026, all 26 offline release tests passed. Each PHP branch from 8.3 through 8.6 linted 113 PHP files and passed 61 CSV mapping assertions.
- All nine administration cases and all eleven jobs with the all-dates contract passed. Each calendar contract exercised 87 assertions. The [browser checks](16-UI-REVIEW.md) cover copying, selection, stale responses, keyboard operation, narrow viewports and script-disabled forms.
- The [release procedure](../../../../docs/releasing.md) ran in rehearsal mode for 2.6.0 with four workers after an OrbStack restart. Both builds matched. The independent package check verified the manifest against all 114 files and confirmed the expected 125-job inventory. The report contains only the fresh run.
- WordPress 7.0.7 and 7.0.9 on PHP 8.6 recorded known core deprecations in the POMO stream constructor and the use of spl_object_hash. The report retains the counts from all three affected jobs.
