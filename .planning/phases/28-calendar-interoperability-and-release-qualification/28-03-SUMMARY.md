---
phase: 28-calendar-interoperability-and-release-qualification
plan: "03"
subsystem: acceptance
tags: [wordpress, subscription, calendar, qualification]
provides: ["Observe subscriptions from Los Angeles and Auckland"]
key-files:
  modified: [tests/compat/updates/journey.cjs, tests/compat/calendar/clients.cjs, tests/compat/calendar/reader.py, tests/compat/calendar/thunderbird.py, tests/compat/calendar/Dockerfile, tests/compat/updates/browser.cjs]
requirements-completed: [ICAL-02, TOUR-01]
completed: 2026-12-28
---

# Phase 28 plan 03 · Observe subscriptions from Los Angeles and Auckland

### Work completed

- `0055381` refreshes two independent vdirsyncer 0.21.0 profiles with khal 0.14.1 and icalendar 7.3.3. It checks the stored calendar boundaries at second precision and reads the displayed dates, times and status.
- `36cff9c` checks the All Events table in two fresh Thunderbird 153.9.0esr profiles with separate virtual displays. Each real HTTP GET on guest loopback triggers a request to the fixed, anonymous fixture URL. The relay preserves the calendar body. No guest has an external interface, personal account or profile mount.

### Checks

The initial reader experiment exposed two accessibility issues with the event filter and the mini-month table. The test targets the time-range control and the event table's Start header. The relay checks bytes before returning a response. Both readers then passed synthetic refresh, change, cancellation and restoration in both zones.

The installed WordPress 7.1.5 and PHP 8.3.38 tour passed all 88 subscribed reads, covering 1,056 event comparisons. The eleven stages showed 12 initial events, then 0, 0, 9, 0, 1, 1, 3, 3, 1 and 1 changed rows per profile. No unchanged refresh duplicated an event. The Vienna show at 20:00 on July 15 appeared at 11:00 in Los Angeles and 06:00 the following day in Auckland. Only the cancellation stage displayed a cancelled event. Both clients use minute precision in these views. The browser independently checked the original IDs, sequences and UTC seconds. Final two-line evidence is collected from the clean rehearsal in plan 05.

## Deviations from plan

The release suite can run its mandatory server and browser checks without a desktop. The additional client observations use an explicit local environment and a private report directory. A missing client leaves the two-reader acceptance check incomplete.

## Self-Check: PASSED
