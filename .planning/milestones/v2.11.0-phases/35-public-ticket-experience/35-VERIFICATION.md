---
phase: 35-public-ticket-experience
verified: "2026-12-31T14:42:57Z"
status: passed
score: 4/4 must-haves verified
covered_files:
  - .planning/milestones/v2.11.0-phases/35-public-ticket-experience/35-01-PLAN.md
  - .planning/milestones/v2.11.0-phases/35-public-ticket-experience/35-01-SUMMARY.md
  - .planning/milestones/v2.11.0-phases/35-public-ticket-experience/35-02-PLAN.md
  - .planning/milestones/v2.11.0-phases/35-public-ticket-experience/35-02-SUMMARY.md
  - .planning/milestones/v2.11.0-phases/35-public-ticket-experience/35-03-PLAN.md
  - .planning/milestones/v2.11.0-phases/35-public-ticket-experience/35-03-SUMMARY.md
  - .planning/milestones/v2.11.0-phases/35-public-ticket-experience/35-04-PLAN.md
  - .planning/milestones/v2.11.0-phases/35-public-ticket-experience/35-04-SUMMARY.md
  - .planning/milestones/v2.11.0-phases/35-public-ticket-experience/35-05-PLAN.md
  - .planning/milestones/v2.11.0-phases/35-public-ticket-experience/35-05-SUMMARY.md
  - .planning/milestones/v2.11.0-phases/35-public-ticket-experience/35-06-PLAN.md
  - .planning/milestones/v2.11.0-phases/35-public-ticket-experience/35-06-SUMMARY.md
  - .planning/milestones/v2.11.0-phases/35-public-ticket-experience/35-CONTEXT.md
  - .planning/milestones/v2.11.0-phases/35-public-ticket-experience/35-DISCUSSION-LOG.md
  - .planning/milestones/v2.11.0-phases/35-public-ticket-experience/35-HANDOFF.md
  - .planning/milestones/v2.11.0-phases/35-public-ticket-experience/35-MANIFEST.json
  - .planning/milestones/v2.11.0-phases/35-public-ticket-experience/35-PATTERNS.md
  - .planning/milestones/v2.11.0-phases/35-public-ticket-experience/35-RESEARCH.md
  - .planning/milestones/v2.11.0-phases/35-public-ticket-experience/35-RESULTS.json
  - .planning/milestones/v2.11.0-phases/35-public-ticket-experience/35-REVIEW.md
  - .planning/milestones/v2.11.0-phases/35-public-ticket-experience/35-SECURITY.md
  - .planning/milestones/v2.11.0-phases/35-public-ticket-experience/35-UI-REVIEW.md
  - .planning/milestones/v2.11.0-phases/35-public-ticket-experience/35-UI-SPEC.md
  - .planning/milestones/v2.11.0-phases/35-public-ticket-experience/35-VALIDATION.md
  - .planning/milestones/v2.11.0-phases/35-public-ticket-experience/35-ZIP-ACCEPTANCE.md
  - README.md
  - admin/csv-export.php
  - admin/csv-profiles.php
  - admin/csv.php
  - admin/import-export.php
  - css/gigpress.css
  - docs/public-template-adoption.md
  - gigpress.php
  - lib/calendar-state.php
  - lib/feed-response.php
  - lib/public-day.php
  - lib/sale.php
  - output/feed.php
  - output/gigpress_related.php
  - output/gigpress_shows.php
  - output/gigpress_sidebar.php
  - output/ical.php
  - scripts/gigpress.js
  - templates/related.php
  - templates/shows-list.php
  - templates/sidebar-list.php
  - tests/compat/fixtures/announcements.php
  - tests/compat/fixtures/public-tickets.php
  - tests/compat/public-feeds.php
  - tests/compat/public-tickets.cjs
  - tests/compat/tour-calendars.cjs
  - tools/release/matrix.py
  - tools/release/test_release.py
covered_digest: "v2:sha256:369aee9cca3b65d03c00b0e6d4f3e45ed493867fdb2075a39ba8141247f3f833"
---

# Phase 35 verification · Public Ticket Experience

All four [decisions](35-CONTEXT.md) and the six Phase 35 requirements are implemented. The [development rehearsal](35-ZIP-ACCEPTANCE.md) passed 131/131 jobs at `dce9b14`, including both installed public ticket workflows.

| Criterion | Requirements | Verified outcome |
| --- | --- | --- |
| 1 · Public views | VISIT-04, PUB-13, PUB-14 | Compared a shortcode, the Shows block, sidebar, related shows and override data. Distinct markers showed only the permitted contact through presale, early close, gap, general sale and closing. Sold-out and cancelled controls retained their status without a purchase link. Inspected structured offers independently. |
| 2 · Accessible operation | VISIT-05 | Kept Vienna time visible and revealed New York time by keyboard. Tested 320 and 1280 pixel views, focus across live transitions, status announcements in markup, a failed refresh at closing and navigation with scripts off. |
| 3 · Feeds | FEED-14 | Fresh RSS, regular and filtered subscriptions and single downloads gave new content and validators across effective transitions. Repeating with the current ETag gave 304. Event IDs stayed stable. Verified active and cancelled box-office details and retained existing untimed revision behavior. |
| 4 · Transfer | CSV-17 | Static and dynamic filters identified four affected shows out of five. Each 23-column, 24-column and saved mapping import persisted five new shows. All four restricted rows lacked contacts. The unrestricted row retained its URL and phone. |

See the [machine report](35-RESULTS.json), [manifest](35-MANIFEST.json), [validation](35-VALIDATION.md), [implementation review](35-REVIEW.md), [security](35-SECURITY.md), [interface review](35-UI-REVIEW.md) and [Phase 36 handoff](35-HANDOFF.md).

The browser and provider checks use Chromium and synthetic URLs. Third-party caches, previously downloaded snapshots, live checkout and spoken assistive technology output were outside the rehearsal.

## Phase 36 regression verification · 2026-12-31

Both installed visitor jobs repeated the public ticket, refresh, feed and three CSV transfer paths. The two installed tours verified the unique destination on each date and 1,320 individual downloads across their ticket stages. Reviewed the shared fixture and matrix changes. The existing checks remain required and passed in the [131-job rehearsal](../36-ticket-integrity-and-release-qualification/36-RESULTS.json) at `6df20ca`. The original phase report remains unchanged.
