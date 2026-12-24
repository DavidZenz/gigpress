---
phase: "15"
slug: import-profiles-and-conflict-management
status: verified
threats_open: 0
register_authored_at_plan_time: true
asvs_level: 1
created: "2026-12-23"
---

# Phase 15 · Import controls

## Trust boundaries

| Boundary | Data checked |
| --- | --- |
| Uploaded source to durable profile | User and site, ordered header fingerprint, canonical mapping, separator and date choice |
| Review page to confirmed selection | Current token, owner, site, capability, nonce, expiry, page, ready row membership and final eligibility |
| Private diagnostics to download | User, site, authorized request, live token, 15-minute limit and diagnostic columns |

## Threat register

| Threat ID | Category | Component | Severity | Disposition | Implemented control | Status |
| --- | --- | --- | --- | --- | --- | --- |
| T-15-01 | Tampering | Saved mappings | High | Mitigate | [Profiles](../../../../admin/csv-profiles.php) retain a fingerprint of all header positions and approved preferences. The [WordPress checks](../../../../tests/compat/hardening-import-preview.php) verified saved keys, another account, reuse with different shows, reordered headers, deliberate update and absence of show changes. | Closed |
| T-15-02 | Tampering | Selected rows | High | Mitigate | [Selection](../../../../admin/csv-selection.php) checks completeness and page membership. [Confirmation](../../../../admin/csv-preview.php) consumes the exact review and rechecks the chosen rows through the existing write path. Tests covered stale pages, missing inputs, wrong owner, expired sessions, unselected entries, conflicts discovered during confirmation and older pending reviews. | Closed |
| T-15-03 | Information disclosure | Correction report | High | Mitigate | [Report handling](../../../../admin/csv-report.php) emits row, outcome, fields, reason and next step. It excludes uploaded cells and checks access and expiration before returning data. Tests checked another user and site, expiry before cleanup, scheduled cleanup logic and the content of both browser downloads. | Closed |

## Audit trail

Verified the three planned controls in disposable installations. No exceptions. The 15-minute access limit is checked on download. WordPress scheduled cleanup removes expired report metadata when the scheduled event runs. Uninstall cleanup uses site-specific keys. The [transfer export](../../../../admin/csv-export.php) is unchanged.
