---
phase: 31-scheduled-announcements
plan: "01"
subsystem: scheduled announcements
tags: [wordpress, shows, publication]
provides: ["Upgrade show storage and apply the request cutoff"]
key-files:
  modified: [tests/compat/probe.php, tests/compat/fixtures/upgrade-preservation, tests/compat/hardening-uninstall.php, tests/compat/public-migrated.php, tests/compat/updates/site.php, tests/compat/upgrade-preservation-migrations.php, admin/db.php, gigpress.php, lib/publication.php, admin/bulk-publish.php, admin/csv-export.php, admin/entry-publication.php, admin/handlers.php, admin/import-export.php, admin/new.php, admin/show-list.php, admin/shows.php, tests/compat/administration-list.php, tests/compat/announcements.php]
requirements-completed: []
completed: 2026-12-30
---

# Phase 31 plan 01 · Upgrade show storage and apply the request cutoff

Schema 1.9 adds an empty group revision and a zero UTC second to existing rows. The shared visibility rule checks the committed projection before SQL count, limit and paging. The list, CSV summary and editor permissions use the same cutoff.

Implementation commits — `5ff3a08`, `c474d5a`, `660d29c`.

## Verification

The migration checks failed first on the previous schema. All 11 upgrade cases and the hardening suite passed after implementation. The 380 list and bulk assertions passed with all six new boundary checks, as did the public publishing suite on WordPress 7.1.5 and PHP 8.3.

## Deviations from plan

The existing schema manifest in `tests/compat/probe.php` also needed the new field definitions. Baseline codebase maps predate the current plugin. Direct source inspection and installed checks take precedence over those maps. The formal drift check found no ORM schema drift.

## Self-Check: PASSED
