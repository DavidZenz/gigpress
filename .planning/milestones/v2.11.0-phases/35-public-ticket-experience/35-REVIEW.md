---
phase: 35-public-ticket-experience
reviewed: "2026-12-31"
depth: standard
files_reviewed: 20
files_reviewed_list:
  - README.md
  - admin/csv-export.php
  - admin/import-export.php
  - css/gigpress.css
  - docs/public-template-adoption.md
  - gigpress.php
  - lib/calendar-state.php
  - lib/sale.php
  - output/feed.php
  - output/gigpress_shows.php
  - scripts/gigpress.js
  - templates/related.php
  - templates/shows-list.php
  - templates/sidebar-list.php
  - tests/compat/fixtures/announcements.php
  - tests/compat/fixtures/public-tickets.php
  - tests/compat/public-feeds.php
  - tests/compat/public-tickets.cjs
  - tools/release/matrix.py
  - tools/release/test_release.py
status: clean
findings:
  critical: 0
  warning: 0
  info: 0
  total: 0
---

# Phase 35 implementation review

The public row filter precedes all bundled template loops, and the prepared plain fields feed JSON-LD, RSS and calendars. Restricted and expired contacts disappear before render. Untimed CSV transfers still use stored fields. The preview count uses the same joins and publication filters as the download and counts each affected show once.

The browser checks the page at the next relevant transition. One request covers concurrent transitions. The old action disappears before the request completes. The update copies text and HTTP(S) ticket anchors and checks server time before displaying them. Only GigPress event script data is updated. Failed requests leave a manual refresh link. The URL and phone remain subject to the server decision.

## Resolved during review

- Earlier rescheduling checks identified an extra calendar revision for an untimed show whose status changed to sold out. Only scheduled sales now add the sold-out description. Existing calendar revision checks were retained.
- Nine cells shared an outdated cancellation expectation. The calendar fixture now downloads the active date first and checks its complete box-office details. It compares the exact cancelled description without the phone while preserving the original UID, location and venue phone.
- Site-time shows use a historical 11:00 UTC rollover. The initial browser timer used local midnight. The corrected expiry matches the inclusive last performance day for site-time and named-zone rows. Installed assertions cover the second before expiry and expiry itself, including Vienna after the autumn clock change.
- Playwright's simulated clock omitted the navigation entry used by WordPress interactivity. The fixture supplies the missing navigation timing field only on the synthetic clock page. The production plugin does not override the clock.
- The release report validator now rejects missing public ticket evidence with the existing installed visitor diagnostic prefix.

The new display does not control provider access or third-party caches. See [verification](35-VERIFICATION.md).
