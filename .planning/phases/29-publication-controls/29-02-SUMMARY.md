---
phase: 29-publication-controls
plan: "02"
subsystem: publication
tags: [wordpress, shows, publication]
provides: ["Enforce one public selection rule before counting and limiting"]
key-files:
  modified: [lib/publication.php, lib/listing-selection.php, lib/calendar-selection.php, lib/shows-block.php, output/gigpress_shows.php, output/gigpress_sidebar.php, output/gigpress_related.php, admin/listing-builder.php, gigpress.php, output/ical.php, admin/calendar-builder.php, tests/compat/hardening-public.php, tests/compat/publication-output.php, tests/compat/administration-list.php, tests/compat/browser-bootstrap.php, tests/compat/hardening.php, tests/compat/hardening-performance.php, tests/compat/hardening-feeds.php, tests/compat/hardening-permanent-delete.php, tests/compat/multiple-date-scheduling.php, tests/compat/public-layout.php, tests/compat/public-html.php, tests/compat/public-feeds.php, tests/compat/administration-calendar.php, tests/compat/public-days.php, tests/compat/hardening-archive-bench.php]
requirements-completed: [PUB-11]
completed: 2026-12-29
---

# Phase 29 plan 02 · Enforce one public selection rule before counting and limiting

All public readers use the same test for an exactly published, non-trashed show before pagination or grouping. The capped past selection, direct downloads, feeds, totals, samples, listing controls, sidebar and related rows follow it. Suppress links to private WordPress articles. Keep existing unbooked public labels while limiting newly staged names to those attached to a public show.

Implementation commits — `2a0feaa`, `ee2aa23`.

## Verification

On WordPress 7.1.5 / PHP 8.3.38 the first run exposed 16 failed visibility assertions. After correction all 63 public input checks passed, including 22 publication checks. All ten migrated public cases and the separate calendar query evidence passed. These compare public membership, menu, direct IDs, controls, private labels, calendar caps and eligible rows before and after publication.

## Deviations from plan

Added the same label checks to the widget editor and listing builder. A listing may use a second row for details, so the positive count targets the main show row.

## Self-Check: PASSED
