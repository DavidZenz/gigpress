---
phase: "24"
slug: rescheduling-and-calendar-continuity
status: verified
threats_open: 0
register_authored_at_plan_time: true
asvs_level: 1
created: "2026-12-26"
---

# Phase 24 control verification

The configured level 1 review covers the four controls in the plans, the shared administrative handlers and the local release evidence. All exercising of forms, feeds and updates used disposable sites and synthetic data.

## Trust boundaries

| Boundary | Required control |
| --- | --- |
| Shows to private draft | Accept only the exact checked IDs from the signed page. Require the site’s configured capability. |
| Draft to review and confirmation | Bind one operation to owner, site, installation, stage and lifetime. Keep proposed dates on the server. |
| Confirmation and Undo to storage | Recheck the reviewed state and group occupancy. Protect both directions from partial writes. |
| Private site to public output | Preserve existing identities. Publish only eligible public events and listing data. |
| Package to test installations | Verify the baseline, both artifact digests, installed inventory and complete job evidence. |

## Threat register

| Threat ID | Category | Component | Severity | Disposition | Mitigation | Status |
| --- | --- | --- | --- | --- | --- | --- |
| T-24-01 | Unauthorized requests and replay | Selection and commands | High | Mitigate | [Selection](../../../../admin/show-selection.php) verifies current membership. [Commands](../../../../admin/bulk-edit.php) check POST, capability, completion and one per-action nonce. [Records](../../../../admin/bulk-store.php) bind user, site, installation epoch, channel, token and expiry. Correction and cancellation consume the earlier record. [Tests](../../../../tests/compat/rescheduling.php) cover changed and incomplete input, wrong site, different owner, lost permission, expiry and replay. | Closed |
| T-24-02 | Data integrity and disclosure | Date changes, calendar state and Undo | High | Mitigate | [Group writes](../../../../admin/reschedule-apply.php) preserve calendar identity and check original and resulting rows. The [transaction](../../../../admin/bulk-apply.php) requires InnoDB, checks the lock and saves the outcome with the changes. Later edits, an occupied slot or a removed group member prevent a partial restore. Failed reports and unverifiable rollbacks abort. [Cleanup](../../../../admin/db.php) covers the new private options. | Closed |
| T-24-03 | Disclosure and incorrect public state | Published pages and feeds | High | Mitigate | [Output](../../../../admin/reschedule-screen.php) escapes labels, errors and values. The test snapshot is a [CLI fixture action](../../../../tests/compat/run.sh) restricted to an owned project. [Public checks](../../../../tests/compat/tour-calendars.cjs) use anonymous requests and verify original membership, identity and revisions. The [client](../../../../tests/compat/tour-client.py) accepts only the fixture’s loopback feeds and uses fresh local profiles. | Closed |
| T-24-04 | Substitution or incomplete evidence | Upgrade and release validation | High | Mitigate | [Upgrade tests](../../../../tests/compat/updates/browser.cjs) exercise rejected installation and retry. The [matrix](../../../../tools/release/matrix.py) binds results to the tested source, package, manifest and runtimes. [Negative tests](../../../../tools/release/test_release.py) reject missing or mistyped evidence. A rehearsal cannot produce a publication bundle. | Closed |

## Accepted risks

None. Expiry is enforced on access even when WordPress scheduled cleanup runs later. The review did not use personal calendars, production records or a release deployment.

## Security audit trail

| Audit date | Total | Closed | Open |
| --- | ---: | ---: | ---: |
| 2026-12-26 | 4 | 4 | 0 |

All four planned controls were verified against the [final build](24-ZIP-ACCEPTANCE.md). No blocking finding remains.
