---
phase: 30-draft-management-and-previews
plan: "03"
subsystem: draft management
tags: [wordpress, shows, publication]
provides: ["Review and publish exact draft IDs once"]
key-files:
  modified: [admin/bulk-publish.php, admin/bulk-apply.php, admin/bulk-edit.php, admin/bulk-store.php, admin/show-selection.php, admin/db.php, tests/compat/administration-list.php, tests/compat/draft-publication.php, admin/bulk-screen.php, admin/shows.php, admin/publish-screen.php, scripts/gigpress-admin.js, tests/compat/publication.cjs]
requirements-completed: [BULK-08]
completed: 2026-12-29
---

# Phase 30 plan 03 · Review and publish exact draft IDs once

Publishers can review selected drafts, with dates, local clocks, zones, artist, venue and performance status. Confirmation consumes a 15-minute review in the same transaction as the verified changes and 24-hour report. Only failed writes can enter a second review. A changed show or shared record must be selected afresh. Results appear in private Publication history with no Undo.

Implementation commits — `5fc20e8`, `bb35eae`.

## Verification

All 28 dedicated publication assertions passed in the bulk administration cell. A failed result write rolled back the review claim and shows. A failed show write left other successes intact and produced one retryable ID. Expiry, owner, permission, duplicate confirmation, overlapping retries, clock changes, removed rows and deletion cleanup passed. Chromium copied two cancelled shows, confirmed the reviewed times, changed one concurrently, published the other, reopened history and checked distinct calendar IDs with JavaScript enabled and disabled. Narrow and desktop inspections and scoped axe checks passed.

## Deviations from plan

A test originally assumed an untimed show and a multi-day show occupied the same page. It now selects by the actual order. The review and history use the existing responsive bulk layout and the site’s InnoDB transaction prerequisite.

## Self-Check: PASSED
