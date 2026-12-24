---
phase: 16-advanced-calendar-subscriptions
reviewed: "2026-12-24"
depth: standard
files_reviewed: 21
files_reviewed_list:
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
status: clean
findings:
  critical: 0
  warning: 0
  info: 0
  total: 0
---

# Phase 16 implementation review

Reviewed the changes from 8b7af0f through d2f56d8 against the [decisions](16-CONTEXT.md) and [handoff](16-HANDOFF.md).

## Resolved during implementation

- The Phase 15 conflict test looked for field names in prose. Commit 6c877d8 checks the separate names, stored and incoming values, reason and next action. All eight local reproductions of the failed push checks passed.
- A three-row sample was ambiguous when synthetic shows shared a date and venue. The builder includes the show ID, time when provided and cancellation text.
- The first integrated attempt stopped after the Upcoming failure test missed the reformatted join. Commit d2f56d8 keeps the existing query marker so the fixture still induces the original database error. The unchanged assertion verified HTTP 503 with no partial calendar.
- The same commit handles site-specific presets on deliberate data removal, including recovery before the normal builder loads. Default retention and isolation have regression checks.
- A native browser check needed to reset an existing selection explicitly after deleting a preset. Opening the same URL with a fragment retained the form state. The browser now uses the actual Reset filters link.
- Docker stopped responding during the first run at d2f56d8. One CSV round trip timed out during the interruption. After restarting OrbStack, a fresh four-worker run passed all 125 jobs at that same revision. The WordPress 7.1.5 and PHP 8.4 round trip completed in 18.3 seconds.

## Review outcome

Each shareable filter is a sorted numeric list. Selection predicates are reused in both stages of the history query and in counts. Selected entity names are looked up independently of show count, with at most one lookup per category. Preset writes use a distinct form, stored values are read back, and delayed preview responses cannot restore a previous copy target. Existing shortcodes and routes retain their defaults.

The [rehearsal](16-RESULTS.json) is bound to the code commit. The next publication still requires a versioned release commit, GitHub validation and approval.
