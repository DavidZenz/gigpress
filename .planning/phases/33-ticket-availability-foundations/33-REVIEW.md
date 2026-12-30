---
phase: 33-ticket-availability-foundations
reviewed: "2026-12-30"
depth: standard
files_reviewed: 41
files_reviewed_list:
  - README.md
  - admin/announcement-screen.php
  - admin/bulk-publish.php
  - admin/csv-export.php
  - admin/db.php
  - admin/entry-publication.php
  - admin/handlers.php
  - admin/import-export.php
  - admin/new.php
  - admin/reschedule-dates.php
  - admin/reschedule-screen.php
  - admin/sale-fields.php
  - admin/sale-time.php
  - admin/timezones.php
  - css/gigpress-admin.css
  - gigpress.php
  - lib/publication.php
  - lib/sale.php
  - output/feed.php
  - output/gigpress_related.php
  - output/gigpress_shows.php
  - output/gigpress_sidebar.php
  - scripts/gigpress-admin.js
  - tests/compat/announcements.cjs
  - tests/compat/fixtures/announcements.php
  - tests/compat/fixtures/sales.php
  - tests/compat/fixtures/upgrade-preservation/1.0.php
  - tests/compat/fixtures/upgrade-preservation/1.1.php
  - tests/compat/fixtures/upgrade-preservation/1.2.php
  - tests/compat/fixtures/upgrade-preservation/1.3.php
  - tests/compat/fixtures/upgrade-preservation/1.4.php
  - tests/compat/fixtures/upgrade-preservation/1.5.php
  - tests/compat/fixtures/upgrade-preservation/1.6.php
  - tests/compat/hardening-uninstall.php
  - tests/compat/probe.php
  - tests/compat/public-migrated.php
  - tests/compat/sales.cjs
  - tests/compat/updates/site.php
  - tests/compat/upgrade-preservation-migrations.php
  - tools/release/matrix.py
  - tools/release/test_release.py
status: clean
findings:
  critical: 0
  warning: 0
  info: 0
  total: 0
---

# Phase 33 implementation review

## Read and write boundaries

Reviewed the changes from the start of Phase 33, including the upgrade fixtures, installed test harness and release evidence validator. The migration verifies the column type, nullability and default. An empty value follows the existing path. Existing publication reviews normalize the new empty field. A nonempty window participates in the saved row comparison.

Checked the four clocks separately. A performance owns its date and timezone. An announcement owns the publication decision. The sale stores its timezone and resolved endpoints. Every public request compares with a single request time. The editor validates each occurrence before preparing related records. Date moves and announcement changes update their own fields. Review screens show conflicts with a saved sale.

Checked template, calendar and export paths. Public raw rows lose the URL and phone before template includes. Prepared plain values feed JSON-LD and calendars. Export selection strips both fields before encoding. A manual destination in notes, a separate external URL or custom theme code that queries the database directly remains outside this rule.

## Corrections during review

- A marker on the copy form alone could disappear. The form ticket now distinguishes a timed copy. Omitting its choice fails the existing stale-form check.
- A damaged stored schedule could look empty during editing. It now requires an explicit replacement time. The public reader withholds both contacts.
- A start-only fixture serialized its keys in a different order. The decoder now accepts the exact three distinct fields in any order. Both one-sided cases run against the installed package.
- Updated the time guidance after the editor regression test flagged an unrelated fragment link and ambiguous wording. The focused editor case and full administration checks passed.

## Result

No outstanding findings in the reviewed scope. See [security](33-SECURITY.md), [interface review](33-UI-REVIEW.md) and [validation](33-VALIDATION.md).
