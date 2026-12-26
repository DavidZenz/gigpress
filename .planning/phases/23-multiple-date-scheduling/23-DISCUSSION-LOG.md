# Phase 23 · Discussion log

December 26, 2026 · [Approved decisions](23-CONTEXT.md)

The user approved all four recommendations together and requested planning and implementation. This record summarizes the discussion for maintainers.

## Entry

How should administrators enter multiple shows?

Offer Multiple dates from Add a show. Enter details once, with individual venue and time overrides. Choose existing artists and venues, an optional active tour and an optional editable post. Preserve Add and Copy.

## Date generation

How should date generation work?

Support individual dates and weekly schedules with selectable weekdays, an inclusive end date and exclusions. Limit each operation to 100 performances. Keep local times, untimed shows and multi-day spans across clock changes.

## Review

How should duplicates be handled?

Show a chronological preview with exact counts and correction. Match artist, venue, date and time as in CSV. Flag repeated proposals and existing shows including cancelled and sold-out performances. Ignore Trash. Recheck at confirmation and skip conflicts without overwriting existing shows.

## Recovery

How should saving and recovery work?

Create independent shows with IDs and edit links. Report saved, skipped and failed dates. Retry only failed dates and prevent duplicate submissions. Keep private reviews for 15 minutes and results for 24 hours as in Phase 22.

## Acceptance

Use the 12-date tour, duplicate and clock-change cases, partial failures and independent editing. The date entry controls and detailed error messages are implementation choices. Rescheduling remains in Phase 24.
