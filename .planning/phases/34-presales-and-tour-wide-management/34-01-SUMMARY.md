---
phase: 34-presales-and-tour-wide-management
plan: "01"
subsystem: tickets
tags: [wordpress, presales, tours]
provides: ["Presale storage and public eligibility"]
key-files:
  modified: [admin/csv-export.php, admin/db.php, gigpress.php, lib/publication.php, lib/sale.php, tests/compat/fixtures/upgrade-preservation/1.0.php, tests/compat/fixtures/upgrade-preservation/1.1.php, tests/compat/fixtures/upgrade-preservation/1.2.php, tests/compat/fixtures/upgrade-preservation/1.3.php, tests/compat/fixtures/upgrade-preservation/1.4.php, tests/compat/fixtures/upgrade-preservation/1.5.php, tests/compat/fixtures/upgrade-preservation/1.6.php, tests/compat/hardening-uninstall.php, tests/compat/probe.php, tests/compat/public-migrated.php, tests/compat/updates/site.php, tests/compat/upgrade-preservation-migrations.php]
requirements-completed: [SALE-05]
completed: 2026-12-31
---

# Phase 34 plan 01 · Presale storage and public eligibility

Added an empty presale destination to schema 1.11. The upgrade verifies both columns and can resume after either addition. Existing general windows retain their shape. The shared eligibility check distinguishes the time before presale, the active presale, a gap, general admission and the close. It removes the other destination and the general phone during presale. Both legacy CSV layouts omit restricted contacts.

Implementation in `030eeda`. See [validation](34-VALIDATION.md) and [installed results](34-RESULTS.json).
