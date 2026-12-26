---
phase: "22"
slug: bulk-editing
status: verified
threats_open: 0
register_authored_at_plan_time: true
asvs_level: 1
created: "2026-12-26"
---

# Phase 22 control verification

The configured level 1 review covers the four controls identified during planning. Evidence comes from implementation review, isolated WordPress administration tests and the [installed ZIP exercise](22-ZIP-ACCEPTANCE.md).

## Trust boundaries

| Boundary | Data | Required control |
| --- | --- | --- |
| Shows list to draft | Checked IDs and canonical list state | Current capability, site lock, signed page, eligible rows and complete POST |
| Draft to review | Modes, field inputs and destinations | Six-column allowlist, scalar validation, explicit clearing and escaped comparison |
| Confirmation to storage | Review token, original values and signatures | Current owner, installation, expiry, command nonce, single claim, transaction and readback |
| Recovery to shows | Failed or changed subset | Recheck membership, current rows, original relationships and prior outcomes |
| Rehearsal to installed site | Manifest and ZIP | Compare every installed file. Keep fixture sessions out of reports. |

## Threat register

| Threat ID | Category | Component | Severity | Disposition | Mitigation | Status |
| --- | --- | --- | --- | --- | --- | --- |
| T-22-01 | Tampering and disclosure | Selection and review | High | Mitigate | [Selection](../../../../admin/show-selection.php) and [commands](../../../../admin/bulk-edit.php) require authorization, a complete submission and scoped nonces. [Fields](../../../../admin/bulk-fields.php) reject blank Set, invalid IDs, unknown choices and invalid ticket schemes. [Rendering](../../../../admin/bulk-screen.php) escapes stored and proposed text. | Closed |
| T-22-02 | Integrity | Confirmation and retry | High | Mitigate | [Writes](../../../../admin/bulk-apply.php) recheck the complete show and related records under lock. The transaction reserves history before updating. Forced failures verify the row and batch rollback paths. Only one retry can consume a result. | Closed |
| T-22-03 | Disclosure and stale changes | History and Undo | High | Mitigate | [Storage](../../../../admin/bulk-store.php) binds site, installation epoch, user, stage, token and expiry. The restore compares before and after state. Tests cover a foreign operator, changed permissions, subsequent edits, missing source venue, independent Trash Undo, [purge](../../../../tests/compat/hardening-permanent-delete.php) and [uninstall](../../../../tests/compat/hardening-uninstall.php). | Closed |
| T-22-04 | Incomplete release evidence | Package testing | Medium | Mitigate | The [matrix](../../../../tools/release/matrix.py) requires the named checks in their exact cases and explicit browser passes bound to the reviewed ZIP, manifest, commit and runtimes. [Negative tests](../../../../tools/release/test_release.py) reject missing, duplicate and mistyped evidence. | Closed |

## Accepted risks log

None of the four planned controls requires an exception. Expired drafts, reviews and reports are denied immediately. Physical removal depends on scheduled WordPress work. This review concerns the changed workflow on the tested sites.

## Security audit trail

| Audit date | Total | Closed | Open | Revision |
| --- | ---: | ---: | ---: | --- |
| 2026-12-26 | 4 | 4 | 0 | `0b55b27` |

## Sign-off

All planned controls passed. No blocking finding remains. [Functional evidence](22-VALIDATION.md) includes failure injection on disposable local data.
