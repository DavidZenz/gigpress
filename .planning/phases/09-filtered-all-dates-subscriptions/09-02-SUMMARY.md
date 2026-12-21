---
phase: 09-filtered-all-dates-subscriptions
plan: "02"
subsystem: calendar
tags: [icalendar, subscriptions, shortcode]
requires:
  - phase: 09-01
    provides: Filtered feed and name resolution
provides:
  - Filtered public links in WordPress content
  - Examples and compatibility evidence
affects: [10, 12]
tech-stack:
  added: []
  patterns: [shortcode attributes, canonical ID order]
key-files:
  created: []
  modified: [gigpress.php, tests/compat/public-feeds.php, tests/compat/public-filtered-calendar.php, README.md, readme.txt]
key-decisions:
  - "Omit the link for an invalid or unavailable selection. Preserve the existing label and URL with no filters."
requirements-completed: [ICAL-05, ICAL-06]
duration: 5 min
completed: 2026-12-21
---

# Phase 09 plan 02 — Link placement and acceptance

**Site owners can use the existing all-dates shortcode to publish filtered links with current names or custom text.**

| Task | Commit | Result |
| --- | --- | --- |
| Integrate the shortcode | 570c39a | The canonical ID order is independent of attribute order. Verified the downloaded calendar, custom text, renames, title overrides, empty and single-event results and the unchanged UUID route. |
| Document and validate | adea183 | Added direct links and shortcode examples to both readmes. All 12 compatibility jobs passed. |

The [results](09-RESULTS.json) record 2,632 checks including repeated assertions across runtimes and 28 separate PHP syntax checks. The [code review](09-REVIEW.md) recorded no open findings.

## Deviations

Used the existing HTML parser from the all-dates test through its caller in `tests/compat/public-feeds.php`. The selection logic from plan 01 required no additional edits.

## Self-Check: PASSED

The two commits are present. The settings preview can reuse the normalized IDs, labels, URL builder and selection rules in Phase 10.
