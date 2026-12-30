# Phase 32 handoff

The four phases of **2.10.0 Show Drafts and Scheduled Announcements** have local verification for all 23 requirements. Phase 32 exercised the implementation at `5e010ca03e66e1e193091c6c9d925bbbcf8ad503`. Later phase commits record evidence and planning state. The tracked plugin and the [pinned previous release](../../../../tools/release/baseline.json) remain at 2.9.0.

## What to inspect

- [Publication and upgrades](32-ZIP-ACCEPTANCE.md) includes two reproducible builds, the 131-job inventory, the anonymous boundary, the recovery checks and both Calc formats.
- [Reader acceptance](32-CLIENTS.md) includes the three replay commands for the same build. The readers use explicit refreshes in isolated profiles.
- [Verification](32-VERIFICATION.md) maps the five final requirements and the six negative checks. [Review](32-REVIEW.md), [security](32-SECURITY.md) and [validation](32-VALIDATION.md) have no open blocker.
- The [operator guide](../../../../tests/compat/README-publication-tour.md#diagnose-a-failure) separates a wrong fresh response from a cached page or delayed reader refresh.

## Next decision

Run `/gsd:audit-milestone` for 2.10.0 before closeout. Keep the report, manifest and checked observations together. If the implementation changes, rerun the affected tests and repeat installed qualification on the final revision. Keep any GSD planning tag local.

The rehearsal has synthetic version text and no approval bundle. For a release, prepare the real version and matching changelog, follow the [release guide](../../../../docs/releasing.md), and verify the freshly built artifacts on the exact GitHub run before any deployment approval. The Phase 32 work did not publish or dispatch a release.
