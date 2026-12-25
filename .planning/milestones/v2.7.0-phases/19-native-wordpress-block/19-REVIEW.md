---
phase: 19-native-wordpress-block
reviewed: "2026-12-25"
depth: standard
files_reviewed: 22
files_reviewed_list:
  - README.md
  - blocks/shows/block.json
  - blocks/shows/editor.css
  - blocks/shows/editor.js
  - docs/releasing.md
  - gigpress.php
  - lib/public-input.php
  - lib/shows-block.php
  - output/gigpress_shows.php
  - readme.txt
  - templates/shows-artist-heading.php
  - tests/compat/PUBLIC-BROWSER.md
  - tests/compat/browser-bootstrap.php
  - tests/compat/public-layout.php
  - tests/compat/public-listings.php
  - tests/compat/run.sh
  - tests/compat/shows-block.cjs
  - tests/compat/shows-block.php
  - tools/package-release.py
  - tools/release/candidate.py
  - tools/release/matrix.py
  - tools/release/test_release.py
status: clean
findings:
  critical: 0
  warning: 0
  info: 0
---

# Phase 19 implementation review

Reviewed the 22 project files changed between b361e08 and a61151f against the [approved decisions](19-CONTEXT.md), [editor design](19-UI-SPEC.md) and existing publishing contracts. No implementation findings remain open.

## Editor and preview

The editor [registers one dynamic block](../../../../blocks/shows/editor.js) and stores choices in a single listing object. WordPress supplies post identity. The editor sends a bounded request after an input pause, aborts superseded requests and accepts results only for the current operation, settings and attempt. The [browser checks](../../../../tests/compat/shows-block.cjs) delivered a successful response late and forced separate failures for the preview and name search. Recovery retained earlier choices and did not publish sample rows.

The 25-item boundary needed a correction. The WordPress combobox ignored its disabled property and let an author type after the group was full. The selection handler still enforced the limit. Commit 33b5ffe disables the search with a native fieldset and moves focus to the last removal button. Removing the name re-enables search and restores focus. A 32-name fixture tests this behavior, retry and a long name on both WordPress lines.

## Permissions and public rendering

The [read-only operations](../../../../lib/shows-block.php) use the post ID in the route. Results contain the names or scheduled shows needed by the editor. They share the [builder validator and preview](../../../../lib/listing-preview.php). The existing builder and private presets retain their separate permission checks. See [control verification](19-SECURITY.md).

The callback checks the original parsed attribute as well as the settings delivered by WordPress. This prevents a malformed saved selection from silently becoming unrestricted. Valid settings enter the [same PHP renderer](../../../../output/gigpress_shows.php) as classic shortcodes. Both paths use the same show ordering, template resolution, calendar selection and event markup.

Menu keys and bundled artist heading IDs include the post and block occurrence. A duplicate gets a separate key even when its settings are identical. Each menu preserves valid sibling date choices. Classic shortcodes continue to share their original date convention. Reordering blocks can change which position an old date URL selects. Phase 20 addresses the wider visitor URL contract.

## Distribution and verification

The packager and independent [candidate checker](../../../../tools/release/candidate.py) include the metadata, stylesheet and editor script alongside the PHP callback. The [matrix](../../../../tools/release/matrix.py) verifies the package before extraction. WordPress compares every installed file with the manifest. The local browser harness retains its plugin directory until the exit trap runs. Commit a61151f also rejects a missing manifest before creating a site. Two startup checks and five cleanup checks passed.

The matrix requires two browser records with matching package and runtime identities. The [release tests](../../../../tools/release/test_release.py) reject incomplete evidence. The [installed checks](19-ZIP-ACCEPTANCE.md) and [validation record](19-VALIDATION.md) give the coverage and remaining limits.
