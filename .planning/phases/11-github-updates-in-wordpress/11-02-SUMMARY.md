---
phase: 11-github-updates-in-wordpress
plan: "02"
subsystem: updates
tags: [github, wordpress, releases]
provides: ["Verify the installation and present release details"]
affects: [12]
key-files:
  created: [lib/update-package.php]
  modified: [lib/updates.php, tests/compat/updates/contracts.php]
requirements-completed: []
duration: 2 min
completed: 2026-12-22
---

# Phase 11 plan 02 — Verify the installation and present release details

Commit `4917402` added native release information and the pre-download check. It binds a fresh release to the offered manifest digest, verifies the downloaded ZIP, inspects the archive directory and reads the main plugin header before replacement. Manual uploads and other plugins remain independent.

Commit `21bc30f` expanded the offline suite to 60 checks. All passed on PHP 8.3.38, 8.4.29, 8.5.14 and 8.6.1. Final acceptance awaits the full WordPress installation paths in plan 03.

## Self-Check: PASSED

The implementation, checks and listed commits are present.
