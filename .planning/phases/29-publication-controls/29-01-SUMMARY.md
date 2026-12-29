---
phase: 29-publication-controls
plan: "01"
subsystem: publication
tags: [wordpress, shows, publication]
provides: ["Protect upgraded records and default new rows to private"]
key-files:
  modified: [admin/db.php, gigpress.php, lib/publication.php, tests/compat/fixtures/upgrade-preservation/1.0.php, tests/compat/fixtures/upgrade-preservation/1.1.php, tests/compat/fixtures/upgrade-preservation/1.2.php, tests/compat/fixtures/upgrade-preservation/1.3.php, tests/compat/fixtures/upgrade-preservation/1.4.php, tests/compat/fixtures/upgrade-preservation/1.5.php, tests/compat/fixtures/upgrade-preservation/1.6.php, tests/compat/public-migrated.php, tests/compat/hardening-uninstall.php, tests/compat/probe.php, tests/compat/upgrade-preservation-migrations.php, admin/bulk-fields.php, admin/schedule-dates.php, tests/compat/updates/site.php]
requirements-completed: []
completed: 2026-12-29
---

# Phase 29 plan 01 · Protect upgraded records and default new rows to private

Schema 1.8 distinguishes publication, performance status and the origin of new directory records. An additive upgrade assigns the old rows their existing public behavior, then sets the column default to draft. It never mass-publishes rows on a retry. The review functions omit only the exact legacy-equivalent values when comparing snapshots.

Implementation commits — `7f1eb9f`, `4ff5e0f`.

## Verification

On the previous implementation, the extended upgrade check failed on version, schema and publication. After the change, the complete upgrade-preservation scenario passed on WordPress 7.1.5 with PHP 8.3.38. The new cases reconstruct 1.7 data with a named clock, sold-out and deleted records, pause four times and check recovery. Native ZIP transitions follow in plan 06.

## Deviations from plan

Added a private-origin flag to each reference table to preserve independently public names even when they have no shows.

## Self-Check: PASSED
