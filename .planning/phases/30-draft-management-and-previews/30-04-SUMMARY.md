---
phase: 30-draft-management-and-previews
plan: "04"
subsystem: draft management
tags: [wordpress, shows, publication]
provides: ["Bind native and mapped CSV draft intent"]
key-files:
  modified: [admin/csv-custom-view.php, admin/csv-custom.php, admin/csv-preview.php, admin/csv-selection.php, admin/csv.php, admin/import-export.php, css/gigpress-admin.css, tests/compat/hardening-import-preview.php, tests/compat/csv-import.php, tests/compat/csv-timezones.php, tests/compat/csv-migrated.php, tests/compat/csv-export.php, tests/compat/browser-bootstrap.php, tests/compat/custom-csv.cjs, tests/compat/selection-csv.cjs, tests/compat/release-csv.cjs, tests/compat/international-tours.cjs, tests/compat/updates/transfer.cjs, tests/compat/publication.cjs]
requirements-completed: [CSV-15]
completed: 2026-12-29
---

# Phase 30 plan 04 · Bind native and mapped CSV draft intent

A manager can import drafts from either CSV format. A publisher can choose immediate publication for a specific upload. The stored review carries this choice through column mapping, profile use, paging and omitted rows. Confirmation consumes the review and checks current rights again for each insertion. New artists, venues and tours stay private until a public booking exists. Import results state what happened. Existing duplicates keep their visibility.

Implementation commits — `750624c`, `4d44d56`.

## Verification

The initial import preview failed seven new checks. WordPress 7.1.5 with PHP 8.3.38 then passed the full hardening, CSV and full workflow scenarios, including lost rights, missing intent, page changes, retry after a failed show write and reuse of a public mapping for a draft. Chromium ran both script modes. A contributor uploaded 27 rows, omitted one, corrected one with a mapped CSV and ignored an existing row. Both users selected across pages. The visitor saw no event until the publisher released two dates. The other 24 remained drafts. The 320 and 1280 pixel controls passed scoped accessibility and overflow checks.

## Deviations from plan

Some existing fixtures assumed public imports. Tests that verify public downloads now explicitly choose publication. Pending reviews without a stored mode and older direct uploads default to private drafts.

## Self-Check: PASSED
