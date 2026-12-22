---
phase: 09
slug: filtered-all-dates-subscriptions
status: passed
nyquist_compliant: true
wave_0_complete: true
created: 2026-12-21
---

# Phase 09 validation strategy

Use the [baseline runner and pinned image](09-BASELINE.md). The PHP harness and independent ICS parser are already available. Run `public-publishing` with `--case ical-all-contract` after each functional change.

| Task | Requirements | Automated checks |
| --- | --- | --- |
| 09-01-01 | ICAL-01, ICAL-03, ICAL-05 | Exact HTTP membership for combinations, capped archive, empty and missing records, unchanged original feeds |
| 09-01-02 | ICAL-03, ICAL-04, ICAL-05 | More than 100 past rows, stable UID, statuses, reassignment, conditional requests and failure recovery |
| 09-02-01 | ICAL-06, ICAL-05 | Render shortcode, parse anchor, fetch target, rename records, override title and text, confirm original footer |
| 09-02-02 | ICAL-01, ICAL-03, ICAL-04, ICAL-05, ICAL-06 | Run public publishing across both WordPress lines, archive evidence and relevant hardening cases |

Success requires all named checks to pass without plugin errors or fatal errors. Client refresh timing is outside this phase.

## Results on December 21, 2026

All four tasks passed. The [recorded jobs](09-RESULTS.json) used source `adea183`. Each job used the PHP image for its branch from the [2.4.5 validation report](../../../../docs/audits/2.4.5-validation.json).

| Scenario | Case | Runtime combinations | Checks |
| --- | --- | ---: | ---: |
| public-publishing | all | 8 | 8 × 224 |
| public-publishing | ical-query-evidence | 1 | 7 |
| hardening | all | 2 | 2 × 278 |
| administration-workflows | settings-sections | 1 | 277 |

For each row of the JSON job list, substitute its WordPress patch, PHP branch, image ID, scenario and case in the baseline command. All jobs returned PASS with no plugin errors, menu warnings or fatal errors. The 39 new public checks and six new HTTP checks are listed by name. All seven changed PHP files also passed `php -l` in all four images. This phase did not run the entire release suite or perform a native calendar-client refresh test.
