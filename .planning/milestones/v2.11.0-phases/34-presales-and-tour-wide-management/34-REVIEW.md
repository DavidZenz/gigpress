---
phase: 34-presales-and-tour-wide-management
reviewed: "2026-12-31"
depth: standard
files_reviewed: 42
files_reviewed_list:
  - README.md
  - admin/announcement-change.php
  - admin/announcement-screen.php
  - admin/announcements.php
  - admin/bulk-apply.php
  - admin/bulk-edit.php
  - admin/bulk-fields.php
  - admin/bulk-sales.php
  - admin/bulk-screen.php
  - admin/bulk-store.php
  - admin/csv-export.php
  - admin/db.php
  - admin/entry-publication.php
  - admin/handlers.php
  - admin/import-export.php
  - admin/new.php
  - admin/sale-fields.php
  - admin/sale-time.php
  - admin/timezones.php
  - css/gigpress-admin.css
  - gigpress.php
  - lib/publication.php
  - lib/sale.php
  - scripts/gigpress-admin.js
  - tests/compat/bulk-editing.php
  - tests/compat/fixtures/announcements.php
  - tests/compat/fixtures/presales.php
  - tests/compat/fixtures/upgrade-preservation/1.0.php
  - tests/compat/fixtures/upgrade-preservation/1.1.php
  - tests/compat/fixtures/upgrade-preservation/1.2.php
  - tests/compat/fixtures/upgrade-preservation/1.3.php
  - tests/compat/fixtures/upgrade-preservation/1.4.php
  - tests/compat/fixtures/upgrade-preservation/1.5.php
  - tests/compat/fixtures/upgrade-preservation/1.6.php
  - tests/compat/hardening-uninstall.php
  - tests/compat/presales.cjs
  - tests/compat/probe.php
  - tests/compat/public-migrated.php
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

# Phase 34 implementation review

## Review scope

Reviewed the show form, publication guard, public row filter, transfer query, approval and history paths, stored comparisons, schema checks and test enforcement. The same eligibility function drives presale and general availability. The shared formatter consumes the filtered show before producing both plain and HTML fields. The presale destination has a separate column, so the saved clock contains no URL.

The bulk editor passes only the five new field instructions, the zone and the repeated-hour policy. The server combines these instructions with each show and its venue. Kept endpoints remain fixed UTC instants. The comparison carries a resolved result for that show only. A second calculation must agree before the write or restore. The existing row fingerprint also protects unrelated fields and linked records. A pending announcement keeps its own revision checks.

## Findings resolved during implementation

- A permission check intended for reading private sales also reached the deletion cleanup routine. PHP rejected a value returned from a void function. Scoped the check to the private reader and reran activation, administration and hardening.
- The previous defaults test counted seven Keep options across the entire page. It now verifies the seven original fields and five ticket choices separately.
- A failed-write simulation left a root-owned marker in the disposable container. The owning CLI now clears the marker before the browser retries. The retry has to update exactly one show and its Undo has to restore the previous snapshot.
- The browser runner uses a second authenticated context for private preview isolation and history access. Only the original form session can submit the preview. The same owner can access their saved history.

No unresolved findings in this scope. [Validation](34-VALIDATION.md) records independent checks.
