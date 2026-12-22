---
phase: 12-release-automation-and-compatibility-testing
plan: "03"
subsystem: release
tags: [github, wordpress, releases]
provides: ["Require a human review of the tested commit"]
affects: [milestone-audit]
key-files:
  created: [.github/workflows/release.yml]
  modified: [tools/release/candidate.py, tools/release/publish.py]
requirements-completed: [REL-04]
duration: 3 min
completed: 2026-12-22
---

# Phase 12 plan 03 — Require a human review of the tested commit

Commit `3a1b698` added a manual validation workflow, generated notes and a review summary. Commit `acf66f6` corrected changelog extraction and verified approval for the specific run. Authenticated readback confirmed DavidZenz as required reviewer with self-review allowed. Only the protected job can write.

The generated artifact contains five files. A separate job output covers all five names and SHA-256 digests. The offline exercise checked the Actions summary and output files, withheld approval, altered evidence, a moved master and rerun refusal.

## Self-Check: PASSED

The implementation, checks and listed commits are present.
