---
phase: 36-ticket-integrity-and-release-qualification
verified: "2026-12-31T14:43:16Z"
status: passed
score: 5/5 must-haves verified
covered_files:
  - .planning/milestones/v2.11.0-phases/36-ticket-integrity-and-release-qualification/36-01-PLAN.md
  - .planning/milestones/v2.11.0-phases/36-ticket-integrity-and-release-qualification/36-01-SUMMARY.md
  - .planning/milestones/v2.11.0-phases/36-ticket-integrity-and-release-qualification/36-02-PLAN.md
  - .planning/milestones/v2.11.0-phases/36-ticket-integrity-and-release-qualification/36-02-SUMMARY.md
  - .planning/milestones/v2.11.0-phases/36-ticket-integrity-and-release-qualification/36-03-PLAN.md
  - .planning/milestones/v2.11.0-phases/36-ticket-integrity-and-release-qualification/36-03-SUMMARY.md
  - .planning/milestones/v2.11.0-phases/36-ticket-integrity-and-release-qualification/36-04-PLAN.md
  - .planning/milestones/v2.11.0-phases/36-ticket-integrity-and-release-qualification/36-04-SUMMARY.md
  - .planning/milestones/v2.11.0-phases/36-ticket-integrity-and-release-qualification/36-05-PLAN.md
  - .planning/milestones/v2.11.0-phases/36-ticket-integrity-and-release-qualification/36-05-SUMMARY.md
  - .planning/milestones/v2.11.0-phases/36-ticket-integrity-and-release-qualification/36-06-PLAN.md
  - .planning/milestones/v2.11.0-phases/36-ticket-integrity-and-release-qualification/36-06-SUMMARY.md
  - .planning/milestones/v2.11.0-phases/36-ticket-integrity-and-release-qualification/36-CONTEXT.md
  - .planning/milestones/v2.11.0-phases/36-ticket-integrity-and-release-qualification/36-DISCUSSION-LOG.md
  - .planning/milestones/v2.11.0-phases/36-ticket-integrity-and-release-qualification/36-HANDOFF.md
  - .planning/milestones/v2.11.0-phases/36-ticket-integrity-and-release-qualification/36-MANIFEST.json
  - .planning/milestones/v2.11.0-phases/36-ticket-integrity-and-release-qualification/36-PATTERNS.md
  - .planning/milestones/v2.11.0-phases/36-ticket-integrity-and-release-qualification/36-RESEARCH.md
  - .planning/milestones/v2.11.0-phases/36-ticket-integrity-and-release-qualification/36-RESULTS.json
  - .planning/milestones/v2.11.0-phases/36-ticket-integrity-and-release-qualification/36-REVIEW.md
  - .planning/milestones/v2.11.0-phases/36-ticket-integrity-and-release-qualification/36-SECURITY.md
  - .planning/milestones/v2.11.0-phases/36-ticket-integrity-and-release-qualification/36-UI-REVIEW.md
  - .planning/milestones/v2.11.0-phases/36-ticket-integrity-and-release-qualification/36-VALIDATION.md
  - docs/releasing.md
  - tests/compat/README-publication-tour.md
  - tests/compat/announcement-browser.cjs
  - tests/compat/fixtures/announcements.php
  - tests/compat/fixtures/publication-tour.php
  - tests/compat/publication-origin.cjs
  - tests/compat/publication-tour.cjs
  - tests/compat/run.sh
  - tests/compat/ticket-origin.cjs
  - tests/compat/ticket-tour.cjs
  - tests/compat/tour-calendars.cjs
  - tests/compat/tour-reference.cjs
  - tests/compat/updates/browser.cjs
  - tests/compat/updates/pending.php
  - tests/compat/updates/preferences.php
  - tests/compat/updates/run.sh
  - tests/compat/updates/site.php
  - tests/compat/updates/subscriptions.cjs
  - tests/compat/updates/tickets.php
  - tools/release/candidate.py
  - tools/release/matrix.py
  - tools/release/release.py
  - tools/release/test_release.py
covered_digest: "v2:sha256:15b4cc083e1b5990d71b0b169f009ed0c168507f50da49c25a3f3df9a1e587cf"
---

# Phase 36 · Ticket Integrity and Release Qualification

All five criteria passed on the installed rehearsal candidate at `6df20ca`. Both publication jobs ran on PHP 8.3 with WP-Cron disabled. All four upgrade paths used the pinned 2.10.0 release.

| Requirement | Observed result |
| --- | --- |
| TOUR-03 | Both WordPress 7.0.9 and 7.1.5 imported, previewed and announced 30 dates. Ten publication stages and 22 sale observations per site preserved Vienna, London and New York performance clocks through the Auckland site change. |
| PUB-15 | Checked each destination in HTML, theme overrides, related listings, structured offers, RSS and calendars. One date opened early, another stopped selling after postponement, and moving a performance preserved ticket timing. Fourteen dates entered a gap. All 26 eligible dates reached general sale and none retained contacts at close. |
| FEED-15 | Reused regular, all-show, stable and filtered subscriptions. UIDs stayed unique and stable. Changed events advanced one revision and controls remained unchanged. Compared fresh bodies and conditional requests plus 660 individual downloads per site. |
| UPD-13 | Single-site and network upgrades on 7.0.9 / PHP 8.6 and 7.1.5 / PHP 8.3 retained public contacts, a draft, a scheduled group, 26 published rows, 78 distinct calendar IDs and theme overrides. Each site passed before rejection, after rejection and after retry. The two pending reviews each created a separate draft. |
| REL-15 | All 55 offline tests passed. A single clean rerun passed the full 131-job inventory. The two builds matched. Rechecked ZIP integrity, every one of 159 files, both SHA-256 values and report validation. |

[Results](36-RESULTS.json) · [Manifest](36-MANIFEST.json) · [Validation and first-run failure](36-VALIDATION.md) · [Review](36-REVIEW.md) · [Privacy](36-SECURITY.md) · [Browser review](36-UI-REVIEW.md) · [Audit handoff](36-HANDOFF.md)

Qualification used synthetic contacts and requests at the WordPress origin. External caches, live checkout and independent calendar applications were not tested. No GitHub publication or approval occurred.
