---
phase: "13"
slug: release-workflow-improvements
status: validated
nyquist_compliant: true
wave_0_complete: true
created: "2026-12-23"
validated: "2026-12-23"
---

# Phase 13 · Validation

## Test infrastructure

From a clean checkout use `python3 -B -m unittest discover -s tools/release -v` for the offline tests. Run `python3 -B tools/release/release.py` for the source checks and actionlint on both workflow definitions. The [release guide](../../../../docs/releasing.md) lists runtime and browser prerequisites. Use a fresh directory for each matrix run.

## Per-task coverage

| Wave and task | Requirements | Independent observations | Result |
| --- | --- | --- | --- |
| 13-01-01 | REL-06, REL-07 | `test_inputs.py` checks version order, pin format, plugin header, constant, requirements, update URI, stable tag and matching notes. | Passed |
| 13-01-02 | REL-06, REL-07 | The patch and minor version tests compare both builds, the manifest and 107 source files, rejecting changed ZIP or manifest bytes. | Passed |
| 13-02-01 | UPD-06 | `updates/browser.cjs` and `updates/site.php` check installed files, manual replacement, failed update, retry and state on both WordPress lines and both site modes. | Passed |
| 13-02-02 | REL-07, UPD-06 | `test_release.py` rejects missing, stale, failed and duplicate jobs, a rehearsal in place of a release, and unrelated site evidence. The actual suite matched all 125 published job names. | Passed |
| 13-03-01 | REL-08, REL-09 | `test_inputs.py` checks the stable link. `test_release.py` exercises pending, approved and completed runs, wrong checkout, wrong reviewer and missing approval. | Passed |
| 13-03-02 | REL-09 | The publication tests cover interrupted uploads, changed baseline, wrong downloads, latest release, retry and no further writes for a matching release. Read-only checks compared both public 2.5.0 assets and API downloads with the reviewed files. | Passed |

## Rehearsals

- All 24 tests passed on the unchanged plugin and in a disposable clone on temporary 2.6.0 metadata. A second run with that temporary release as the baseline and a 2.6.1 target passed all 24 tests after only the baseline record and three source metadata files changed.
- The [patch exercise](13-PATCH.json) installed an unpublished 2.5.1 from the verified 2.5.0 baseline in both modes. The [full run](13-RESULTS.json) used `candidate.py --rehearse 2.6.0` on commit `8e36c23`. The current checkout independently verified the same runtime files, inventory, two hashes and site evidence.
- The normal candidate path was exercised separately with a simulated matrix and GitHub substitute. It produced identical package files to the rehearsal. No synthetic results were inserted into the full run.

## Validation audit · 2026-12-23

All six tasks and five requirements have passing automated coverage. No missing checks or escalations. A human must still review and explicitly approve any future publication. No 2.6.0 approval or qualification is implied.
