---
phase: 13-release-workflow-improvements
plan: "03"
subsystem: release
tags: [github, wordpress, releases]
provides: ["Stable downloads and verified publication"]
affects: [milestone-audit]
key-files:
  modified: [README.md, docs/releasing.md, .github/workflows/compatibility.yml, .github/workflows/release.yml, tools/release/status.py, tools/release/publish.py, tools/release/release.py, tools/release/candidate.py, tools/release/test_inputs.py, tools/release/test_release.py]
requirements-completed: [REL-08, REL-09]
duration: 9 min
completed: 2026-12-23
---

# Phase 13 plan 03 · Stable downloads and verified publication

Commits `a2a724c` and `ce4c250` updated the download and migration links, workflow checks, read-only status command, protected publication and [release guide](../../../../docs/releasing.md). The guide separates checking a pending deployment from explicitly granting approval. Interrupted transfers restart with a fresh response. A changed baseline during upload stops the draft from going live.

All 24 offline tests passed on the unchanged 2.5.0 checkout and again in a separate disposable clone with a temporary version change. In that clone the normal candidate path built the same ZIP and manifest as the 2.6.0 rehearsal. Simulated job rows and an in-memory GitHub substitute exercised the summary, fingerprint, review and publication steps. Both workflows passed actionlint.

Read-only checks confirmed the [published 2.5.0 run](https://github.com/DavidZenz/gigpress/actions/runs/51136376935), its recorded approval, immutable release and both successful jobs. The authenticated and public downloads matched the original reviewed ZIP and manifest byte for byte. No new approval, dispatch, repository change or publication was made on GitHub.

## Self-Check: PASSED

The changes and evidence are recorded above. No production release was requested or performed.
