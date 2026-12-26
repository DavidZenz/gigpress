# Phase 23 research

December 26, 2026 · [Decisions](23-CONTEXT.md) · [Milestone research](../../v2.8.0-research/SUMMARY.md)

## Entry and calendar arithmetic

The [Add screen](../../../../admin/new.php) supports creation of artists, venues, tours and related posts. [Show preparation](../../../../admin/handlers.php) writes those records, while saving a new show updates entry defaults. Select only existing IDs in Multiple dates. Reuse validation and field normalization without invoking that creation path. Check access to any linked post at review and again at confirmation. Keep ordinary Add, Edit, Copy and CSV behavior.

Use the [event helpers](../../../../lib/event-time.php) for calendar dates and local start and end times. Count calendar days, including the first day in the length. Preserve midnight and an unspecified time as different values. Reject invalid calendar dates, a time inside a clock gap and a repeated wall time that cannot identify one instant. Allow correction. Keep input and expansion bounded, including ranges with no valid weekday. The final candidate count cannot exceed 100. Reject an empty result or an excessive result without truncation.

A concrete tour runs on Fridays from March 5 through May 28, 2027, excluding April 2. A local calendar calculation produced 13 Fridays and 12 included dates. At 19:30 in Europe/Vienna the March performances use UTC+1 and the April and May performances use UTC+2. Verify the stored wall times, spans and ordered dates in WordPress.

## Identity and confirmation

The [CSV writer](../../../../admin/csv.php) compares artist, venue, date and time and excludes only deleted rows. Match each proposed row within the batch and against existing shows. Only the first eligible proposal can proceed. Keep a stable identifier for each occurrence, including repeated dates with different overrides. Review must show the exact count and matching show when available. Under the [site lock](../../../../lib/mutation-lock.php), compare fresh destinations, timezone, permissions and matches against the private proposal. A row skipped in preview must never be promoted without a new review.

[Bulk editing](../../../../admin/bulk-apply.php) already checks database readiness and InnoDB, claims a private review inside a transaction, uses savepoints and verifies the result. Share this boundary with a separate record namespace for schedule operations. Require a live connection with the lock on insert. Verify persisted columns and ID. A failed result write must roll back both inserts and the claim. Retry only the original failures. A retry of a partial success must never recreate a saved show even if someone edited it later.

## Validation Architecture

Extend the existing entry-create WordPress case, installed visitor fixture and [release evidence](../../../../tools/release/matrix.py). The case must compare IDs and stored values, verify edit links and private results, simulate a late matching show and a failed insert, and check cleanup. The browser test must run the same installed schedule with and without scripts. No dependency, schema, API or public route change is needed.

## Threat model

| Risk | Control and proof |
| --- | --- |
| A forged, stale or foreign review writes shows | Authorize each command, bind signed POST and single-use storage to owner, site and epoch. Check replay and simultaneous tabs. |
| Invalid dates silently normalize or cause excessive work | Validate inputs, bound expansion and exercise leap, extreme, empty and clock-change cases. |
| Existing or concurrent shows are duplicated | Compare the four CSV keys during review and again under lock. Exercise cancelled, Trash and second performances. |
| An insert succeeds without a usable result | Verify each row, isolate known failures and roll back the transaction on uncertain state. Inject read and write failures. |
| Private schedule content escapes between users or survives cleanup | Separate operation types, escape output, expire access, prune deleted shows and test opt-in uninstall. |
