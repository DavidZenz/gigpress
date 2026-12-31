---
phase: 36-ticket-integrity-and-release-qualification
plan: "04"
subsystem: tickets
tags: [wordpress, sales, qualification]
provides: ["Recover upgrades with private records"]
key-files:
  modified: [tests/compat/updates/site.php, tests/compat/updates/tickets.php, tests/compat/updates/preferences.php, tests/compat/updates/pending.php, tests/compat/updates/browser.cjs]
requirements-completed: [UPD-13]
completed: 2026-12-31
---

# Phase 36 plan 04 · Recover upgrades with private records

Carried an untimed URL and phone from 2.4.5 into 2.10.0. On the pinned version, seeded and pinned one draft and one scheduled show with their own contacts. Checked the full original record set, announcement group and withheld downloads before replacement, after a rejected ZIP and after successful retry. Both outstanding reviews still created separate private drafts.

Commits `59f20bf`. See [validation](36-VALIDATION.md) and [installed results](36-RESULTS.json).
