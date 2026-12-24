# Phase 13 · Release Workflow Improvements

Decisions approved on 2026-12-23. Ready for planning.

<domain>
Make releases after 2.5.0 repeatable. Preserve the existing manual approval and immutable publication contract. No public release, tag, repository setting change or production version bump in this phase.
</domain>

<decisions>
## Implementation Decisions

- **D-01** — Use one reusable configuration for the published baseline. Derive the target from deliberate source changes and automatically check source declarations, release notes, package metadata and upgrade evidence.
- **D-02** — Point the main README link at the stable latest release page. Explain the versioned ZIP and retain the historical first upgrade instructions.
- **D-03** — Retain manual 2.4.5 coverage. Upgrade the verified published 2.5.0 installation through WordPress on single and network sites. Test corruption, recovery, installed files, state and calendar identity using the exact candidate. Keep simulations clearly distinguished.
- **D-04** — Support UI and GitHub CLI review, automatic status and post-publication checks, and explicit approval of the tested commit. Keep immutable releases.
</decisions>

<canonical_refs>
[Baseline](13-BASELINE.md) · [Requirements](../../v2.6.0-REQUIREMENTS.md) · [Roadmap](../../v2.6.0-ROADMAP.md) · [Research](../../v2.6.0-research/ARCHITECTURE.md) · [Release guide](../../../../docs/releasing.md) · [Workflow](../../../../.github/workflows/release.yml)
</canonical_refs>

<code_context>
The current matrix pins runtime checks independently of the update packages. Keep that separation. Use the existing package builder, PHP transport, browser fixtures and offline GitHub test double.
</code_context>

<deferred>
The actual 2.6.0 qualification and approval follow the integrated milestone.
</deferred>
