# Phase 21 · Advanced Show Management

December 26, 2026 · Discussion open · [Requirements](../../v2.8.0-REQUIREMENTS.md#advanced-show-management) · [Roadmap](../../v2.8.0-ROADMAP.md#phase-21-advanced-show-management)

## Published starting point

[GigPress 2.7.1](https://github.com/DavidZenz/gigpress/releases/tag/2.7.1) shipped at `da34881f2f42c1d503c91f4549eb507ebe6cc37e` after the [release run](https://github.com/DavidZenz/gigpress/actions/runs/51926487822) passed 129 jobs. The downloaded public assets matched the review bundle byte for byte. The package verifier compared all 124 files with this checkout. Only planning documents changed since the release.

| File | Bytes | SHA-256 |
| --- | ---: | --- |
| gigpress-2.7.1.zip | 575863 | `54b051e2264670e4765aa0d05ca6b9aad40a23eea7e7eb03fb36b023690a2eec` |
| gigpress-2.7.1.manifest.json | 12591 | `a293ea2f4f78de8a1cea24a6a9178c1dda23ee208306f7b330f801f25e25236c` |

The review bundle digest was `678de4b62946b70379ae674a6ec54de94662d287d00f34107a542b7b071d8727`. Release metadata and all 32 offline release tests passed. A second run pointed `release.CONFIG` at a temporary 2.7.1 pin and passed all 32 tests again. The [checked-in baseline](../../../../tools/release/baseline.json) remains at 2.7.0. Advance it to the verified pair for upgrade testing during implementation. No version bump or 2.8.0 qualification took place.

## Reproduced on two disposable sites

The [fixture runner](../../../../tests/compat/run.sh) started separate loopback sites with WordPress 7.0.9 and 7.1.5, PHP 8.3.38 and the 2.7.1 checkout mounted read-only. The [entry fixture](https://github.com/DavidZenz/gigpress/blob/da34881f2f42c1d503c91f4549eb507ebe6cc37e/tests/compat/browser-bootstrap.php#L520) created 26 synthetic shows. In a transaction as the fixture administrator, assign the first show to the second artist and mark it sold out. Assign the second show to the third artist and cancel it. Make the third span yesterday through tomorrow relative to `GIGPRESS_NOW`, move the fourth to Trash and put the fifth in the past. Leave the other 21 tied on May 6, 2032.

Both sites returned the same results from [list state and query](https://github.com/DavidZenz/gigpress/blob/da34881f2f42c1d503c91f4549eb507ebe6cc37e/admin/handlers.php#L394) and the [rendered Shows screen](../../../../admin/shows.php). The plugin's reference day was December 25, 2026.

| Case | Observed on 2.7.1 | Check for Phase 21 |
| --- | --- | --- |
| Original artist, All scope | 23 visible shows | Keep valid single-ID links. |
| First two artists as a comma-separated pair or as an array | Both inputs flagged `artist_id` as invalid. The fallback returned 25 visible shows, including the third artist. The page displayed a warning. | Those artists own 24 visible shows. Exclude the unrelated show and reject malformed groups without widening. |
| Unavailable numeric artist | Zero matches | Distinguish a missing choice from a valid empty result. |
| Upcoming and Past | 24 upcoming including the ongoing show, one past | Keep expiry-based scopes. Exercise date range edges separately. |
| Ten shows per page, ascending | 10, 10 and 5 distinct IDs in order. Page 999 clamped to 3. Page two rendered ten row checkboxes. | Preserve stable ordering and distinguish page selection from the full set. |
| Direct link to the past show with conflicting filters | One exact show | Preserve the direct link and reset path. |
| Single-row Trash with two other checkboxes supplied | Only the row button's ID was targeted | Protect the separation between row commands and multi-show actions. |

The existing [administration list tests](../../../../tests/compat/administration-list.php) ran through their PHP case functions on each site. All 266 navigation, 32 single-show and 173 bulk assertions passed per site. Both probes rolled back and compared all 26 original show rows after rollback. The runner verified removal of each site's services and volumes. These were server-side checks. Browser, accessibility, archive-scale and full matrix coverage for the new features are still ahead.

## Four decisions for discussion

These are recommendations. None is locked yet.

| Area | Recommended behavior | Why |
| --- | --- | --- |
| Search | Search literal text in artist, venue, city and tour names. Support an exact show number such as `#123`. Keep notes out of the default search. | A match is visible in the list. A number can identify a particular performance without confusing it with unrelated text. |
| Dates and status | Accept either date bound or both. Include a multi-day show if it overlaps the inclusive range. Combine with All, Upcoming or Past and any selected active, sold-out or cancelled statuses. Leave Trash separate. | A festival that began before the range can still be running. Preserve existing scope and direct-link behavior. |
| Multiple choices | Reuse the [Listing Builder](https://github.com/DavidZenz/gigpress/blob/da34881f2f42c1d503c91f4549eb507ebe6cc37e/admin/listing-builder.php#L60) pattern. Allow up to 25 choices per group, match any within a group and require every populated group. Keep missing choices visible for correction. | This follows the [existing selection rules](https://github.com/DavidZenz/gigpress/blob/da34881f2f42c1d503c91f4549eb507ebe6cc37e/lib/calendar-selection.php#L8) without silently returning the full archive. |
| Cross-page selection | Keep explicit checks across paging, page-size changes and sorting. “Select this page” affects only visible rows. Show a count, review and clear controls. Warn before a new filter or scope clears selected rows and allow cancellation. | Hidden rows should never surprise an administrator during bulk editing. Keyboard users and users without JavaScript need the same control. |

## Findings for subsequent phases

A separate transaction on each site inspected the [calendar payload and revision](https://github.com/DavidZenz/gigpress/blob/da34881f2f42c1d503c91f4549eb507ebe6cc37e/lib/calendar-state.php#L20) for one active show. Marking it sold out kept `CONFIRMED` and sequence 0. Cancellation produced `CANCELLED` and sequence 1. Moving the cancelled show forward one week produced sequence 2. A second read stayed at 2. All three stored UIDs stayed unchanged. Phase 24 must still check the actual subscription responses and a client refresh.

With the site timezone set to Europe/Vienna for the probe, [event-time validation](../../../../lib/event-time.php) rejected March 31, 2030 at 02:30. An untimed event ending March 31 exported April 1 as its exclusive end. From March 24 and October 20 at 19:30, adding seven calendar days kept 19:30. Adding 168 elapsed hours instead produced 20:30 and 18:30 respectively.

Use [the integration notes](../../v2.8.0-research/ARCHITECTURE.md) and [acceptance risks](../../v2.8.0-research/PITFALLS.md) for handoff. Phase 21 supplies the exact selection. Phase 22 owns bulk writes and Undo, Phase 23 creates independent dates and Phase 24 moves them and verifies upgrades.
