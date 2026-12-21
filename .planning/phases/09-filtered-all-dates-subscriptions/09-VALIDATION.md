---
phase: 09
slug: filtered-all-dates-subscriptions
status: planned
nyquist_compliant: false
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
