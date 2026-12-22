# Phase 11 handoff to release automation

The [WordPress updater](../../../../lib/updates.php) and [package verifier](../../../../lib/update-package.php) consume two GitHub release assets. The release workflow must keep their names and bytes consistent with the [package builder](../../../../tools/package-release.py).

## Publication contract

- Publish a stable release on `DavidZenz/gigpress` with a numeric tag matching the three-part plugin version, such as `2.5.0`.
- Upload exactly one `gigpress-<version>.zip` and one `gigpress-<version>.manifest.json`. Check that GitHub marks each as uploaded and reports a matching size and SHA-256 digest. The updater ignores generated source archives.
- The manifest has schema 1 and identifies the repository, `gigpress/gigpress.php`, version, minimum WordPress and PHP versions, ZIP filename, size, SHA-256, file count and per-file hashes. Derive these from the same build.
- Confirm the release is complete before publishing. The maintainer approved [immutable releases](https://docs.github.com/en/code-security/concepts/supply-chain-security/immutable-releases) for Phase 12. Phase 11 did not change repository settings. Check the publication procedure and permissions before enabling it.
- Recheck the tag against the approved commit and both downloads against their tested bytes. Keep publication subject to approval. See [REL-01 through REL-05](../../v2.5.0-REQUIREMENTS.md#release-automation-and-compatibility-testing).

## Upgrade and regression checks

The [2.4.5 validation](../../../../docs/audits/2.4.5-validation.json) defines the prior inventory. Include the calendar tests and the [updater acceptance tests](../../../../tests/compat/ADMIN-BROWSER.md#github-update-acceptance). The [Phase 11 browser run](../11-github-updates-in-wordpress/11-BROWSER.md) used the original installation ZIP and two synthetic versions. For the release gate, install the exact candidate ZIP and manifest from the release build and verify data and calendar identities again. Never publish fixture packages.
