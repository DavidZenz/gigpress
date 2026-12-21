No external API integration: Phase 08 changes local WordPress settings, database selection, and iCalendar serialization only.

| Requirement | Automated coverage | Status | Client and browser observation |
|-------------|-------------------|--------|-------------------|
| CAL-02 | Settings API cap validation; independent membership/ranking tests; keyset boundary checks; eight WordPress/PHP combinations; production-shaped EXPLAIN and timing evidence. | Pass | [Chrome at 1440px and 375px](08-UI-REVIEW.md) confirmed visible validation, focus, wrapping and copy feedback. |
| CAL-03 | Stable host-scoped UID; cancellation status and retained ordinary properties; edit/reversal and legacy isolation tests; eight WordPress/PHP combinations. | Pass | [Apple Calendar 16.0](08-UAT.md) marked the event cancelled after refresh and preserved its title, schedule, venue and link. |

Calendar apps control refresh timing and how far back they display past shows.
