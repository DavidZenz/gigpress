---
status: testing
phase: 08-archive-selection-and-calendar-semantics
source: [08-VERIFICATION.md]
started: 2026-10-14T13:30:56Z
updated: 2026-10-14T13:30:56Z
---

## Current Test

number: 1
name: Calendar-client cancellation presentation
expected: |
  The calendar client marks the event as cancelled while retaining its original title, date and time, venue, and show-page URL. Record the calendar client and version.
awaiting: user response

## Tests

### 1. Calendar-client cancellation presentation

In Calendar on macOS, choose **File → New Calendar Subscription…** and subscribe to:

`http://127.0.0.1:32768/?feed=gigpress-ical-all`

Find **Browser Literal Check at Literal Check Hall**, scheduled for **May 7, 2032 at 19:30 UTC**. Calendar may display the time converted to your local timezone. Open the event and check that the client identifies it as cancelled while retaining the same title, date and time, venue, and link to its show page:

`http://127.0.0.1:32768/?p=8`

Record the calendar client/version and whether all four event details remain intact.

expected: The client marks the event as cancelled and preserves its original title, schedule, venue, and show-page URL.
result: [pending]

## Summary

total: 1
passed: 0
issues: 0
pending: 1
skipped: 0
blocked: 0

## Gaps
