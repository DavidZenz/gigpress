# Feature Research

GigPress 2.10.0 · Show Drafts and Scheduled Announcements · December 28, 2026

## What an organizer needs

An organizer receives 30 confirmed dates. Some are sold out. A contributor imports the tour, checks the public layout privately and hands the list to a publisher. The publisher schedules a single reveal for Friday morning in Vienna. One performance moves to a different venue before the announcement. The organizer needs to know whether the change affects the announcement and which version visitors will see.

[WordPress publishing controls](https://wordpress.org/documentation/article/page-post-settings-sidebar/) give editors a familiar vocabulary for drafts and scheduled publication. GigPress has an additional concern. It tracks the performance itself, including sold-out dates, cancellations and dates that span midnight. Becoming visible, selling out and being cancelled are three different events.

## Evidence from 2.9.0

Two independent sets of eight installed sites agreed. At the default management threshold a contributor could create an active show. A new related post remained a draft and returned 404 to visitors. The show appeared in the listing, block, sidebar, JSON-LD, RSS and five calendar requests. An author could schedule a related post for the performance date while the cancelled show was already in the calendar. Hiding subscription links left the URLs available.

Even an empty calendar for a valid artist carried the artist's name. A useful test needs a previously unused artist, tour and venue as well as an existing shared artist. Compare what a visitor can learn before a draft is saved and afterwards. Protect names introduced solely for private shows without erasing independently public directory information.

## Feature priorities

| Phase | Essential outcome | What makes it useful in GigPress | Evidence to collect |
| --- | --- | --- | --- |
| 29 · Publication controls | Save privately, edit and publish deliberately. Explain who can publish. Keep existing shows visible as before. | Sold-out and cancelled shows remain distinct. A related post, Trash or Undo cannot accidentally announce a draft. | Compare roles, form errors, saved states and responses before and after the same show is published. |
| 30 · Draft management and previews | Find drafts, review privately, copy safely, import as drafts and publish an explicit selection. | Selection across pages, venue timezones and existing CSV review carry through to publication. | Inspect a local preview as the intended account and again signed out. Compare selected, skipped, changed and failed rows after retry. |
| 31 · Scheduled announcements | Review one instant, postpone it or cancel the pending release without altering a booking. | A whole tour appears together across different timezones. | Compare the instant before, at and after release with no background job. Check that the old deadline no longer applies after a change. |
| 32 · Publication integrity and release qualification | Prove end-to-end privacy, visibility, calendar continuity and upgrade safety. | Visitors keep current links and calendar clients can refresh an existing subscription. | Run a mixed tour through the installed ZIP, both WordPress lines and the existing [release checks](../../docs/releasing.md). |

## Suggested editor behavior for discussion

1. **First save.** Give new shows a safe default and a clearly visible Publish now action for publishers. Editing a live show should say what changes immediately. Existing sites should retain all currently visible dates after the upgrade.
2. **Who can publish.** Keep access to the site's shared workspace behind the existing GigPress setting. Require additional authority for actions that change public output. Let contributors prepare drafts and make the consequence of a permissions change clear.
3. **After publication.** Keep the same public identity for corrections, sold-out dates and cancellations. Explain that Trash removes the listing and cannot recall data already downloaded. Decide whether a live show may return to draft before introducing the control.
4. **Related posts.** Show the publication state of each object. Recommend that saving a draft never publishes or schedules a new post and that publishing the show never changes a pre-existing post. A user who explicitly creates a post with a live show should retain the permitted timing options.

These are recommendations. The Phase 29 discussion settles them. For the later phases, reuse the [Shows list](../../admin/shows.php) and review screens, prefer explicit selections and show the final row count, exclusions and local announcement time in text. Keep keyboard navigation, error recovery and a usable form with scripting disabled.

## Acceptance example

Use Friday, July 2, 2027 at 10:00 in Europe/Vienna. That is 08:00 UTC, 09:00 in London and 04:00 in New York. Use 30 upcoming performances, including concerts advertised at 20:00 in each city, and a separate set of controls that stay private or already public. The announcement clock is common. Each ticket keeps its local date and time. Set the test feed limit high enough to see the whole tour, then lower it to verify ordinary display limits.

Changing the announcement deadline must leave the performances intact. Cancelling an announcement keeps the dates private. Cancelling a public performance informs subscribers of a change to that event. Editing or publishing a separate article remains an editorial decision.

## Boundaries

Keep ticket sales, bookings, reminders, RSVPs, two-way synchronization, automatic duplicate merging and general localization work outside this milestone. Avoid a new approval hierarchy, anonymous preview tokens and changes to existing subscription addresses. A visitor may already have copied a public announcement. The plugin can control what it serves next.
