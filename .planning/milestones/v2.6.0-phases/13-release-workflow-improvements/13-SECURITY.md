---
phase: "13"
slug: release-workflow-improvements
status: verified
threats_open: 0
register_authored_at_plan_time: true
asvs_level: 1
created: "2026-12-23"
---

# Phase 13 · Release controls

## Trust boundaries

| Boundary | Data checked |
| --- | --- |
| Source checkout and published baseline | Version, plugin metadata, release notes, ZIP and manifest digests |
| Disposable WordPress sites and release runner | Commit, installed versions and files, state comparisons and test inventory |
| GitHub validation and protected publication | Review record, tested commit, fingerprint of five files and both public assets |

## Threat register

| Threat ID | Category | Component | Severity | Disposition | Implemented control | Status |
| --- | --- | --- | --- | --- | --- | --- |
| T-13-01 | Tampering | Release inputs | High | Mitigate | `release.py` checks source declarations, pinned hashes, inventory and packaged contents. `test_inputs.py` exercises disagreement and stale versions. | Closed |
| T-13-02 | Tampering | Upgrade evidence | High | Mitigate | `matrix.validate` binds the expected 125 jobs and each site to the tested commit, purpose, previous installation and both candidate hashes. `test_release.py` rejects missing or unrelated rows. | Closed |
| T-13-03 | Spoofing | Publication | High | Mitigate | The protected job requires the selected run, explicit review, exact bundle, tag and master. The offline publication tests cover withheld approval, changed artifacts, a moved baseline and interrupted uploads. | Closed |

## Accepted risks

None.

## Audit trail

On 2026-12-23, Codex verified the three controls specified in the phase plans. All three are closed with no exceptions. Read-only checks verified the existing release and its approval. Publication tests used an in-memory GitHub substitute. The [release procedure](../../../../docs/releasing.md) still requires human approval for each real run.
