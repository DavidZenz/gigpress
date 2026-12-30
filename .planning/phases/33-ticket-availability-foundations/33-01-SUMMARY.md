---
phase: 33-ticket-availability-foundations
plan: "01"
subsystem: tickets
tags: [wordpress, sales, shows]
provides: ["Add resumable storage and clock rules"]
key-files:
  modified: [admin/db.php, admin/sale-time.php, gigpress.php, lib/sale.php, tests/compat/fixtures/upgrade-preservation/1.0.php, tests/compat/fixtures/upgrade-preservation/1.1.php, tests/compat/fixtures/upgrade-preservation/1.2.php, tests/compat/fixtures/upgrade-preservation/1.3.php, tests/compat/fixtures/upgrade-preservation/1.4.php, tests/compat/fixtures/upgrade-preservation/1.5.php, tests/compat/fixtures/upgrade-preservation/1.6.php, tests/compat/hardening-uninstall.php, tests/compat/probe.php, tests/compat/public-migrated.php, tests/compat/updates/site.php, tests/compat/upgrade-preservation-migrations.php]
requirements-completed: [UPD-12, ZONE-07]
completed: 2026-12-30
---

# Phase 33 plan 01 · Add resumable storage and clock rules

Added one optional value per show for the resolved opening, closing and zone. The upgrade verifies the column before advancing schema 1.9 to 1.10. A retry preserves the existing column and the prior settings. The empty default keeps old shows and outstanding reviews compatible. Validation rejects impossible, reversed and unresolved local times. A later one-sided test exposed an unnecessary dependency on JSON key order. The decoder now checks the exact set of keys.

Implementation in `7e0ed47`. See [validation](33-VALIDATION.md) and [installed results](33-RESULTS.json).
