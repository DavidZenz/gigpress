---
phase: 12-release-automation-and-compatibility-testing
reviewed: 2026-12-22T12:09:15Z
depth: standard
files_reviewed: 22
files_reviewed_list:
  - .github/workflows/compatibility.yml
  - .github/workflows/release.yml
  - README.md
  - changelog.txt
  - docs/releasing.md
  - gigpress.php
  - readme.txt
  - tests/compat/compose.yaml
  - tests/compat/fixtures/csv/release.csv
  - tests/compat/release-csv.cjs
  - tests/compat/run.sh
  - tests/compat/updates/browser.cjs
  - tests/compat/updates/compose.yaml
  - tests/compat/updates/fixtures.py
  - tests/compat/updates/run.sh
  - tests/compat/updates/site.php
  - tools/release/candidate.py
  - tools/release/diagnostics.py
  - tools/release/matrix.py
  - tools/release/publish.py
  - tools/release/spreadsheet.py
  - tools/release/test_release.py
findings:
  critical: 0
  warning: 0
  info: 0
  total: 0
status: clean
---

# Phase 12 code review

Reviewed the changes from `3e6d1a3` through `3c95baf`. The two workflow definitions passed actionlint 1.7.9. The offline test suite passed ten tests, including the successful publication and recovery path with a simulated GitHub transport.

## Findings resolved during implementation

- The historical 101-job inventory excluded first subscriptions, diagnostic controls and the two-site Calc exercise. The new list contains the original 101 names and 24 further jobs. The CSV browser test verified the same export digest as 2.4.5.
- The initial notes extraction failed to parse during test discovery. The corrected generator reads the first changelog entry and rejects a different version or empty notes.
- The browser runner used BSD stat options. It now selects the operating system's file mode syntax. Apache can read the disposable fixture mount while its outer directory stays private. Two early 7.1.5 login timeouts led to scheduling Playwright separately and waiting for WordPress navigation. Fresh single and network runs passed.

## Checks and boundaries

- Repository and master guards, a new manual dispatch and an explicit publish choice are required. The validation token is read-only. Checkout does not persist credentials. The protected job checks an approval by the configured account for this run and refuses a rerun.
- A digest supplied by the validation job covers both downloads, the review, notes and results. The publisher independently checks the exact inventory, installation layout, metadata and source files without rebuilding. It verifies the tag and branch before publishing, refuses conflicting drafts and compares both downloaded files.
- The maintainer verifies the repository immutability setting before approval. Its API requires administration access. The workflow avoids an additional long-lived credential and checks the published release's immutable flag. An error after publication cannot undo a live release.
- The release runner deliberately requires the 2.4.5 to 2.5.0 transition. A later version needs refreshed upgrade inputs. The local rehearsal cannot prove GitHub-hosted execution, live review or publication. See the [operator guide](../../../../docs/releasing.md).
