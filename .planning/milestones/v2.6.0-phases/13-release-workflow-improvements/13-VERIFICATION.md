---
phase: 13-release-workflow-improvements
verified: 2026-12-24T10:47:14Z
pre_phase_16_verification: 2026-12-23T23:04:02Z
pre_phase_15_verification: 2026-12-23T18:33:57Z
original_verification: 2026-12-23T14:58:37Z
status: passed
score: 5/5 must-haves verified
covered_files:
  - .github/workflows/compatibility.yml
  - .github/workflows/release.yml
  - .planning/milestones/v2.6.0-phases/13-release-workflow-improvements/13-01-PLAN.md
  - .planning/milestones/v2.6.0-phases/13-release-workflow-improvements/13-01-SUMMARY.md
  - .planning/milestones/v2.6.0-phases/13-release-workflow-improvements/13-02-PLAN.md
  - .planning/milestones/v2.6.0-phases/13-release-workflow-improvements/13-02-SUMMARY.md
  - .planning/milestones/v2.6.0-phases/13-release-workflow-improvements/13-03-PLAN.md
  - .planning/milestones/v2.6.0-phases/13-release-workflow-improvements/13-03-SUMMARY.md
  - .planning/milestones/v2.6.0-phases/13-release-workflow-improvements/13-BASELINE.md
  - .planning/milestones/v2.6.0-phases/13-release-workflow-improvements/13-CONTEXT.md
  - .planning/milestones/v2.6.0-phases/13-release-workflow-improvements/13-DISCUSSION-LOG.md
  - .planning/milestones/v2.6.0-phases/13-release-workflow-improvements/13-PATCH.json
  - .planning/milestones/v2.6.0-phases/13-release-workflow-improvements/13-RESEARCH.md
  - .planning/milestones/v2.6.0-phases/13-release-workflow-improvements/13-RESULTS.json
  - .planning/milestones/v2.6.0-phases/13-release-workflow-improvements/13-REVIEW.md
  - .planning/milestones/v2.6.0-phases/13-release-workflow-improvements/13-SECURITY.md
  - .planning/milestones/v2.6.0-phases/13-release-workflow-improvements/13-VALIDATION.md
  - .planning/milestones/v2.6.0-phases/14-flexible-csv-imports/14-RESULTS.json
  - .planning/milestones/v2.6.0-phases/15-import-profiles-and-conflict-management/15-RESULTS.json
  - .planning/milestones/v2.6.0-phases/16-advanced-calendar-subscriptions/16-RESULTS.json
  - README.md
  - admin/csv-profiles.php
  - admin/csv-report.php
  - admin/csv-selection.php
  - changelog.txt
  - docs/audits/2.4.5-package-manifest.json
  - docs/audits/2.4.5-validation.json
  - docs/releasing.md
  - gigpress.php
  - readme.txt
  - tests/compat/ADMIN-BROWSER.md
  - tests/compat/csv-mapping.php
  - tests/compat/custom-csv.cjs
  - tests/compat/hardening-import-preview.php
  - tests/compat/selection-csv.cjs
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
covered_digest: "v2:sha256:b506518308eb4de8dfc0d170e3f4a796ca440dfca51c5b147dc3609739128f6a"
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
| REL-06 | The [baseline record](../../../../tools/release/baseline.json) pins the previous ZIP and manifest. The same runner built 2.5.1 and 2.6.0 from clean snapshots. In a separate clone all 24 offline tests also passed when moving the temporary baseline to 2.6.0 and target to 2.6.1 without changing any checks. |
| REL-07 | The [full rehearsal](13-RESULTS.json) passed all 125 jobs with the same inventory as the approved 2.5.0 run. Both clean builds matched byte for byte. Independent checks verified all 107 files against source. The offline tests rejected inconsistent declarations, hashes, site transitions, missing or stale results and improper publication of a rehearsal. |
| REL-08 | The [README](../../../../README.md) directs users to the stable release page, identifies the installable ZIP under Assets, distinguishes source archives and links the first manual upgrade directly to 2.5.0. The stable link check runs in CI. |
| REL-09 | The [release guide](../../../../docs/releasing.md) covers pending review, both approval paths, status and recovery. Both workflows passed actionlint. Offline tests confirmed explicit approval, refused changed inputs and exercised interrupted upload and public download recovery. Read-only checks verified the [previous run](https://github.com/DavidZenz/gigpress/actions/runs/51136376935), its approval, tag and immutable latest release. Both API and public downloads matched the reviewed ZIP and manifest. |
| UPD-06 | Both single and network sites passed on WordPress 7.0.9 with PHP 8.6.1 and WordPress 7.1.5 with PHP 8.3.38. Each manually upgraded 2.4.5 to published 2.5.0, rejected the broken ZIP, then installed the exact temporary 2.6.0 ZIP through WordPress. Installed files, activation, update preferences, settings, records, associations, pending CSV reviews and two sets of 26 calendar IDs matched. A separate [2.5.1 patch rehearsal](13-PATCH.json) passed in both modes. |

## Original Phase 13 evidence and limits

The full matrix ran in a clean clone of `8e36c23` with `--rehearse 2.6.0`. Later changes covered the README check, approval and publication tooling, tests and documentation. No runtime, upgrade fixture or matrix code changed between that run and Phase 13 closeout. The Phase 13 checkout revalidated the complete report, ZIP and manifest. The [validation log](13-VALIDATION.md) distinguishes real browser evidence from simulated publication.

- ZIP SHA-256 `12d576f5f47256c5cf01220e287f60fa4d6f6c338152c9fe786d854ece7e593d`
- Manifest SHA-256 `d6f5fe1d38e575edc1258ff850735b1d8c623bfe8354e1722a70367095d68aca`
- PHP 8.3–8.6 each passed 61 updater assertions. Three WordPress 7.0 jobs recorded two previously reproduced core deprecations under PHP 8.6. The diagnostics control passed.
- The two-site LibreOfficeDev 26.8 round trip preserved all 23 CSV fields and identical export bytes with zero formulas.

The source is still 2.5.0. No approval bundle was produced by the rehearsal, no release was dispatched, and no new tag or release was created. Qualify the integrated milestone from a fresh, deliberately versioned commit. See the [review](13-REVIEW.md) and [release controls](13-SECURITY.md).

## Reverification after Phase 14 · 2026-12-23

Phase 14 changed six covered files. Rechecked the affected requirements at `7be335e` using the [Phase 14 results](../14-flexible-csv-imports/14-RESULTS.json) and these independent comparisons.

- **REL-06 and REL-07** — All 125 job names matched the original rehearsal. The 2.5.0 baseline and its two pins were unchanged. Two new isolated 2.6.0 builds each contained 110 files and reproduced the exact ZIP and manifest digests used by the Phase 14 upgrade tests. All four amended PHP lint jobs passed 61 mapping assertions each. The revised spreadsheet job passed on three sites. All 25 offline release tests passed, including rejection of missing parser results and unequal export digests.
- **REL-08 and REL-09** — Compared the README installation section and release procedure against `4527bfc`. Only CSV guidance changed. The stable download check and both workflow lint checks passed. The protected release workflow and publication code were unchanged.
- **UPD-06** — Both upgrade jobs passed again across both site modes, including the manual bridge, recovery, pending CSV reviews and calendar identities. The installed bytes matched the new temporary builds.

This update verifies the changes to the release process. The original 125-job run remains tied to `8e36c23`. Its spreadsheet record predates the new third-site requirement. A new complete run is still required for release.

## Reverification after Phase 15 · 2026-12-23

The shared [Phase 15 evidence](../15-import-profiles-and-conflict-management/15-RESULTS.json) covers the affected release inputs at `12cf665`. The plugin bootstrap gained a report download hook. An exact comparison confirmed that the rest of the bootstrap and the README installation section still match the end of Phase 14. The baseline pins and all 125 inventory names match. The published version remains 2.5.0.

All 25 offline release tests passed. Each PHP branch from 8.3 to 8.6 passed 61 updater assertions. Independent temporary 2.6.0 builds matched the ZIP and manifest used for the four site upgrades. The latest three-site transfer compared the same 23 fields and retained the reference digest with zero formulas. The changed browser and preview scenarios now also exercise selected rows and private reports.

The earlier full run remains historical. This recheck covers the changed release dependencies. The integrated milestone still requires a fresh 125-job rehearsal.

## Integrated verification after Phase 16 · 2026-12-24

The [complete rehearsal](../16-advanced-calendar-subscriptions/16-RESULTS.json) passed 125 jobs at `d2f56d8`. Only planning documents changed through `1684d33`. The inventory still matches Phase 13. Rechecking the 114 packaged files against source, both digests, the pinned 2.5.0 baseline and the strengthened matrix validator passed. All four native upgrade cases retained pending CSV reviews and 52 calendar IDs each. The 26 offline tests passed. The stable link, release guide and workflow approval steps remain intact. This rehearsal cannot authorize publication.
