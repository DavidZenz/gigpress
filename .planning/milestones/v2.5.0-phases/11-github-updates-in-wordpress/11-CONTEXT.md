# Phase 11 — GitHub Updates in WordPress

**Gathered** December 22, 2026 · **Status** Approved for planning

<domain>
## Phase Boundary

Active installations can check stable GitHub releases and install a verified ZIP using the normal WordPress Plugins screen. Retain the existing manual installation path.
</domain>

<decisions>
## Implementation Decisions

- **D-01 — Interface** Use the native update notice, View details with release notes and requirements, and Update now. Keep the site's automatic-update preferences unchanged.
- **D-02 — Discovery** Only offer a newer compatible stable release from DavidZenz/gigpress. Cache successful checks for 12 hours. Honor Check again. Use public requests without GitHub credentials or GigPress data.
- **D-03 — Verification** Require the matching release manifest and SHA-256 verification before replacement. Verify repository, release, version, runtime compatibility, archive name, plugin directory and header. Stop with a useful error if any check fails.
- **D-04 — Recovery** Keep manual ZIP installation available. Document the first manual upgrade from 2.4.5 to 2.5.0. Test a controlled later update on single-site and multisite, including preservation of activation, settings, show relationships, pending CSV reviews and existing event identities.
</decisions>

<canonical_refs>
## Canonical References

[Handoff](11-HANDOFF.md) · [Requirements](../../v2.5.0-REQUIREMENTS.md) · [Roadmap](../../v2.5.0-ROADMAP.md) · [Research](../../v2.5.0-research/ARCHITECTURE.md) · [Bootstrap](../../../../gigpress.php) · [Installation](../../../../README.md) · [Baseline manifest](../../../../docs/audits/2.4.5-package-manifest.json) · [Package builder](../../../../tools/package-release.py)
</canonical_refs>

<code_context>
## Existing Code Insights

The update URI already identifies the fork. The package builder creates a deterministic ZIP rooted at gigpress/ and a matching manifest. Keep GitHub requests out of ordinary rendering. Use the existing synthetic site and release package as upgrade fixtures.
</code_context>

<specifics>
## Specific Ideas

Use the versioned release upload. Preserve unrelated plugins using github.com. Exercise failures before replacement and recovery without contacting a live release during tests.
</specifics>

<deferred>
## Deferred Ideas

Phase 12 owns release automation and enabling immutable releases. A checksum from GitHub relies on GitHub and authorized publishers. Independent signing is outside this phase.
</deferred>
