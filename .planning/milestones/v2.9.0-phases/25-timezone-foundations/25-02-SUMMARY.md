---
phase: 25-timezone-foundations
plan: "02"
subsystem: storage
tags: [wordpress, shows, timezones]
provides: ["Upgrade venue and show storage without changing legacy dates"]
key-files:
  modified: [gigpress.php, admin/db.php, tests/compat/upgrade-preservation-migrations.php, tests/compat/probe.php, tests/compat/public-migrated.php, tests/compat/fixtures/upgrade-preservation, tests/compat/hardening-uninstall.php, admin/bulk-fields.php, admin/schedule-dates.php, tests/compat/administration-list.php, tests/compat/timezones.php]
requirements-completed: []
completed: 2026-12-27
---

# Phase 25 plan 02 · Upgrade venue and show storage without changing legacy dates

[Database bootstrap](../../../../admin/db.php) now upgrades the two existing tables to schema 1.7 with an empty default for site time. A 1.6 installation receives only the two new columns and the version update. The coordinator verifies the fields, recovers known prior upgrade and cleanup journals, protects conflicting data, and supports a first install interrupted after schema creation.

The initial 1.6 case failed against the original schema at `f5c90b8`. After `b37bb50` and the recovery checks in `a6236c8`, both complete 11-case upgrade-preservation runs passed on WordPress 7.0.9 / PHP 8.3 and 7.1.5 / PHP 8.6. A separate interrupted-cleanup check passed on 7.0.9 / PHP 8.3. All 308 list-bulk checks passed on 7.1.5 / PHP 8.3. Actual published ZIP migration remains part of plan 04.

## Deviations from plan

Review records contained fingerprints of full rows. Excluding only newly added empty timezone fields keeps pre-upgrade bulk, Undo and scheduling records comparable. A real named change still invalidates approval. Covered by four additional [regressions](../../../../tests/compat/timezones.php).

## Self-Check: PASSED
