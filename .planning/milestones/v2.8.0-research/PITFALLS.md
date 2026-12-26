# Acceptance risks for GigPress 2.8.0

December 26, 2026 · Use these cases when planning each phase. The proposed behaviors still need implementation and verification.

## 21 · The wrong shows appear or become selected

| Warning sign | Prevention and proof |
| --- | --- |
| A bad artist group returns the entire archive. | On both tested WordPress lines the current list returned 25 visible rows for two artists who owned 24. Check exact IDs for a single choice, multiple choices, duplicate choices, a missing member, a retired tour and an empty intersection. Invalid input should offer correction without broadening the result. |
| The row count and pages disagree. | Test an ongoing show spanning a range, a show ending on the lower bound and one starting on the upper bound. Include a reversed range, a missing bound, the plugin's current date and the local midnight boundary. Check the filtered total separately from global scope counts. |
| Selecting page two erases page one or adds unseen shows. | Use tied dates across three pages, change the sort and page size, uncheck one show and inspect the complete ID set. Repeat with JavaScript disabled. Simulate a stale tab, expired selection, missing end marker and a record changing pages. Never transfer choices between owners or sites. |
| A row command affects checked neighbors. | Mix checked rows with Edit, Copy and a different row's Trash. Re-run [navigation, single and bulk cases](../../../tests/compat/administration-list.php), including last-page clamping, return links, Undo and permanent deletion. |
| Large archives make the list unusable. | Measure page size, queries, time and memory with the [existing archive fixture](../../../tests/compat/hardening-archive-bench.php). Include broad text, literal percent and underscore, long names and large entity lists. Inspect focus, status text and narrow layouts. |

## 22 · Confirmation or Undo overwrites someone else's work

- **Preview side effects.** Compare complete show, artist, tour, venue, post and settings snapshots before and after preview, correction, cancel and expiry. Reject a missing or invalid field action. Keep untouched fields byte-for-byte identical.
- **Stale rows and retries.** Change a selected show, retire a destination or remove the user's permission from another session before confirmation. Try a second submission and an expired preview. Protect the original records and expose per-show outcomes, including a failed write and a no-op.
- **Incorrect restore.** Start with active, sold-out and cancelled shows carrying different ticket values. Change them together, edit one independently and attempt Undo twice. Restore the exact old values where safe, preserve later work and keep [2.7.1 Trash Undo](https://github.com/DavidZenz/gigpress/blob/da34881f2f42c1d503c91f4549eb507ebe6cc37e/admin/handlers.php#L946) independent. Test interrupted history writes, cleanup and another administrator's access.

## 23 · Generated dates multiply or lose their meaning

- **Ambiguous input.** Test an invalid leap day, an end before the first date, a missing end, every date excluded, a repeated explicit date and a range larger than the chosen bound. Show the final count and dates before commit. Bound expansion before allocating all dates.
- **Incorrect duplicates.** Compare the same artist, venue, local start date and time with a second show at another time. Include cancelled and trashed rows, an untimed show, overlapping proposals and a new match arriving during review. Never silently replace an existing performance.
- **Partial creation.** Force a failed insert after earlier successes. Confirm the results identify saved IDs and retryable dates. Check related posts and defaults for accidental repetition. Edit a single generated show and compare every sibling.

## 24 · A move breaks times, references or subscriptions

- **Clock drift.** In Europe/Vienna a 19:30 show shifted from March 24 to March 31, 2030 by 168 hours lands at 20:30. October 20 to 27 lands at 18:30. Calendar-day arithmetic kept 19:30 on both probes. Test missing and repeated local times, fixed offsets, leap days, midnight, the untimed sentinel and a multi-day end crossing a clock change. Use [the existing time cases](../../../tests/compat/hardening-time-calendar.php).
- **Calendar churn.** Record identities and revisions before moving any shows. Refresh the same regular, all-dates, stable and filtered URLs after edits and after Undo. Compare only members eligible for each feed. Check the new date, cancellation, unchanged refresh and absence of duplicate old occurrences. Compare public sold-out text separately from iCalendar status. Exercise [identity preservation](../../../tests/compat/hardening-calendar-identities.php).
- **A passing test against the wrong package.** Verify the published 2.7.1 ZIP and manifest before testing upgrade. Compare the installed rehearsal files with their manifest. Require successful [single-site and network updates](../../../tests/compat/updates/browser.cjs), saved listing and CSV settings, theme overrides, a mixed shortcode and block page and the integrated 12-date exercise. Record the full compatibility results before requesting publication.

## Evidence discipline

Use synthetic users, a private fixture and a repeatable reference date. Compare sets of show IDs, individual stored values and subscribed events. Keep passwords, nonces, private selections and real ticket data out of reports. Record the WordPress and PHP versions, the source commit, the installation path and cleanup. A 2.7.1 observation is baseline evidence only.
