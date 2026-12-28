---
phase: "26"
slug: international-tour-management
status: verified
threats_open: 0
register_authored_at_plan_time: true
asvs_level: 1
created: "2026-12-27"
---

# Phase 26 control verification

The project uses the level 1 review with a high severity blocking threshold. This check covers the five planned risks in the changed workflows. It uses local code inspection and synthetic data on owned test sites.

## Trust boundaries

- The browser supplies form choices and uploaded records. Only the server resolves a venue default, reads site time and derives the selected rows, clocks and UTC boundaries.
- [Private records](../../../../admin/bulk-store.php) include owner, site, channel, expiry and stage. A command requires the matching nonce and current permission. The [transaction](../../../../admin/bulk-apply.php) reads the review under lock before consuming it and verifies ownership of the database lock before commit.
- [CSV previews](../../../../admin/csv-preview.php) are stored per site and user. Confirmation checks the token, action, expiry, authorization, exact stored record and selection. A correction download omits the original uploaded file.
- The [rehearsal](26-ZIP-ACCEPTANCE.md) uses verified test inputs and local browser sessions. The report contains checks, identities of test assets and counts. Session credentials stay private.

## Threat register

| Threat ID | Category | Component | Severity | Disposition | Mitigation | Status |
| --- | --- | --- | --- | --- | --- | --- |
| [T-26-01](26-01-PLAN.md) | Tampering | Schedule confirmation | High | Mitigate | [Schedule dispatch](../../../../admin/schedule.php) accepts one authorized command. [Resolution](../../../../admin/schedule-dates.php) validates explicit and venue-derived choices and compares the reviewed clock. [Insert](../../../../admin/schedule-save.php) verifies each stored value and rolls a mismatch back to a savepoint. | Closed |
| [T-26-02](26-02-PLAN.md) | Tampering | Bulk edits and Undo | High | Mitigate | [Field validation](../../../../admin/bulk-fields.php) restricts patch keys and resolves each timezone. [Apply](../../../../admin/bulk-apply.php) writes the reviewed value and checks the current row and both clocks on Undo. [Bulk tests](../../../../tests/compat/international-tours.php) check an incomplete pair of controls and a form with neither new field. | Closed |
| [T-26-03](26-03-PLAN.md) | Tampering | Linked moves | High | Mitigate | [Conflict detection](../../../../admin/reschedule-dates.php) checks current rows, both date pairs and slot occupants under lock. [Apply and restore](../../../../admin/reschedule-apply.php) skip dependent rows together, use group savepoints and only write dates. | Closed |
| [T-26-04](26-04-PLAN.md) | Tampering, disclosure | CSV | High | Mitigate | [Parsing](../../../../admin/csv.php) limits file size and rows, checks header shape and named choices, uses parameterized values and leaves duplicates untouched. [Export](../../../../admin/csv-export.php) checks the capability, request nonce and a separate loss acknowledgment bound to the user session, site, filters, count and named count. The spreadsheet test imports cells explicitly as text. | Closed |
| [T-26-05](26-05-PLAN.md) | Integrity, disclosure | Test evidence | High | Mitigate | [Release checks](../../../../tools/release/matrix.py) verify the input hashes and installed revision, require every named assertion, both installed browser runs and the two spreadsheet digests. [Negative tests](../../../../tools/release/test_release.py) reject missing or malformed evidence. The committed [report](26-RESULTS.json) was screened for local paths and credentials. | Closed |

## Accepted risks

None for these five controls. An organizer may knowingly export a 23-column file after acknowledging the warning. The warning describes the filtered counts and does not freeze a database snapshot. Spreadsheet checks cover the documented Calc text-import route. Ordinary double-click behavior in other spreadsheet clients is outside that result.

## Security audit trail

| Audit date | Total | Closed | Open |
| --- | ---: | ---: | ---: |
| 2026-12-27 | 5 | 5 | 0 |
