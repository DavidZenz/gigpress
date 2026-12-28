---
phase: 28-calendar-interoperability-and-release-qualification
plan: "01"
subsystem: upgrades
tags: [wordpress, subscription, calendar, qualification]
provides: ["Check all four calendar routes through the installed upgrade"]
key-files:
  modified: [tests/compat/updates/browser.cjs, tests/compat/updates/subscriptions.cjs, tests/compat/updates/site.php]
requirements-completed: [UPD-09]
completed: 2026-12-28
---

# Phase 28 plan 01 · Check all four calendar routes through the installed upgrade

[The route checker](../../../../tests/compat/updates/subscriptions.cjs) introduced in `26815bb` reads 26 events per feed. It checks each original identifier, start, end, status, sequence and revision time. Filtered requests use the all-dates identity, giving 78 distinct UIDs across 104 observations per pass. The original 52 all-dates and stable checks remain.

[The installed update](../../../../tests/compat/updates/browser.cjs) in `6123797` made two reads per route on 2.8.0, after the rejected replacement and after the successful retry to the private 2.9.0 build. WordPress 7.1.5 with PHP 8.3.38 passed all 24 reads on both single and network sites. The existing settings, template and pending review checks passed. A separate negative test rejected missing, duplicated, replaced and re-sequenced records.

The full rehearsal will repeat the same checks on both WordPress lines. No public identifiers enter the compatibility report.

## Deviations from plan

None.

## Self-Check: PASSED
