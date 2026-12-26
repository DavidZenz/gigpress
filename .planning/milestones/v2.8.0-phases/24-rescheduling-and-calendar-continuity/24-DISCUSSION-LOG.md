# Phase 24 · Discussion log

December 26, 2026 · [Approved decisions](24-CONTEXT.md)

The user approved all four recommendations together and requested planning and implementation.

## 1. How should an administrator reschedule shows?

Offer **Reschedule selected shows** from the existing cross-page selection. Shift all selected dates earlier or later by a positive whole number of calendar days. Show original and proposed dates side by side. Keep IDs, local times, untimed shows and spans. Support keyboard use with scripts disabled.

## 2. How should conflicts and Undo work?

Keep previews private for 15 minutes and Undo available for 24 hours. Detect exact matches and missing or repeated local times. Move linked groups together or skip the whole group. Allow independent valid moves. Recheck at confirmation and Undo, preserve later edits and report outcomes.

## 3. How should public pages and subscriptions behave?

Keep the original block, shortcode, subscription URLs and calendar identities. Advance revisions only for changed calendar content. Keep cancellations visible and sold-out shows clearly labelled. Refresh the same subscriptions in a real client twice after rescheduling and after Undo.

## 4. What qualifies the integrated build?

Use twelve independent performances. Move three, cancel one other and mark two others sold out. Check six changes and six untouched shows by ID. Test upgrades from verified 2.7.1 on both supported WordPress lines including multisite and failed installation recovery. Rehearse two matching ZIP builds and the full extended compatibility suite. Keep publication separate.
