# Phase 32 implementation patterns

| Work | Existing pattern | Extension |
| --- | --- | --- |
| Organizer | [Private review](../../../../tests/compat/publication.cjs) and [Shows](../../../../tests/compat/announcements.cjs) | Log in separately, submit with the keyboard, compare reviewed IDs with independent storage observations. |
| Origin | [Request cutoff](../../../../lib/publication.php), [response validators](../../../../lib/feed-response.php), [public times](../../../../tests/compat/public-timezones.cjs) | A new anonymous page and conditional requests share no publisher cookies. Use fixed local time expectations. |
| Readers | [Calendar parser](../../../../tests/compat/tour-calendars.cjs), [routes](../../../../tests/compat/updates/subscriptions.cjs), [calendar acceptance](../../../../tests/compat/README-calendar-acceptance.md) | Compare each route with itself over time. Preserve profile and server URL while reloading. |
| Updates | [Site snapshot](../../../../tests/compat/updates/site.php) and [saved preferences](../../../../tests/compat/updates/preferences.php) | Compare the original rows after failure, retry and a legacy review. Retain aggregate data only. |
| Rehearsal | [Release validator](../../../../tools/release/matrix.py), [negative tests](../../../../tools/release/test_release.py) and [reader replay](../../../../tests/compat/calendar/verify.py) | Assert the job names, candidate identity, ordered stage receipts and exact types. Fail on missing evidence. |

The browser fixture and its CLI, external reader profiles, WordPress sites and rehearsal artifacts remain outside the distributable plugin. No change to public forms, routes, release permissions or deployment is planned.
