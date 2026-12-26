---
phase: "21"
slug: advanced-show-management
status: verified
threats_open: 0
register_authored_at_plan_time: true
asvs_level: 1
created: "2026-12-26"
---

# Phase 21 control verification

The four plans identified one control each. This review follows the configured level 1 checks for the changed Shows workflow. Evidence comes from implementation review and functional tests on disposable sites.

## Trust boundaries

| Boundary | Description | Data crossing |
| --- | --- | --- |
| Administrator to Shows | Parse GET filters and POST commands on the authorized admin screen. | Dates, status, text, checked IDs, page and display settings |
| Shows to temporary storage | Bind a saved selection to the installation, site, account and filter set. | Opaque reference, ordered IDs, revision and expiry |
| Review to show storage | Keep Trash preview, confirmation, write and status restoration separate. | Confirmed target IDs, prior status, owner and row snapshots |
| Package to test site | Verify the ZIP and manifest before testing the installed files. | Synthetic site and temporary session data |

## Threat register

| Threat ID | Category | Component | Severity | Disposition | Mitigation | Status |
| --- | --- | --- | --- | --- | --- | --- |
| T-21-01 | Tampering | Search and filters | High | Mitigate | [Parsing and query](../../../../admin/show-list.php) validate full groups, dates and statuses. Prepared conditions treat search wildcards literally. The [membership fixture](../../../../tests/compat/show-management.php) compares exact IDs and includes missing, invalid and deleted choices. | Closed |
| T-21-02 | Tampering and disclosure | Selection and confirmation | High | Mitigate | [Private selections](../../../../admin/show-selection.php) recheck permission, owner, site, expiry, ordered rows and revision. The site lock covers page merging and the filter warning. Stale tabs, incomplete submissions and expired references are rejected. Trash still requires its own [reviewed confirmation](../../../../admin/handlers.php). | Closed |
| T-21-03 | Privilege and output handling | Admin interface | High | Mitigate | The configured capability protects the screen and commands. An author without access gets HTTP 403. [Return links](../../../../admin/new.php) use known admin paths, escaped fields and local list state. The [shared picker](../../../../scripts/listing-filters.js) renders selected names as text. | Closed |
| T-21-04 | Integrity and disclosure | Compatibility evidence | Medium | Mitigate | The [matrix](../../../../tools/release/matrix.py) verifies the package pair and the fixture checks each installed file. Both installed browser rows require the exact runtime and package digests. The saved report contains no sessions or selection references. | Closed |

The [uninstall checks](../../../../tests/compat/hardening-uninstall.php) exercise removal of temporary selection records alongside existing confirmations. A rotated installation epoch invalidates older cache keys. Selections may expire early if temporary storage is evicted. The interface offers a fresh list in that case.

## Accepted risks log

None. All four items have implemented controls.

## Security audit trail

| Audit date | Total | Closed | Open | Review |
| --- | --- | --- | --- | --- |
| 2026-12-26 | 4 | 4 | 0 | Phase 21 implementation and functional checks at `d8622aa` |

## Sign-off

The planned controls passed. No blocking or lower-severity item remains open.
