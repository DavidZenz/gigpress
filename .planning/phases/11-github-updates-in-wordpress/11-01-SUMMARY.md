---
phase: 11-github-updates-in-wordpress
plan: "01"
subsystem: updates
tags: [github, wordpress, releases]
provides: ["Discover compatible stable releases"]
affects: [12]
key-files:
  created: [lib/updates.php, tests/compat/updates/contracts.php]
  modified: [tools/package-release.py, gigpress.php]
requirements-completed: []
duration: 3 min
completed: 2026-12-22
---

# Phase 11 plan 01 — Discover compatible stable releases

Commit `48ab4c6` added the GitHub release adapter, the manual refresh path and versioned manifest metadata. Commit `d1d5c93` added the offline checks. All 39 passed on PHP 8.3.38 without network access. The temporary package build confirmed the plugin path, repository, runtime minimums and ZIP digest.

The updater passes an opaque release reference through WordPress. An inactive copy cannot silently install a cached remote ZIP. The next plan resolves this reference only after fresh verification.

## Self-Check: PASSED

The implementation, checks and listed commits are present.
