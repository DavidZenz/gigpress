---
phase: 29
slug: publication-controls
status: planned
nyquist_compliant: false
wave_0_complete: false
---

# Phase 29 validation

The current Docker and browser runners provide test infrastructure. Use disposable sites and throwaway users. Each change needs a targeted test and a failing case that would detect the old behavior. Repeat the complete release rehearsal on the final implementation revision.

| Plan | Requirements | Fast check | Acceptance |
| --- | --- | --- | --- |
| 29-01 | UPD-10, DRAFT-01 | Upgrade preservation and interrupted bootstrap | Legacy rows remain eligible, new rows start private, invalid schema blocks and retries preserve data. |
| 29-02 | PUB-11, DRAFT-04 | Public publishing and hardening | A unique private marker cannot affect any listing, label, count, history cap, link, direct ID or calendar. |
| 29-03 | DRAFT-01 through DRAFT-04 | Administration entry and browser | Test role changes, default submit, explicit publish, linked posts, stale forms, invalid time and repeat submit. |
| 29-04 | DRAFT-03, DRAFT-05 | Show management, upgrade CRUD and hardening | Mixed selections, shared edits, role loss and authorized restores preserve status and visibility. |
| 29-05 | DRAFT-03, PUB-11 | CSV, multiple dates, bulk editing and moves | Only authorized public writes succeed. Exports cannot silently publish a draft. |
| 29-06 | All seven | Browser, native upgrade, complete rehearsal | Both WordPress lines, PHP 8.3–8.6, no-script use, narrow layouts, package comparison and documented results. |

## Feedback loop

Start with WordPress 7.1.5 and PHP 8.3 using the pinned images and archives. Repeat boundary tests on WordPress 7.0.9 and PHP 8.6. Inspect screenshots, actual HTTP responses, database state and release reports. Track failures to resolution and retain only sanitized evidence. Release approval is separate.

## Planning check

All six plans passed structure validation. The decision check found all four approved choices. The milestone-wide comparison left the sixteen requirements assigned to Phases 30–32 for later work. The seven [Phase 29 requirements](../../REQUIREMENTS.md#publication-controls) are covered.
