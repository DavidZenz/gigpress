---
phase: 28-calendar-interoperability-and-release-qualification
plan: "02"
subsystem: acceptance
tags: [wordpress, subscription, calendar, qualification]
provides: ["Exercise one international tour from entry through Undo"]
key-files:
  modified: [tests/compat/updates/run.sh, tests/compat/updates/journey.cjs, tests/compat/updates/journey.php, tests/compat/updates/browser.cjs, tests/compat/updates/site.php, tests/compat/updates/tour-data.cjs, tests/compat/updates/transfer.cjs]
requirements-completed: [TOUR-01, UPD-09]
completed: 2026-12-28
---

# Phase 28 plan 02 · Exercise one international tour from entry through Undo

### Work completed

- `4ec3994` schedules twelve performances on the verified 2.8.0 plugin. A real administrator uses Multiple dates and changes individual venues and clocks. The fixture records the show IDs and publishes a filtered block and shortcode.
- `136727a` applies venue defaults, transfers a 24-column CSV and exercises the timezone, rescheduling and cancellation controls with their respective Undo actions. The second single site imports the file after the existing upgrade and preservation checks. It compares all re-exported fields, allowing for the order of same-day ties by local ID.

### Checks

The complete paired run passed on WordPress 7.1.5 with PHP 8.3.38 and Chromium 159.0.8154.113 using the clean rehearsal from `e1faf25`. The source retained all twelve show IDs and every route identity across eleven stages. Each stage checked both public pages and read each of the four calendar URLs twice. The revision counts in order were `0, 0, 0, 9, 0, 1, 1, 3, 3, 1, 1`. The Kathmandu setting keeps the original fixed offset. The destination imported twelve rows and the existing 26 calendar records remained intact. Single-site and network replacement, failure and retry passed.

An independent Python zoneinfo comparison checked all 132 reference records, including the two 23-hour and two 25-hour intervals, midnight, fractional offsets and the untimed span. The first browser trial exposed a collapsed notes section. The fixture now opens it with the keyboard. Both focused and paired reruns passed. The two-line matrix and client results follow in plans 03–05.

## Deviations from plan

The shell runner delegates to the Playwright browser driver, which handles authentication, invokes the tour and imports the CSV on the second site. The initial artifact check assumed a direct call from the shell to the tour module. The plan now checks all three links in that actual call chain.

## Self-Check: PASSED
