---
phase: 16
slug: advanced-calendar-subscriptions
status: draft
nyquist_compliant: true
wave_0_complete: true
---

# Phase 16 validation strategy

Each task extends the existing disposable test harness alongside the implementation. Stop on any unexpected failure and repeat the affected check after correction. Use the clean revision for the complete run.

| Task | Requirement | Evidence required |
| --- | --- | --- |
| 01-01 | ICAL-07 | Combined HTTP and shortcode selection, canonical IDs, malformed and empty results |
| 01-02 | ICAL-08 | Identical events, cancellations, history ranking across tied pages, legacy feeds |
| 02-01 | FEED-06 | Sample and count parity with independently parsed anonymous responses |
| 02-02 | FEED-07 | Scripted, keyboard and native multi-selection with matching URL, shortcode and fallback |
| 03-01 | FEED-05 | Ownership, explicit actions, reloading settings, edits and deletion with old URL |
| 03-02 | All five | Results from both browser modes, capacity, spreadsheet, upgrade and integrated release checks |
