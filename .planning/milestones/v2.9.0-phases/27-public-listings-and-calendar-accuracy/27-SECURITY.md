---
phase: "27"
slug: public-listings-and-calendar-accuracy
status: verified
threats_open: 0
register_authored_at_plan_time: true
asvs_level: 1
created: "2026-12-27"
---

# Phase 27 control verification

The level 1 review checks the five planned controls against the implementation and owned, synthetic test sites. High severity findings block completion. The [validation map](27-VALIDATION.md) records the related tests.

## Trust boundaries

- Visitors choose public filters. Server-side code determines the scopes, SQL identifiers, order and day. The saved show supplies the timezone. No device location or browser timezone is requested.
- The [event helper](../../../../lib/event-time.php) resolves the saved choice independently of the venue. The public renderer distinguishes display fragments from the data passed to calendars, structured output and feeds.
- Public subscriptions retain the established event IDs. The historical upcoming UID can contain the administrator email. The UUID route remains opt-in. The [migration guide](../../../../docs/calendar-identity-migration.md) documents this distinction.
- Only a private, matching local fixture can publish the synthetic browser schedule. Installed files, test credentials, examples containing saved identifiers and raw browser profiles stay outside the committed test report.

## Threat register

| Threat ID | Category | Component | Severity | Disposition | Mitigation | Status |
| --- | --- | --- | --- | --- | --- | --- |
| [T-27-01](27-01-PLAN.md) | Tampering | Membership | High | Mitigate | [Public day](../../../../lib/public-day.php) permits the two query aliases. Names come from PHP’s timezone list and the empty site choice. Identifiers, names and dates use database placeholders. [Entity selection](../../../../lib/calendar-selection.php) and [visitor filters](../../../../lib/visitor-filters.php) retain constrained choices. The history test includes excluded and deleted neighbors. | Closed |
| [T-27-02](27-02-PLAN.md) | Tampering | Public text | High | Mitigate | [Preparation](../../../../gigpress.php) escapes the translated label before adding it to the HTML clock. The old clock remains available. [Preview data](../../../../lib/listing-preview.php) stays plain text. The installed browser checks and existing theme override tests cover both output paths. | Closed |
| [T-27-03](27-03-PLAN.md) | Tampering | Feeds and actions | High | Mitigate | [Google and download actions](../../../../gigpress.php) use encoded values and numeric show IDs. [RSS](../../../../output/feed.php) retains XML and CDATA escaping. [Structured data](../../../../output/gigpress_shows.php) uses JSON encoding with the HTML delimiters escaped. The [HTTP tests](../../../../tests/compat/public-calendar-times.php) confirm the destinations and absence of cancelled purchase offers. | Closed |
| [T-27-04](27-04-PLAN.md) | Tampering | Subscription identity | High | Mitigate | [Saved state](../../../../lib/calendar-state.php) compares the emitted event fields. The guarded write advances one revision per changed payload. [HTTP refreshes](../../../../tests/compat/public-zone-revisions.php) and the existing [identity tests](../../../../tests/compat/hardening-calendar-identities.php) cover unchanged bodies, separate IDs, lock contention, storage failure, retry and recovery. | Closed |
| [T-27-05](27-05-PLAN.md) | Tampering | Acceptance evidence | High | Mitigate | The [runner](../../../../tests/compat/run.sh) validates local session ownership and Docker labels before invoking the fixture. The [release validator](../../../../tools/release/matrix.py) requires all named checks on the expected source and both installed browser runs against matching digests. [Negative tests](../../../../tools/release/test_release.py) reject missing, duplicate and invalid evidence. The [saved report](27-RESULTS.json) was screened for local paths and credentials. | Closed |

## Accepted risks

None for these controls. The review does not certify external calendar products, custom owner markup or infrastructure outside the test sites.

## Security audit trail

| Audit date | Total | Closed | Open |
| --- | ---: | ---: | ---: |
| 2026-12-27 | 5 | 5 | 0 |
