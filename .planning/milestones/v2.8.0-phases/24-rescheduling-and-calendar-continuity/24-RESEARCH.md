# Rescheduling design notes

December 26, 2026 · [Decisions](24-CONTEXT.md) · [Requirements](../../v2.8.0-REQUIREMENTS.md#rescheduling-and-calendar-continuity)

## Move existing dates

The Shows list verifies the visible page and stores the exact checked IDs under a site lock. A move can share that entry point with bulk editing. Freeze the selected IDs, then take the show and relationship snapshots at review. Keep selection size independent of the creation limit. Do calendar arithmetic on date values in UTC and validate the resulting local boundaries separately. An elapsed interval of 86,400 seconds in local time would shift a show at a clock change. Preserve the existing time column, including midnight, seconds and the unspecified sentinel. Check both ends of a multiple-day event and the supported storage range. Show a reason if the time is missing or repeated.

## Dependent dates

Index the selected sources and proposals by artist, venue, date and time. Connect every proposal to all selected occupants of that exact slot. Duplicate proposals must conflict even when the slot starts empty. Include cancelled and sold-out matches, skip Trash and keep unrelated shows independent. Save the connected groups with the review. A changed source, invalid clock time or newly occupied destination blocks its whole group. Never turn a blocked preview into a silent write. At Undo the original dates are the destinations.

The existing transaction stores the claim and result together, but its savepoint protects one row. Give each move group its own savepoint and verify all writes and restorations. Verify failed rollbacks before continuing. A lost lock or unverifiable report aborts the transaction. Preserve the before and after fingerprints so editing an unrelated field or relationship also prevents an overwrite. Remove personal history and invalidated references during expiry, permanent deletion and opt-in uninstall.

## Public continuity

The legacy regular UID includes the performance start. The calendar state initialization marker covers the initial archive only. Capture identities for newer shows before changing their dates, using the joined data required by the existing payload builder. Keep the existing feed and revision algorithm. A sold-out label belongs on public pages and alone need not change calendar content. A cancelled event stays visible. Check repeated reads by UID and sequence and compare the original links through an isolated HTTP subscription using vdirsyncer and khal.

## Validation Architecture

Run the existing WordPress list-bulk case for form handling, clock boundaries, collisions, replay, later edits, rollback and identity checks. Test the installed ZIP on both visitor sites. Use the independent twelve-show schedule, publish both listing types before modifying the dates, and compare the entire relevant dataset by ID through Undo and the final move. Read the same subscription URLs before and after each change. Exercise both supported update pairs with single-site and network installations, including failed replacement and retry. The current upgrade test covers a pending CSV review, CSV profile and calendar preset. Add a reusable listing preset, real published content and a theme override. Require the new evidence in report validation. Keep the baseline and tracked release files untouched.

## Edge coverage

| Edge | Expected outcome |
| --- | --- |
| Empty selection, zero, sign, fraction, array or excessive offset | Refuse the request without changing shows. A single valid selected show works. |
| A run of adjacent dates ends at a blocked slot | Skip the chain in either direction. A separate chain may succeed. |
| Changed timezone, trashed show or subsequent edit | Require a fresh review or skip Undo. Preserve the later work. |
| Public listing loses a member, or contains accents and punctuation | Check exact IDs, UTF-8 labels and empty behavior through the existing renderer. |
| Feed with different membership, cancelled event or unchanged refresh | Compare each feed with its own baseline. Require unique, stable identities and no extra revisions. |
| Interrupted update or missing evidence | Verify the baseline still works, retry with the intended package and reject incomplete results. |

## Threat model

T-24-01 protects the selected IDs and command boundary. T-24-02 protects dates, private results and calendar state against partial or stale writes. T-24-03 guards published pages, membership and public data. T-24-04 checks the installed package and completeness of the evidence. All changes use existing tables and routes.
