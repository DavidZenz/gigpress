---
phase: 11-github-updates-in-wordpress
reviewed: 2026-12-22T09:58:29Z
depth: standard
files_reviewed: 11
files_reviewed_list:
  - gigpress.php
  - lib/update-package.php
  - lib/updates.php
  - tests/compat/updates/browser.cjs
  - tests/compat/updates/compose.yaml
  - tests/compat/updates/contracts.php
  - tests/compat/updates/fixtures.py
  - tests/compat/updates/run.sh
  - tests/compat/updates/site.php
  - tests/compat/updates/transport.php
  - tools/package-release.py
findings:
  critical: 0
  warning: 0
  info: 0
  total: 0
status: clean
---

# Phase 11 code review

Reviewed the changes from `c4db79d` to `1826a80` in the same session as implementation. Compared the native WordPress hooks with the pinned 7.1.5 core source. Reviewed the installation, privacy and recovery instructions alongside the plugin code and tests.

## Findings resolved during implementation

- An explicit refresh with an empty core transient could lose an offer if WordPress.org was unavailable. The handler now stores the verified result in that case. The offline checks and browser tests cover the cold-cache path.
- The initial multisite fixture skipped the WordPress network setup loop that registers global tables. The corrected setup registers them before populating the network and verifies that the primary site exists.

## Checked behavior

- Discovery requires the exact plugin file and Update URI. It builds request addresses from fixed release paths. Cache entries depend on installed plugin, PHP and WordPress versions. A manual refresh checks the user's WordPress capability and preserves other offers.
- The native details dialog treats release notes as text. A cached offer refers to a manifest digest. The pre-download hook resolves the offer afresh and checks both assets before core can move or deactivate the installed plugin. Earlier errors propagate. Other plugins and the manual installer retain their behavior.
- The ZIP reader checks the entry list, plugin directory, main file digest, identity, version and minimum requirements. Temporary files on failure are removed. A successful download is handed to core for unpacking and cleanup.
- The fixture uses synthetic release bytes and a private writable site volume. A failed ZIP, retry, activation state and a pending review were checked directly. No live release was created.

The release publisher and GitHub remain trusted. Independent publisher signatures and changes to publication settings are outside this review. No outstanding findings in the reviewed scope.
