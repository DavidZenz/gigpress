---
phase: 12-release-automation-and-compatibility-testing
plan: "02"
subsystem: release
tags: [github, wordpress, releases]
provides: ["Build twice and upgrade from the previous release"]
affects: [milestone-audit]
key-files:
  created: [tools/release/candidate.py]
  modified: [gigpress.php, readme.txt, changelog.txt, tests/compat/updates/browser.cjs, tests/compat/updates/compose.yaml, tests/compat/updates/fixtures.py, tests/compat/updates/run.sh, tests/compat/updates/site.php]
requirements-completed: [REL-02, REL-03]
duration: 10 min
completed: 2026-12-22
---

# Phase 12 plan 02 — Build twice and upgrade from the previous release

Commit `98fa669` prepared the local 2.5.0 version and paired assets. Two independent Git exports produced the same 107-file ZIP and manifest. Independent verification checks membership, file contents, per-file hashes, headers and both complete files. The [review](12-CANDIDATE.md) records the digests.

Commits `a7f73f5` and `67feaeb` addressed fixture permissions and navigation. WordPress installed the audited 2.4.5 archive, then the actual candidate in four disposable sites. Every file matched the manifest, database state was preserved and each calendar kept its 26 UIDs. The later 2.5.1 release was synthetic.

## Self-Check: PASSED

The implementation, checks and listed commits are present.
