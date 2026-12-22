---
phase: 12-release-automation-and-compatibility-testing
verified: 2026-12-22T12:26:47Z
status: passed
score: 5/5 must-haves verified
covered_files:
  - .github/workflows/compatibility.yml
  - .github/workflows/release.yml
  - .planning/milestones/v2.5.0-phases/12-release-automation-and-compatibility-testing/12-01-PLAN.md
  - .planning/milestones/v2.5.0-phases/12-release-automation-and-compatibility-testing/12-01-SUMMARY.md
  - .planning/milestones/v2.5.0-phases/12-release-automation-and-compatibility-testing/12-02-PLAN.md
  - .planning/milestones/v2.5.0-phases/12-release-automation-and-compatibility-testing/12-02-SUMMARY.md
  - .planning/milestones/v2.5.0-phases/12-release-automation-and-compatibility-testing/12-03-PLAN.md
  - .planning/milestones/v2.5.0-phases/12-release-automation-and-compatibility-testing/12-03-SUMMARY.md
  - .planning/milestones/v2.5.0-phases/12-release-automation-and-compatibility-testing/12-04-PLAN.md
  - .planning/milestones/v2.5.0-phases/12-release-automation-and-compatibility-testing/12-04-SUMMARY.md
  - .planning/milestones/v2.5.0-phases/12-release-automation-and-compatibility-testing/12-CANDIDATE.md
  - .planning/milestones/v2.5.0-phases/12-release-automation-and-compatibility-testing/12-CONTEXT.md
  - .planning/milestones/v2.5.0-phases/12-release-automation-and-compatibility-testing/12-DISCUSSION-LOG.md
  - .planning/milestones/v2.5.0-phases/12-release-automation-and-compatibility-testing/12-HANDOFF.md
  - .planning/milestones/v2.5.0-phases/12-release-automation-and-compatibility-testing/12-REHEARSAL.md
  - .planning/milestones/v2.5.0-phases/12-release-automation-and-compatibility-testing/12-RESEARCH.md
  - .planning/milestones/v2.5.0-phases/12-release-automation-and-compatibility-testing/12-RESULTS.json
  - .planning/milestones/v2.5.0-phases/12-release-automation-and-compatibility-testing/12-REVIEW.md
  - .planning/milestones/v2.5.0-phases/12-release-automation-and-compatibility-testing/12-VALIDATION.md
  - README.md
  - changelog.txt
  - docs/audits/2.4.5-package-manifest.json
  - docs/audits/2.4.5-validation.json
  - docs/releasing.md
  - gigpress.php
  - readme.txt
  - tests/compat/browser-bootstrap.php
  - tests/compat/calendar-builder.cjs
  - tests/compat/compose.yaml
  - tests/compat/fixtures/csv/release.csv
  - tests/compat/release-csv.cjs
  - tests/compat/run.sh
  - tests/compat/updates/browser.cjs
  - tests/compat/updates/compose.yaml
  - tests/compat/updates/contracts.php
  - tests/compat/updates/fixtures.py
  - tests/compat/updates/run.sh
  - tests/compat/updates/site.php
  - tools/package-release.py
  - tools/release/candidate.py
  - tools/release/diagnostics.py
  - tools/release/matrix.py
  - tools/release/publish.py
  - tools/release/spreadsheet.py
  - tools/release/test_release.py
covered_digest: "v2:sha256:85d85eba1063d0eff55f7bd66de218fe2566cd9e2ed81affce82d8f457895cca"
behavior_unverified: 0
overrides_applied: 0
decision_coverage:
  honored: 4
  total: 4
  not_honored: []
human_verification: []
---

# Phase 12 verification

**Passed** · 5/5 criteria · 5/5 requirements · 4/4 decisions · Source `3c95baf`

| Requirement | Evidence |
| --- | --- |
| REL-01 | [125/125 results](12-RESULTS.json) for one commit. All 101 original jobs, four additional PHP 8.6 CI jobs and twenty supplementary jobs. Exact numeric versions, archive digests and Docker IDs recorded. No failed, missing or duplicate jobs. |
| REL-02 | [Two clean builds](12-CANDIDATE.md) matched byte for byte, including the manifest. Independent verification counted 107 files and checked each hash and both complete files. |
| REL-03 | In WordPress 7.1.5 on PHP 8.3.38 and 7.0.9 on PHP 8.6.1, the audited 2.4.5 ZIP upgraded to the tested ZIP on single and network sites. Installed files, records, relationships, configuration, activation, update preferences, pending CSV reviews and two sets of 26 calendar UIDs matched. |
| REL-04 | [Review bundle](12-CANDIDATE.md) and [approval workflow](../../../../.github/workflows/release.yml) bind the version, commit, evidence, notes, ZIP and manifest. Authenticated readback confirmed DavidZenz as reviewer with self-review allowed. |
| REL-05 | [Rehearsal](12-REHEARSAL.md) blocked unapproved, incomplete and altered candidates. A simulated release staged the tested pair, checked the tag and both digests, published and compared both downloads. GitHub confirmed immutable releases enabled. |

## Boundaries

The control reproduced both WordPress 7.0 core deprecations under PHP 8.6 independently. Three job records retain those diagnostics. The diagnostic test rejects eight other cases. No GigPress error was accepted. PHP 8.2 is diagnostic-only.

All verification was local. The publication transport used an in-memory GitHub substitute. Repository protection changes were real. The hosted dispatch, approval and live release are deliberately pending. Later planning commits require a fresh validation run before publication. See [review](12-REVIEW.md) and [operator steps](../../../../docs/releasing.md).
