---
phase: "14"
slug: flexible-csv-imports
status: verified
threats_open: 0
register_authored_at_plan_time: true
asvs_level: 1
created: "2026-12-23"
---

# Phase 14 · CSV import controls

## Trust boundaries

| Boundary | Data checked |
| --- | --- |
| Uploaded source to mapping | Site and file limits, UTF-8, separators, quoting, row width, column positions, allowed destinations and formats |
| Private review to confirmation | User, current site, capability, nonce, session token, step, time zone, expiration, date acknowledgment and accepted rows |
| Confirmed shows to export | Existing show and venue state, related-post preference, literal fields and native output |

## Threat register

| Threat ID | Category | Component | Severity | Disposition | Implemented control | Status |
| --- | --- | --- | --- | --- | --- | --- |
| T-14-01 | Tampering | Source interpretation | High | Mitigate | The [parser](../../../../admin/csv-mapping.php) retains positions and requires an exact date format. The [parser suite](../../../../tests/compat/csv-mapping.php) verifies widths, literal values, duplicate assignments and date handling. | Closed |
| T-14-02 | Tampering | Review transitions | High | Mitigate | The [private review](../../../../admin/csv-preview.php) checks ownership and consumes the exact review once. [WordPress checks](../../../../tests/compat/hardening-import-preview.php) verified unchanged snapshots before confirmation, ownership, expiry, date acknowledgment, stale remaps and cleanup. | Closed |
| T-14-03 | Tampering | Confirmed records | High | Mitigate | Both paths share the validator and import. The three-site [round trip](../../../../tools/release/spreadsheet.py) compared bytes, and WordPress readback verified opt-in related posts, midnight, a literal backslash and the chosen date. | Closed |

## Audit trail

Verified the three controls identified in the plans on 2026-12-23 using the [targeted checks](14-RESULTS.json) and disposable sites. No exceptions. The date choice applies to the whole upload. The tests use literal text import in Calc. Other spreadsheet applications and direct file opening are outside this check.
