---
phase: "13"
slug: release-workflow-improvements
status: draft
nyquist_compliant: false
wave_0_complete: true
created: "2026-12-23"
---

# Phase 13 · Validation strategy

Use the existing standard library unittest suite, disposable Compose sites, browser tests and actionlint. Run `python3 -B -m unittest discover -s tools/release -v` after every release code change. Run the compatibility matrix after integrating the three plans.

| Plan | Requirements | Independent observations |
| --- | --- | --- |
| 13-01 | REL-06, REL-07 | Two targets, version order, strict metadata, package bytes and pinned digests. |
| 13-02 | UPD-06, REL-07 | Both modes on each WordPress line, real baseline, corrupt ZIP, native retry, identical installed files, state and IDs. |
| 13-03 | REL-08, REL-09 | Stable link, CLI and UI instructions, approval, wrong run, immutable release and public byte readback. |

Withhold all live writes. Publication is simulated and the last genuine approval record can be read separately. No production bump is required.
