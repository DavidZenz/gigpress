# Show management workflows for GigPress 2.8.0

December 26, 2026 · Research for Phases 21–24

## What an administrator needs to do

An artist has confirmed twelve shows. The organizer wants to find them in a busy archive, move three, cancel one and mark two sold out. They must be able to check the affected dates before a change, correct a mistake and verify the schedule that visitors see.

| Phase | Essential behavior | What makes it useful in GigPress | Complexity and dependency |
| --- | --- | --- | --- |
| 21 · Advanced Show Management | Search by text, combine dates, statuses and multiple artists, tours and venues. Select individual shows across pages. | Keep matches and selected shows visibly separate. Offer review, removal and reset even on a narrow screen. | Medium. The current [list](../../../admin/shows.php) has stable pages but only single choices. |
| 22 · Bulk Editing | Choose fields to change, inspect old and new values and explicitly confirm or cancel. | Keep other fields intact. Identify changed, unchanged, stale and failed shows. Undo only the changes still safe to reverse. | High. Needs the exact IDs from Phase 21 and extends the [Trash review pattern](https://github.com/DavidZenz/gigpress/blob/da34881f2f42c1d503c91f4549eb507ebe6cc37e/admin/handlers.php#L516). |
| 23 · Multiple-date Scheduling | Enter several individual dates or a weekly pattern with a finite end. Exclude dates and inspect the resulting schedule. | Show duplicate dates and existing matches before saving. Give each accepted date its own edit link. | High. Reuse preview and confirmation from Phase 22 and [single-show validation](https://github.com/DavidZenz/gigpress/blob/da34881f2f42c1d503c91f4549eb507ebe6cc37e/admin/handlers.php#L93). |
| 24 · Rescheduling and Calendar Continuity | Move selected shows together, inspect the proposed dates and confirm the move. | Preserve local times, multi-day spans and subscription identities. Check the same content through WordPress, public listings and refreshed calendars. | High. Uses the selection, change review, collision checks and independent rows from the preceding phases. |

## Precedents and choices

- The [WordPress Posts screen](https://wordpress.org/documentation/article/posts-screen/) makes row checkboxes, bulk actions and cancellation familiar. Keep “select this page” literal. A count of 25 matches is never permission to change all 25.
- The [Listing Builder](https://github.com/DavidZenz/gigpress/blob/da34881f2f42c1d503c91f4549eb507ebe6cc37e/admin/listing-builder.php#L60) keeps checked names visible while searching. Its entity groups are a useful precedent for Shows. Keep the four Phase 21 questions open until discussion, including whether changes to filters should retain a selection.
- For bulk edits, distinguish **Keep**, **Set** and **Clear** wherever an empty value is meaningful. A blank ticket link must not erase the existing links by accident. Use the existing ticket price, URL and phone fields as the starting scope. Keep venue required.
- [Google Calendar](https://support.google.com/calendar/answer/37115?hl=en) asks for frequency and an end. [The Events Calendar](https://dev.theeventscalendar.com/knowledgebase/creating-a-recurring-event-2/) distinguishes patterned and individual dates. Use those familiar inputs to generate a finite review. Explain that editing one saved performance leaves the others alone.
- A uniform shift by calendar days is a practical first move operation. A preview should show local dates, times and collisions, including the end of each multi-day show. Decide how to handle conflicts and ambiguous local times in Phase 24.

## End-to-end acceptance exercise

Create twelve distinct dates from one review. Record their IDs and capture a public shortcode, a block and subscriptions before editing. Include unrelated shows on both sides of page boundaries. Select three performances on different pages, move them together, cancel a fourth and mark two others sold out. Verify six changed rows and six untouched rows, with every unrelated show intact. Compare by show ID and calendar UID. A matching total alone can hide a substitution.

Exercise cancellation of a preview, a stale row, a repeat submission and Undo separately so the final schedule can still be checked. Test with keyboard and without scripting wherever an administrator must be able to complete a task.

## Boundaries

Keep the existing single-show editor, CSV reviews and publication routes. Defer infinite recurrence, linked-series editing, ticket checkout, bookings, reminders and two-way calendar synchronization. A calendar refresh test can establish what a client received. It cannot promise when every app will poll.
