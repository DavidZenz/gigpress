---
phase: 11-github-updates-in-wordpress
verified: 2026-12-22T12:26:46Z
status: passed
score: 4/4 must-haves verified
covered_files:
  - .planning/milestones/v2.5.0-phases/11-github-updates-in-wordpress/11-01-PLAN.md
  - .planning/milestones/v2.5.0-phases/11-github-updates-in-wordpress/11-01-SUMMARY.md
  - .planning/milestones/v2.5.0-phases/11-github-updates-in-wordpress/11-02-PLAN.md
  - .planning/milestones/v2.5.0-phases/11-github-updates-in-wordpress/11-02-SUMMARY.md
  - .planning/milestones/v2.5.0-phases/11-github-updates-in-wordpress/11-03-PLAN.md
  - .planning/milestones/v2.5.0-phases/11-github-updates-in-wordpress/11-03-SUMMARY.md
  - .planning/milestones/v2.5.0-phases/11-github-updates-in-wordpress/11-BROWSER.md
  - .planning/milestones/v2.5.0-phases/11-github-updates-in-wordpress/11-CONTEXT.md
  - .planning/milestones/v2.5.0-phases/11-github-updates-in-wordpress/11-DISCUSSION-LOG.md
  - .planning/milestones/v2.5.0-phases/11-github-updates-in-wordpress/11-HANDOFF.md
  - .planning/milestones/v2.5.0-phases/11-github-updates-in-wordpress/11-PATTERNS.md
  - .planning/milestones/v2.5.0-phases/11-github-updates-in-wordpress/11-RESEARCH.md
  - .planning/milestones/v2.5.0-phases/11-github-updates-in-wordpress/11-RESULTS.json
  - .planning/milestones/v2.5.0-phases/11-github-updates-in-wordpress/11-REVIEW.md
  - .planning/milestones/v2.5.0-phases/11-github-updates-in-wordpress/11-UI-SPEC.md
  - .planning/milestones/v2.5.0-phases/11-github-updates-in-wordpress/11-VALIDATION.md
  - .planning/milestones/v2.5.0-phases/12-release-automation-and-compatibility-testing/12-RESULTS.json
  - README.md
  - gigpress.php
  - lib/update-package.php
  - lib/updates.php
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
  - tools/release/matrix.py
covered_digest: "v2:sha256:d8894ca84d03bb48724d03fa96271e7a726af8d940c252a3181f54c559ad8ba1"
behavior_unverified: 0
overrides_applied: 0
decision_coverage:
  honored: 4
  total: 4
  not_honored: []
human_verification: []
---

# Phase 11 verification

**Passed** · 4/4 roadmap criteria · 5/5 requirements · 4/4 decisions · Reverified on `3c95baf`

| Criterion | Requirements | Verified outcome |
| --- | --- | --- |
| 1 · Discovery | UPD-01 | Normal Plugins visits found the eligible release. The native dialog displayed release notes and minimum versions. The [offline checks](../../../../tests/compat/updates/contracts.php) cover the 12-hour cache, forced refresh, unsupported versions, existing and older releases, draft and prerelease exclusion, unrelated plugins and repository checks. |
| 2 · Installation | UPD-02, UPD-03 | Administrators completed Update now on all four disposable sites. A subscriber had no update action. An incorrect ZIP stopped before replacement. The adapter checks both asset digests, the current offer, directory and header. Tests reject duplicates, missing uploads, alternate packages and mismatches. Manual uploads remain independent. |
| 3 · Preservation | UPD-04 | Matching SHA-256 digests of serialized snapshots covered the settings, activation, update preferences, all four GigPress tables, a live pending import review and calendar identity values. The two public calendar downloads preserved 52 identifiers per site. Both 11-case migration suites passed. |
| 4 · Initial upgrade and recovery | UPD-05 | Installed the audited 2.4.5 archive, uploaded the synthetic 2.5.0 ZIP, then updated to a synthetic 2.5.1. Exercised GitHub and WordPress.org outages separately. See the [recovery instructions](../../../../README.md#updates-from-github) and [browser evidence](11-BROWSER.md). |

## Evidence

- [Machine-readable results](11-RESULTS.json) include 61 offline checks on each of four PHP runtimes, four native upgrade runs, two preservation jobs and 20 regression jobs with 12,455 assertions.
- [Validation](11-VALIDATION.md), [review](11-REVIEW.md) and summaries for [discovery](11-01-SUMMARY.md), [installation](11-02-SUMMARY.md) and [acceptance](11-03-SUMMARY.md) cover the implementation.
- Both synthetic versions rebuilt identically in temporary directories. The [package builder](../../../../tools/package-release.py) produced both assets. Test packages are unsuitable for publication.

## Boundaries

The upgrade tests used controlled GitHub HTTP responses. The network test used the primary site of a subdirectory network. WordPress 7.0.9 emitted two known core deprecations under PHP 8.6.1. No GigPress errors were recorded. Independent publisher signatures are outside scope. Phase 12 covers the actual candidate, complete release suite, repository settings and approved publication.

## Phase 12 recheck

The [release suite](../12-release-automation-and-compatibility-testing/12-RESULTS.json) passed all 125 jobs on the 2.5.0 candidate, including nine public and nine administration jobs, the two independent first subscriptions, the calendar builder browser test, 61 updater assertions on each supported PHP branch and four actual ZIP upgrades. Both sets of 26 calendar UIDs and all installed file hashes matched. The later 2.5.1 update remained synthetic.
