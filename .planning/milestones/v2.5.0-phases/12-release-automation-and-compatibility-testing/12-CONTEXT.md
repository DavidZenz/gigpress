# Phase 12 — Release Automation and Compatibility Testing

<domain>
Validate a specific commit and promote its reviewed WordPress ZIP. No live publication, new tag or milestone closeout during implementation.
</domain>

<decisions>
## Implementation Decisions

- **D-01 — Compatibility.** Run quick checks on pushes and pull requests through PHP 8.6. For a candidate, resolve inputs once and require all 101 prior jobs, supplementary checks and Phase 09–11 regressions. Report missing and failed results.
- **D-02 — Artifact.** Require two independent clean builds with identical ZIP and manifest, verify hashes and contents independently, and upgrade a real 2.4.5 installation with those exact bytes.
- **D-03 — Approval.** Manual GitHub Actions dispatch. Review version, commit, checks, upgrade evidence, notes and checksums. The release environment requires DavidZenz and allows self-review.
- **D-04 — Publication.** Enable immutable releases. Verify a numeric tag against the approved commit, stage and check both assets on a draft, publish and compare downloaded bytes. Rehearse locally before live use.

### Implementation discretion

Use the existing runner, package builder and disposable WordPress browser fixtures. Keep publishing credentials out of validation.
</decisions>

<canonical_refs>
- [Requirements](../../v2.5.0-REQUIREMENTS.md) and [handoff](12-HANDOFF.md)
- [2.4.5 validation](../../../../docs/audits/2.4.5-validation.json)
</canonical_refs>

<deferred>
Milestone audit and the first live dispatch require separate steps.
</deferred>
