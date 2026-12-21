---
status: complete
phase: 08-archive-selection-and-calendar-semantics
source: [08-VERIFICATION.md]
started: 2026-10-14T13:30:56Z
updated: 2026-12-21T09:52:00Z
---

## Current Test

[testing complete]

## Tests

### 1. Calendar-client cancellation presentation

expected: An existing subscriber sees the cancellation and retains the title, schedule, venue and show-page URL.
result: pass

On December 21, 2026, Codex observed **Apple Calendar 16.0 on macOS** through its native German-language interface. The disposable WordPress 7.1.5 / PHP 8.3.38 site served the working tree with GigPress version 2.4.3. Calendar subscribed to the loopback all-dates feed using **On My Mac** with alerts disabled.

| Property | Before cancellation | After refreshing the same subscription |
| --- | --- | --- |
| Week view | GigPress Phase 08 at Test Hall | ABGESAGT: GigPress Phase 08 at Test Hall |
| Title in event details | GigPress Phase 08 at Test Hall | GigPress Phase 08 at Test Hall |
| Schedule | May 7, 2032 at 21:30 local (19:30 UTC) | Same date and time |
| Venue | Test Hall, Vienna, AT | Same venue |
| Show page | `/?p=4` on the test site (HTTP 200) | Same full URL in Calendar’s link field |
| Feed status and sequence | `CONFIRMED`, 0 | `CANCELLED`, 1 |

The accessibility description changed to “Abgebrochen” and the event in week view gained the “ABGESAGT” prefix. The search result kept the plain title. Both HTTP responses contained one event with UID `show-27@127.0.0.1` and identical summary, start, location and URL. Only the status, sequence and revision timestamps changed. Other clients can differ in refresh timing and history display.

### Repeat the check

1. Start a [disposable WordPress site](../../../../tests/compat/ADMIN-BROWSER.md). Add a future show with a distinctive artist, venue, time and published related post. Leave the show active.
2. In **GigPress → Settings → Feeds**, copy the all-dates URL ending in `/?feed=gigpress-ical-all`. Use the current fixture’s host and port.
3. In Calendar choose **File → New Calendar Subscription**. Subscribe on this Mac, ignore alerts and open the event. Record its details and the feed UID and sequence.
4. Cancel the show on the test site. Refresh the existing subscription, reopen the event and compare the cancellation indicator and details. Record the client version and outcome.
5. Unsubscribe from the temporary calendar and stop the owned fixture. Both cleanup steps succeeded for this run, including removal of its containers and volumes.

## Summary

total: 1
passed: 1
issues: 0
pending: 0
skipped: 0
blocked: 0

## Gaps

None.
