No external API integration: Phase 08 changes local WordPress settings, database selection, and iCalendar serialization only.

| Requirement | Automated coverage | Status | Human observation |
|-------------|-------------------|--------|-------------------|
| CAL-02 | Settings API cap validation; independent membership/ranking tests; keyset boundary checks; six-cell WordPress/PHP compatibility matrix; production-shaped EXPLAIN and timing evidence. | Pass | None. |
| CAL-03 | Stable host-scoped UID; cancellation status and retained ordinary properties; edit/reversal and legacy isolation tests; six-cell compatibility matrix. | Automated pass | Pending: subscribe a real calendar client and confirm its canceled-event presentation retains title, schedule, venue, and show-page URL. Record client/version. |

Calendar-client refresh behavior and historical display depth remain client-specific observations, not GigPress guarantees.
