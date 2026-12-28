---
phase: "25"
slug: timezone-foundations
status: verified
threats_open: 0
register_authored_at_plan_time: true
asvs_level: 1
created: "2026-12-27"
---

# Phase 25 control verification

The project’s level 1 review uses a high severity blocking threshold. The four plans defined the threats before implementation. This review covers the changed paths and their integration with existing controls.

## Trust boundaries

- The browser submits calendar dates, a clock, an optional named choice and record IDs. The server resolves the timezone and computes every instant.
- The database owns show and venue defaults, the upgrade journal and calendar state. A failed upgrade disables the normal plugin entry points.
- The release tests consume verified archives. Disposable WordPress sites bind to loopback and use separate private credentials.

## Threat register

| Threat ID | Category | Component | Severity | Disposition | Mitigation | Status |
| --- | --- | --- | --- | --- | --- | --- |
| [T-25-01](25-01-PLAN.md) | Tampering | Local clock | High | Mitigate | [Time helpers](../../../../lib/event-time.php) verify exact named IDs, date and time round trips and changes in actual offsets. The [transition checks](25-TRANSITIONS.md) cover gaps and overlaps, including half-hour transitions and skipped dates. | Closed |
| [T-25-02](25-02-PLAN.md) | Tampering and loss of availability | Database migration | High | Mitigate | [Bootstrap](../../../../admin/db.php) uses plugin-owned tables and constant column names, preserves the source marker until both columns verify and rereads stored settings. [Upgrade tests](../../../../tests/compat/upgrade-preservation-migrations.php) cover partial DDL, invalid columns, a conflicting settings payload, unfinished markers and repeated loads. | Closed |
| [T-25-03](25-03-PLAN.md) | Authorization and tampering | Editor, native preview and AJAX | High | Mitigate | [Handlers](../../../../admin/handlers.php) and [the preview endpoint](../../../../admin/new.php) check capability and WordPress nonces. The preview has no creation step. The locked save recalculates the result and rechecks the review before related writes. IDs use prepared reads. Form values and messages use contextual escaping. [Regression cases](../../../../tests/compat/administration-timezones.php) verify malformed input, denied access, stale choices and failure recovery. | Closed |
| [T-25-04](25-04-PLAN.md) | Integrity and disclosure | Installed test inputs and evidence | High | Mitigate | [Pinned artifacts](../../../../tools/release/baseline.json) and the [upgrade fixture](../../../../tests/compat/updates/site.php) verify ZIP and manifest digests, installed files, original values and identities. The [matrix](../../../../tools/release/matrix.py) rejects missing browser evidence. [The report](25-RESULTS.json) excludes credentials and private session files. | Closed |

## Accepted risks

None. The tests used synthetic data on owned sites. No release workflow, live calendar account or production plugin installation was used.

## Security audit trail

| Audit date | Total | Closed | Open |
| --- | ---: | ---: | ---: |
| 2026-12-27 | 4 | 4 | 0 |
