---
phase: 29-publication-controls
plan: "04"
subsystem: publication
tags: [wordpress, shows, publication]
provides: ["Guard shared changes, Trash and restoration"]
key-files:
  modified: [admin/handlers.php, admin/publication.php, admin/artists.php, admin/venues.php, admin/tours.php, admin/shows.php, admin/permanent-delete.php, gigpress.php, tests/compat/upgrade-preservation-crud.php, tests/compat/hardening-admin.php, tests/compat/publication-changes.php]
requirements-completed: [DRAFT-05]
completed: 2026-12-29
---

# Phase 29 plan 04 · Guard shared changes, Trash and restoration

Protect public directory entries, artist order, tour removal and permanent deletion. Contributor-created names are staged and can still be managed while private. Show reviews identify both publication and performance status. Check permissions against the current row on preview, confirmation and Undo. Keep the existing owner and token checks. An older Undo is valid only for a public row.

Implementation commits — `6c7ad3d`, `836d9c6`.

## Verification

The first run failed 14 shared edit, Trash and restoration checks. All 50 permissions and date checks now pass, including 23 publication checks. Permanent deletion, keyboard ordering, all eight administration cases and upgrade preservation passed. The updated show lifecycle additionally verified mixed public and private restoration with byte-for-byte row comparisons.

## Deviations from plan

A private directory entry attached to a trashed public show remains protected to prevent changes from reaching visitors later via Undo. Permanent deletion, removing a tour and restoring its detached references require publishing access.

## Self-Check: PASSED
