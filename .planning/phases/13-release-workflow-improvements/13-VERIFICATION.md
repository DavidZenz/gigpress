---
phase: 13-release-workflow-improvements
verified: 2026-12-23T14:58:37Z
status: passed
score: 5/5 must-haves verified
covered_files:
  - .github/workflows/compatibility.yml
  - .github/workflows/release.yml
  - .planning/phases/13-release-workflow-improvements/13-01-PLAN.md
  - .planning/phases/13-release-workflow-improvements/13-01-SUMMARY.md
  - .planning/phases/13-release-workflow-improvements/13-02-PLAN.md
  - .planning/phases/13-release-workflow-improvements/13-02-SUMMARY.md
  - .planning/phases/13-release-workflow-improvements/13-03-PLAN.md
  - .planning/phases/13-release-workflow-improvements/13-03-SUMMARY.md
  - .planning/phases/13-release-workflow-improvements/13-BASELINE.md
  - .planning/phases/13-release-workflow-improvements/13-CONTEXT.md
  - .planning/phases/13-release-workflow-improvements/13-DISCUSSION-LOG.md
  - .planning/phases/13-release-workflow-improvements/13-PATCH.json
  - .planning/phases/13-release-workflow-improvements/13-RESEARCH.md
  - .planning/phases/13-release-workflow-improvements/13-RESULTS.json
  - .planning/phases/13-release-workflow-improvements/13-REVIEW.md
  - .planning/phases/13-release-workflow-improvements/13-SECURITY.md
  - .planning/phases/13-release-workflow-improvements/13-VALIDATION.md
  - README.md
  - changelog.txt
  - docs/audits/2.4.5-package-manifest.json
  - docs/audits/2.4.5-validation.json
  - docs/releasing.md
  - gigpress.php
  - readme.txt
  - tests/compat/ADMIN-BROWSER.md
  - tests/compat/updates/browser.cjs
  - tests/compat/updates/compose.yaml
  - tests/compat/updates/contracts.php
  - tests/compat/updates/fixtures.py
  - tests/compat/updates/run.sh
  - tests/compat/updates/site.php
  - tests/compat/updates/transport.php
  - tools/package-release.py
  - tools/release/baseline.json
  - tools/release/candidate.py
  - tools/release/diagnostics.py
  - tools/release/matrix.py
  - tools/release/publish.py
  - tools/release/release.py
  - tools/release/spreadsheet.py
  - tools/release/status.py
  - tools/release/test_inputs.py
  - tools/release/test_release.py
covered_digest: "v2:sha256:1b944897d3fe18827b01f12153518456641527a3af94899967d7e786ddf0bb78"
behavior_unverified: 0
overrides_applied: 0
decision_coverage:
  honored: 4
  total: 4
  not_honored: []
human_verification: []
---

# Phase 13 verification

**Passed** · 5/5 criteria · 5/5 requirements · 4/4 decisions

| Requirement | Evidence |
| --- | --- |
| REL-06 | The [baseline record](../../../tools/release/baseline.json) pins the previous ZIP and manifest. The same runner built 2.5.1 and 2.6.0 from clean snapshots. In a separate clone all 24 offline tests also passed when moving the temporary baseline to 2.6.0 and target to 2.6.1 without changing any checks. |
| REL-07 | The [full rehearsal](13-RESULTS.json) passed all 125 jobs with the same inventory as the approved 2.5.0 run. Both clean builds matched byte for byte. Independent checks verified all 107 files against source. The offline tests rejected inconsistent declarations, hashes, site transitions, missing or stale results and improper publication of a rehearsal. |
| REL-08 | The [README](../../../README.md) directs users to the stable release page, identifies the installable ZIP under Assets, distinguishes source archives and links the first manual upgrade directly to 2.5.0. The stable link check runs in CI. |
| REL-09 | The [release guide](../../../docs/releasing.md) covers pending review, both approval paths, status and recovery. Both workflows passed actionlint. Offline tests confirmed explicit approval, refused changed inputs and exercised interrupted upload and public download recovery. Read-only checks verified the [previous run](https://github.com/DavidZenz/gigpress/actions/runs/51136376935), its approval, tag and immutable latest release. Both API and public downloads matched the reviewed ZIP and manifest. |
| UPD-06 | Both single and network sites passed on WordPress 7.0.9 with PHP 8.6.1 and WordPress 7.1.5 with PHP 8.3.38. Each manually upgraded 2.4.5 to published 2.5.0, rejected the broken ZIP, then installed the exact temporary 2.6.0 ZIP through WordPress. Installed files, activation, update preferences, settings, records, associations, pending CSV reviews and two sets of 26 calendar IDs matched. A separate [2.5.1 patch rehearsal](13-PATCH.json) passed in both modes. |

## Evidence and limits

The full matrix ran in a clean clone of `8e36c23` with `--rehearse 2.6.0`. Later changes covered the README check, approval and publication tooling, tests and documentation. No runtime, upgrade fixture or matrix code changed after that run started. The final checkout revalidated the complete report, ZIP and manifest. The [validation log](13-VALIDATION.md) distinguishes real browser evidence from simulated publication.

- ZIP SHA-256 `12d576f5f47256c5cf01220e287f60fa4d6f6c338152c9fe786d854ece7e593d`
- Manifest SHA-256 `d6f5fe1d38e575edc1258ff850735b1d8c623bfe8354e1722a70367095d68aca`
- PHP 8.3–8.6 each passed 61 updater assertions. Three WordPress 7.0 jobs recorded two previously reproduced core deprecations under PHP 8.6. The diagnostics control passed.
- The two-site LibreOfficeDev 26.8 round trip preserved all 23 CSV fields and identical export bytes with zero formulas.

The source is still 2.5.0. No approval bundle was produced by the rehearsal, no release was dispatched, and no new tag or release was created. Qualify the integrated milestone from a fresh, deliberately versioned commit. See the [review](13-REVIEW.md) and [release controls](13-SECURITY.md).
