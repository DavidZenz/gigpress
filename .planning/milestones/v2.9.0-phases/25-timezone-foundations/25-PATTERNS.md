# Phase 25 integration patterns

| Concern | Existing source | Application |
| --- | --- | --- |
| Local clock and output | [Event boundaries](../../../../lib/event-time.php), [calendar revision](../../../../lib/calendar-state.php) | Pass a zone into date resolution. Keep the two-argument site-time API, typed outputs and stored UIDs. |
| Clock-change validation | [Scheduling](../../../../admin/schedule-dates.php) | Share the transition rule, including half-hour changes. Keep validation separate from historical reads. |
| Upgrade | [Schema](../../../../admin/db.php), [fixture expectations](../../../../tests/compat/upgrade-preservation-migrations.php) | Model an additive step. Verify actual schema before the marker. Seed historical data from unchanged input versions. |
| Venue and performance | [Venues](../../../../admin/venues.php), [entry](../../../../admin/new.php), [handlers](../../../../admin/handlers.php) | Reuse nonce, authorization and readiness guards, labelled form controls, retained errors and verified writes. Distinguish an omitted choice from an explicit site reset. |
| Browser evidence | [Fixture](../../../../tests/compat/browser-bootstrap.php), [tour checks](../../../../tests/compat/tour-calendars.cjs) | Use loopback sessions, isolated users and the existing browser driver. Check both WordPress lines and narrow layouts. |
