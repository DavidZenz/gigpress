---
phase: 27-public-listings-and-calendar-accuracy
reviewed: "2026-12-27"
depth: standard
files_reviewed: 35
files_reviewed_list:
  - README.md
  - admin/calendar-builder.php
  - css/gigpress.css
  - docs/calendar-identity-migration.md
  - docs/public-template-adoption.md
  - docs/releasing.md
  - gigpress.php
  - lib/event-time.php
  - lib/listing-preview.php
  - lib/listing-selection.php
  - lib/public-day.php
  - output/feed.php
  - output/gigpress_related.php
  - output/gigpress_shows.php
  - output/gigpress_sidebar.php
  - output/ical.php
  - templates/related.php
  - templates/shows-list.php
  - templates/sidebar-list.php
  - tests/compat/README-public-timezones.md
  - tests/compat/browser-bootstrap.php
  - tests/compat/fixtures/public-clocks.php
  - tests/compat/hardening-calendar-identities.php
  - tests/compat/hardening-time-calendar.php
  - tests/compat/international-tours.cjs
  - tests/compat/public-calendar-times.php
  - tests/compat/public-days.php
  - tests/compat/public-feeds.php
  - tests/compat/public-times.php
  - tests/compat/public-timezones.cjs
  - tests/compat/public-zone-revisions.php
  - tests/compat/run.sh
  - tests/compat/tour-calendars.cjs
  - tools/release/matrix.py
  - tools/release/test_release.py
status: clean
findings:
  critical: 0
  warning: 0
  info: 0
  total: 0
---

# Phase 27 implementation review

Reviewed the 35 changed files outside planning from `60b887e` through `7721422`. The review also traced the unchanged [event state](../../../../lib/calendar-state.php), [calendar filters](../../../../lib/calendar-selection.php), [response handling](../../../../lib/feed-response.php) and [Shows block](../../../../lib/shows-block.php). The codebase map predates these paths. Live queries, templates and the installed build supplied the evidence.

## Findings and resolutions

| Observation | Correction | Evidence |
| --- | --- | --- |
| The old global date could put yesterday’s show ahead of a current one, changing a limit, month count and history cap. | [The day helper](../../../../lib/public-day.php) fixes the instant per request. It computes the local date for explicit names and keeps the original empty choice. The [listing query](../../../../lib/listing-selection.php), sidebar, related view, previews and calendars apply the date before selecting rows. | [Real SQL checks](../../../../tests/compat/public-days.php) include local midnight and 11:00 UTC. [The independent comparison](27-TRANSITIONS.md) covers each supported PHP branch. |
| A cancelled show still offered a Google action on related posts and in RSS. Ticket URLs could survive in RSS or structured offers. | [Prepared values](../../../../gigpress.php) share the eligibility flag and public action. [RSS](../../../../output/feed.php) checks status before offering tickets. [JSON-LD](../../../../output/gigpress_shows.php) omits cancelled and expired offers. | [Labels](../../../../tests/compat/public-times.php), [HTTP output](../../../../tests/compat/public-calendar-times.php) and [keyboard downloads](../../../../tests/compat/public-timezones.cjs) cover the cancelled and active variants. |
| The public clock did not identify the saved zone or an offset change across the final day. | [The labels](../../../../lib/event-time.php) use the already resolved boundaries. Bundled templates display the new fragment and retain the original value for overrides. | The [browser checks](27-UI-REVIEW.md) compare four surfaces across different viewer zones. At 320 px a short end date split mid-number. `4c4ad44` keeps it together and checks both spans at every tested width. |
| Equal dates and local times can cross page boundaries. An edit or Undo must preserve the identity seen on the original URL. | The [all-dates query](../../../../output/ical.php) uses the same scoped history calculation on both sides of the join. The existing four-field cursor and identity store were sufficient. | [Three tied pages and four subscriptions](../../../../tests/compat/public-zone-revisions.php) and [real reviewed writes](../../../../tests/compat/international-tours.cjs) kept the original IDs. New York and London have different instants. London and Dublin in July have the same instant. |
| A literal semicolon followed the shared Google template flag. The packaged guide also had a relative link to a file distributed only in the repository. | `7721422` fixed the query value and `3301073` made the guide self-contained. | Six link comparisons failed before the URL change and passed afterwards. The [build checks](27-ZIP-ACCEPTANCE.md) verified the package inventory and links. |

## Scope

All five changes preserve the stored show, venue and calendar metadata formats. Each feed still uses its own original identity scheme. Existing owner partials keep control of their markup. The [adoption guide](../../../../docs/public-template-adoption.md#show-times-and-calendar-actions) explains how to add the new labels and cancellation handling. The release validators reject a missing or incomplete clock check. No unresolved issue was found within the six [Phase 27 requirements](../../v2.9.0-REQUIREMENTS.md#public-listings-and-calendar-accuracy).
